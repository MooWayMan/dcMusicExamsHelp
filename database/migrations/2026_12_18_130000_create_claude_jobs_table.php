<?php

// database/migrations/2026_12_18_130000_create_claude_jobs_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paul's Claude scheduled tasks that can be started from /admin/claude-jobs.
 * Each row holds the task's trigger id and its API token (encrypted), plus
 * what happened the last time it was started from here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claude_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('description', 500)->nullable();
            $table->string('schedule_label', 100)->nullable();
            $table->string('trigger_id', 100)->unique();
            $table->text('token');
            $table->timestamp('last_started_at')->nullable();
            $table->foreignId('last_started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('last_session_url', 500)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claude_jobs');
    }
};
