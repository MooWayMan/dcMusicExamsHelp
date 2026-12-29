<?php

// database/migrations/2026_12_29_210000_create_commission_members_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teachers and schools who joined the commission scheme, with the rules they
 * agreed to and when. One row per agreement: a new version of the rules is a
 * new row, so an earlier agreement is never overwritten.
 *
 * Bank details are NOT kept here or anywhere on the site. They live only in
 * Paul's banking app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email');
            $table->string('joining_as', 20); // teacher, school
            // Empty, not null, for a teacher: Postgres treats nulls as all
            // different, which would let the unique index miss duplicates.
            $table->string('school_name', 150)->default('');
            $table->string('pupils_per_year', 20);
            $table->unsignedSmallInteger('rules_version');
            $table->json('rules_agreed');
            $table->timestamp('agreed_at');
            $table->string('source', 50)->nullable(); // utm_source of the advert or link
            $table->timestamps();

            $table->unique(['email', 'joining_as', 'school_name', 'rules_version'], 'commission_members_agreement_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_members');
    }
};
