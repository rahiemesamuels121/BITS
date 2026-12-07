<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['amount_paid', 'currency_code', 'payment_reference', 'submitted_at', 'notes', 'receipt_path'])]
#[Hidden(['amount_paid', 'currency_code', 'payment_reference', 'submitted_at', 'notes', 'receipt_path'])]
class WorkTravelPayment extends Model
{
    public const array FIELD_MAP = [
        'AmountPaid' => 'amount_paid',
        'CurrencyCode' => 'currency_code',
        'PaymentReference' => 'payment_reference',
        'SubmittedAt' => 'submitted_at',
        'Notes' => 'notes',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return [
            'amount_paid' => 'encrypted:json',
            'currency_code' => 'encrypted:json',
            'payment_reference' => 'encrypted:json',
            'submitted_at' => 'encrypted:json',
            'notes' => 'encrypted:json',
        ];
    }
}
