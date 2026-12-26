<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->string('status', 20)->default('unpaid')->change();
            $table->decimal('paid_amount', 12, 2)->unsigned()->default(0)->after('amount');
        });

        // Backfill already-paid bills so paid_amount matches their full amount
        DB::table('bills')
            ->where('status', 'paid')
            ->update(['paid_amount' => DB::raw('amount')]);

        Schema::create('recurring_bill_templates', function (Blueprint $table) {
            $table->id();
            $table->string('title_pattern', 200); // e.g. "SPP {month} {year}"
            $table->text('description')->nullable();
            $table->string('target_type', 30); // classroom, grade_level, academic_year, all_students

            $table->foreignId('classroom_id')
                ->nullable()
                ->constrained('classrooms')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->string('grade_level', 50)->nullable();

            $table->foreignId('academic_year_id')
                ->nullable()
                ->constrained('academic_years')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->decimal('amount', 12, 2)->unsigned();
            $table->unsignedTinyInteger('day_of_month')->default(1); // 1..28
            $table->unsignedSmallInteger('due_days_after')->default(10);
            $table->boolean('is_active')->default(true);
            $table->string('last_generated_month', 7)->nullable(); // YYYY-MM
            $table->timestamps();

            $table->index(['is_active', 'day_of_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurring_bill_templates');

        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
        });
    }
};
