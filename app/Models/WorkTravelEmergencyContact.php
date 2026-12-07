<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'relation', 'address', 'phone', 'email', 'contact_number'])]
#[Hidden(['name', 'relation', 'address', 'phone', 'email', 'contact_number'])]
class WorkTravelEmergencyContact extends Model
{
    public const array FIELD_MAP = [
        'name' => 'name',
        'relation' => 'relation',
        'address' => 'address',
        'phone' => 'phone',
        'email' => 'email',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return [
            'name' => 'encrypted:json',
            'relation' => 'encrypted:json',
            'address' => 'encrypted:json',
            'phone' => 'encrypted:json',
            'email' => 'encrypted:json',
            'contact_number' => 'integer',
        ];
    }
}
