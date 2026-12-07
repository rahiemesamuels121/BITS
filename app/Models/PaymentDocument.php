<?php

namespace App\Models;

use Database\Factories\PaymentDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['amount_paid', 'currency_code', 'payment_reference', 'file_path', 'original_name', 'mime_type', 'file_size'])]
#[Hidden(['amount_paid', 'currency_code', 'payment_reference', 'file_path', 'original_name', 'mime_type', 'file_size'])]
class PaymentDocument extends Model
{
    /** @use HasFactory<PaymentDocumentFactory> */
    use HasFactory;

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return ['amount_paid' => 'encrypted:json', 'currency_code' => 'encrypted:json', 'payment_reference' => 'encrypted:json', 'original_name' => 'encrypted', 'file_size' => 'integer'];
    }
}
