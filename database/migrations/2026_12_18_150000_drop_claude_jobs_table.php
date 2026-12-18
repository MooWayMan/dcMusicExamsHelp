<?php

// database/migrations/2026_12_18_150000_drop_claude_jobs_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Claude Jobs page is gone (18 Dec 2026): Paul's scheduled tasks run on
 * his iMac, and Claude offers no API trigger for those, so no button in the
 * app could ever start one. Run now in Claude does that job.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('claude_jobs');
    }

    public function down(): void
    {
        Schema::create('claude_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('description', 500)->nullable();
            $table->string('schedule_label', 100)->nullable();
            $table->string('trigger_id', 100)->unique();
            $table->text('token')->nullable();
            $table->timestamp('last_started_at')->nullable();
            $table->foreignId('last_started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('last_session_url', 500)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });
    }
};
