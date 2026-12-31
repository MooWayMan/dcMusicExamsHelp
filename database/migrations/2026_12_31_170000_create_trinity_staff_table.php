<?php

// database/migrations/2026_12_31_170000_create_trinity_staff_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trinity_staff', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('job_title', 150)->nullable();
            $table->string('ask_about')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('status', 20)->default('current'); // TrinityStaff::STATUSES
            $table->date('last_heard_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trinity_staff');
    }
};
