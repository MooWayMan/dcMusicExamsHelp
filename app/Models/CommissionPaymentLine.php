<?php

// app/Models/CommissionPaymentLine.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionPaymentLine extends Model
{
    protected $fillable = ['exam_entry_id', 'candidate_name', 'exam', 'exam_date', 'amount_pence'];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'amount_pence' => 'integer',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(CommissionPayment::class, 'commission_payment_id');
    }
}
