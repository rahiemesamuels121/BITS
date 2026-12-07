<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['university', 'school_address', 'programme_of_study', 'academic_year', 'departure_date', 'return_date'])]
#[Hidden(['university', 'school_address', 'programme_of_study', 'academic_year', 'departure_date', 'return_date'])]
class WorkTravelUniversityDetail extends Model
{
    public const array FIELD_MAP = [
        'university' => 'university',
        'schooladdress' => 'school_address',
        'programmeofstudy' => 'programme_of_study',
        'academicyear' => 'academic_year',
        'departuredate' => 'departure_date',
        'returndate' => 'return_date',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return [
            'university' => 'encrypted:json',
            'school_address' => 'encrypted:json',
            'programme_of_study' => 'encrypted:json',
            'academic_year' => 'encrypted:json',
            'departure_date' => 'encrypted:json',
            'return_date' => 'encrypted:json',
        ];
    }
}
