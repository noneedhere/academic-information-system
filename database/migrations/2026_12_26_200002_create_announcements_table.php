<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('author_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('classroom_id')
                ->nullable()
                ->constrained('classrooms')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->string('title', 200);
            $table->text('content');
            $table->string('target_role', 30)->default('all'); // all, teacher, student, parent
            $table->boolean('is_pinned')->default(false);
            $table->date('event_date')->nullable(); // optional academic calendar event date
            $table->timestamp('published_at')->useCurrent();
            $table->timestamps();

            $table->index(['is_pinned', 'published_at']);
            $table->index('target_role');
            $table->index('event_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
