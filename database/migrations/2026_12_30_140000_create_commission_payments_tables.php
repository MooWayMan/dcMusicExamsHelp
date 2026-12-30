<?php

// database/migrations/2026_12_30_140000_create_commission_payments_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the commission sums need, and the record of what has been paid.
 *
 * exam_entries.booked_on is Trinity's "Enrolment Date", which the importer
 * read but never saved: commission is only earned on exams booked after the
 * teacher joined. commission_decision is Paul's answer on an entry the sums
 * could not settle by themselves.
 *
 * A payment line keeps its own copy of the candidate and exam, so the record
 * HMRC may ask for stays readable whatever happens to the entry later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_entries', function (Blueprint $table) {
            $table->date('booked_on')->nullable()->after('exam_date');
            $table->string('commission_decision', 10)->nullable(); // count, skip
        });

        Schema::create('commission_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_contact_id')->nullable()->constrained('exam_contacts')->nullOnDelete();
            $table->string('email')->index();
            $table->string('payee_name', 150);
            $table->date('paid_on');
            $table->integer('total_pence');
            $table->timestamps();
        });

        Schema::create('commission_payment_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commission_payment_id')->constrained('commission_payments')->cascadeOnDelete();
            $table->foreignId('exam_entry_id')->nullable()->constrained('exam_entries')->nullOnDelete();
            $table->string('candidate_name');
            $table->string('exam');
            $table->date('exam_date')->nullable();
            $table->integer('amount_pence'); // negative when taking back a refunded exam
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_payment_lines');
        Schema::dropIfExists('commission_payments');
        Schema::table('exam_entries', function (Blueprint $table) {
            $table->dropColumn(['booked_on', 'commission_decision']);
        });
    }
};
