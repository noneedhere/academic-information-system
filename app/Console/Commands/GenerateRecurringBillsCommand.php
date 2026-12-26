<?php

namespace App\Console\Commands;

use App\Models\RecurringBillTemplate;
use App\Services\BillService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class GenerateRecurringBillsCommand extends Command
{
    protected $signature = 'siakad:generate-recurring-bills {--force : Ignore day_of_month check}';

    protected $description = 'Automatically generate monthly recurring tuition bills from active templates';

    public function __construct(
        private BillService $billService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = now();
        $currentMonth = $now->format('Y-m');
        $force = (bool) $this->option('force');

        $templates = RecurringBillTemplate::where('is_active', true)
            ->where(function ($q) use ($currentMonth): void {
                $q->whereNull('last_generated_month')
                    ->orWhere('last_generated_month', '!=', $currentMonth);
            })
            ->when(! $force, fn ($q) => $q->where('day_of_month', '<=', $now->day))
            ->get();

        $totalCreated = 0;

        foreach ($templates as $template) {
            try {
                $result = $this->billService->generateBulkBills([
                    'target_type' => $template->target_type,
                    'classroom_id' => $template->classroom_id,
                    'grade_level' => $template->grade_level,
                    'academic_year_id' => $template->academic_year_id,
                    'title' => $template->renderTitle($now),
                    'description' => $template->description,
                    'amount' => $template->amount,
                    'due_date' => $now->copy()->addDays($template->due_days_after)->toDateString(),
                    'status' => 'unpaid',
                    'skip_duplicates' => true,
                ]);

                $template->update(['last_generated_month' => $currentMonth]);
                $totalCreated += $result['created'];
            } catch (ValidationException $e) {
                $this->warn("Skipped template #{$template->id} ({$template->title_pattern}): no matching students.");
            }
        }

        $this->info("Generated {$totalCreated} recurring bill(s) from {$templates->count()} template(s).");

        return self::SUCCESS;
    }
}
