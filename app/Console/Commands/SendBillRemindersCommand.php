<?php

namespace App\Console\Commands;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Notifications\BillReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendBillRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'siakad:send-bill-reminders';

    /**
     * The console command description.
     */
    protected $description = 'Send due-soon (H-3, H-1) and overdue reminders for unpaid student bills';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = today();
        $inOneDay = $today->copy()->addDay()->toDateString();
        $inThreeDays = $today->copy()->addDays(3)->toDateString();

        $bills = Bill::with('student')
            ->where('status', BillStatus::Unpaid)
            ->where(function ($q) use ($today, $inOneDay, $inThreeDays): void {
                $q->whereDate('due_date', '<', $today->toDateString())
                    ->orWhereDate('due_date', $inOneDay)
                    ->orWhereDate('due_date', $inThreeDays);
            })
            ->get();

        $sentCount = 0;

        foreach ($bills as $bill) {
            if (! $bill->student) {
                continue;
            }

            $eventType = $bill->due_date->lt($today) ? 'overdue' : 'due_soon';

            // Avoid sending duplicate reminders for the same bill on the same day
            $alreadySentToday = DB::table('notifications')
                ->where('notifiable_id', $bill->student_id)
                ->where('type', BillReminderNotification::class)
                ->whereDate('created_at', $today->toDateString())
                ->where('data', 'like', '%"bill_id":'.$bill->id.'%')
                ->exists();

            if ($alreadySentToday) {
                continue;
            }

            $bill->student->notify(new BillReminderNotification($bill, $eventType));
            $sentCount++;
        }

        $this->info("Dispatched {$sentCount} bill reminder notification(s).");

        return self::SUCCESS;
    }
}
