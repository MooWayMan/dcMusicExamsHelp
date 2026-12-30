<?php

// app/Models/CommissionPayment.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One bank transfer to a scheme member, with a line for each exam it covers.
 * Written only by App\Services\CommissionPayments. No bank details, ever.
 */
class CommissionPayment extends Model
{
    protected $fillable = ['exam_contact_id', 'email', 'payee_name', 'paid_on', 'total_pence'];

    protected function casts(): array
    {
        return [
            'paid_on' => 'date',
            'total_pence' => 'integer',
        ];
    }

    public function exams(): HasMany
    {
        return $this->hasMany(CommissionPaymentLine::class)->orderBy('id');
    }
}
