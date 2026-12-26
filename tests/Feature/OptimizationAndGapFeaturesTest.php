<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Classroom;
use App\Models\RecurringBillTemplate;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BillReminderNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OptimizationAndGapFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $student;

    private User $parent;

    private AcademicYear $year;

    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::create([
            'role_id' => Role::where('slug', Role::HEAD_ADMIN)->value('id'),
            'name' => 'Admin Opt',
            'username' => 'admin_opt',
            'email' => 'admin.opt@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacher = User::create([
            'role_id' => Role::where('slug', Role::TEACHER)->value('id'),
            'name' => 'Teacher Opt',
            'username' => 'teacher_opt',
            'email' => 'teacher.opt@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->classroom = Classroom::create([
            'academic_year_id' => $this->year->id,
            'homeroom_teacher_id' => $this->teacher->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->student = User::create([
            'role_id' => Role::where('slug', Role::STUDENT)->value('id'),
            'classroom_id' => $this->classroom->id,
            'name' => 'Student Opt',
            'username' => 'student_opt',
            'email' => 'student.opt@test.local',
            'telegram_chat_id' => '987654321',
            'password' => bcrypt('password'),
        ]);

        $this->parent = User::create([
            'role_id' => Role::where('slug', Role::PARENT)->value('id'),
            'name' => 'Parent Opt',
            'username' => 'parent_opt',
            'email' => 'parent.opt@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->parent->children()->attach($this->student->id);
    }

    public function test_announcements_respect_target_role_and_appear_on_dashboard(): void
    {
        // Admin publishes a pinned announcement for everyone and a teacher-only notice
        $this->actingAs($this->admin)
            ->post(route('announcements.store'), [
                'title' => 'School Holiday Notice',
                'content' => 'School is closed next Monday.',
                'target_role' => 'all',
                'is_pinned' => '1',
                'event_date' => today()->addDays(5)->toDateString(),
            ])
            ->assertRedirect(route('announcements.index'));

        $this->actingAs($this->admin)
            ->post(route('announcements.store'), [
                'title' => 'Faculty Internal Meeting',
                'content' => 'Teachers meeting at 14:00.',
                'target_role' => 'teacher',
            ])
            ->assertRedirect(route('announcements.index'));

        // Student sees 'all' announcement on dashboard & announcements page, but NOT teacher-only
        $this->actingAs($this->student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('School Holiday Notice')
            ->assertDontSee('Faculty Internal Meeting');

        $this->actingAs($this->student)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('School Holiday Notice')
            ->assertDontSee('Faculty Internal Meeting');

        // Student cannot create announcements
        $this->actingAs($this->student)
            ->get(route('announcements.create'))
            ->assertForbidden();

        // Teacher sees both
        $this->actingAs($this->teacher)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('School Holiday Notice')
            ->assertSee('Faculty Internal Meeting');
    }

    public function test_partial_installment_payments_transition_bill_from_unpaid_to_partial_to_paid(): void
    {
        $bill = Bill::create([
            'student_id' => $this->student->id,
            'title' => 'Building Development Fee',
            'amount' => 1000000,
            'paid_amount' => 0,
            'due_date' => today()->addDays(30)->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        // First installment: Rp 400.000 via QRIS -> Bill becomes Partially Paid (left Rp 600.000)
        $this->actingAs($this->student)
            ->post(route('bills.pay.store', $bill), [
                'method' => 'qris',
                'amount' => 400000,
            ])
            ->assertRedirect(route('bills.index'));

        $bill->refresh();
        $this->assertSame(BillStatus::Partial, $bill->status);
        $this->assertEquals(400000.0, (float) $bill->paid_amount);
        $this->assertEquals(600000.0, $bill->remainingAmount());

        // Overpaying beyond remaining balance is rejected
        $this->actingAs($this->student)
            ->post(route('bills.pay.store', $bill), [
                'method' => 'qris',
                'amount' => 700000,
            ])
            ->assertSessionHasErrors('amount');

        // Second installment: remaining Rp 600.000 -> Bill becomes Paid with official receipt number
        $this->actingAs($this->parent)
            ->post(route('bills.pay.store', $bill), [
                'method' => 'virtual_account',
                'amount' => 600000,
            ])
            ->assertRedirect(route('parent.children.bills', $this->student->id));

        $bill->refresh();
        $this->assertSame(BillStatus::Paid, $bill->status);
        $this->assertEquals(1000000.0, (float) $bill->paid_amount);
        $this->assertEquals(0.0, $bill->remainingAmount());
        $this->assertNotNull($bill->receipt_number);
        $this->assertSame(2, BillPayment::where('bill_id', $bill->id)->where('status', PaymentStatus::Verified->value)->count());
    }

    public function test_recurring_spp_template_and_scheduler_command_generate_monthly_bills_once(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.recurring-bills.store'), [
                'title_pattern' => 'SPP Auto {month} {year}',
                'target_type' => 'classroom',
                'classroom_id' => $this->classroom->id,
                'amount' => 750000,
                'day_of_month' => 1,
                'due_days_after' => 10,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.recurring-bills.index'));

        $template = RecurringBillTemplate::firstOrFail();
        $expectedTitle = $template->renderTitle();

        // Run Artisan command -> generates 1 bill and marks current month complete
        $this->artisan('siakad:generate-recurring-bills', ['--force' => true])
            ->expectsOutput('Generated 1 recurring bill(s) from 1 template(s).')
            ->assertExitCode(0);

        $this->assertDatabaseHas('bills', [
            'student_id' => $this->student->id,
            'title' => $expectedTitle,
        ]);

        // Running again in the same month generates 0 duplicate bills
        $this->artisan('siakad:generate-recurring-bills', ['--force' => true])
            ->expectsOutput('Generated 0 recurring bill(s) from 0 template(s).')
            ->assertExitCode(0);
    }

    public function test_free_telegram_channel_dispatches_message_when_bot_token_and_chat_id_are_set(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        config()->set('services.telegram.bot_token', 'test-free-bot-token');

        $bill = Bill::create([
            'student_id' => $this->student->id,
            'title' => 'Telegram Alert Bill',
            'amount' => 250000,
            'due_date' => today()->addDays(7)->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        $this->student->notify(new BillReminderNotification($bill, 'created'));

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.telegram.org/bottest-free-bot-token/sendMessage')
                && $request['chat_id'] === '987654321'
                && str_contains((string) $request['text'], 'Telegram Alert Bill');
        });
    }
}
