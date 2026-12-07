<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['previous_j1', 'previous_j1_details', 'previous_j1_count', 'overseas_sponsors', 'local_agency', 'passport_number', 'ssn', 'visa_refused', 'visa_refused_category', 'participation_summary'])]
#[Hidden(['previous_j1', 'previous_j1_details', 'previous_j1_count', 'overseas_sponsors', 'local_agency', 'passport_number', 'ssn', 'visa_refused', 'visa_refused_category', 'participation_summary'])]
class WorkTravelProgrammeDetail extends Model
{
    public const array FIELD_MAP = [
        'previousj1' => 'previous_j1',
        'previousj1details' => 'previous_j1_details',
        'previousj1count' => 'previous_j1_count',
        'overseassponsors' => 'overseas_sponsors',
        'localagency' => 'local_agency',
        'passportnumber' => 'passport_number',
        'ssn' => 'ssn',
        'visarefused' => 'visa_refused',
        'visarefusedcategory' => 'visa_refused_category',
        'participationsummary' => 'participation_summary',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return [
            'previous_j1' => 'encrypted:json',
            'previous_j1_details' => 'encrypted:json',
            'previous_j1_count' => 'encrypted:json',
            'overseas_sponsors' => 'encrypted:json',
            'local_agency' => 'encrypted:json',
            'passport_number' => 'encrypted:json',
            'ssn' => 'encrypted:json',
            'visa_refused' => 'encrypted:json',
            'visa_refused_category' => 'encrypted:json',
            'participation_summary' => 'encrypted:json',
        ];
    }
}
