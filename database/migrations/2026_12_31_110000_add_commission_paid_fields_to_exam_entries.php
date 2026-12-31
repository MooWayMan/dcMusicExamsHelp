<?php

// database/migrations/2026_12_31_110000_add_commission_paid_fields_to_exam_entries.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trinity pays a MyTrinity Rock & Pop session booking by booking, so part of a
 * session can be paid while the rest waits. These say which pupils a
 * remittance has paid for. Written by App\Services\RemittanceReconciler; read
 * by it, by CommissionLedger and by the Orders pages. Every other order is
 * paid whole, on orders.commission_paid_at, and leaves these empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_entries', function (Blueprint $table) {
            $table->date('commission_paid_at')->nullable();
            $table->decimal('commission_paid_amount', 8, 2)->nullable();
            $table->string('commission_booking_number')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('exam_entries', function (Blueprint $table) {
            $table->dropIndex(['commission_booking_number']);
            $table->dropColumn(['commission_paid_at', 'commission_paid_amount', 'commission_booking_number']);
        });
    }
};
