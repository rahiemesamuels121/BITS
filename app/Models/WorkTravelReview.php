<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['additional_data', 'additional_payment_data', 'submitted_at'])]
#[Hidden(['additional_data', 'additional_payment_data'])]
class WorkTravelReview extends Model
{
    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return ['additional_data' => 'encrypted:array', 'additional_payment_data' => 'encrypted:array', 'submitted_at' => 'datetime'];
    }
}
