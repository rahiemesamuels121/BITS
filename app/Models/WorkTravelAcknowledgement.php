<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['all_acknowledgements_approved', 'applicant_signature', 'signature_date', 'initials'])]
#[Hidden(['all_acknowledgements_approved', 'applicant_signature', 'signature_date', 'initials'])]
class WorkTravelAcknowledgement extends Model
{
    public const array FIELD_MAP = [
        'allacknowledgementsapproved' => 'all_acknowledgements_approved',
        'applicantsignature' => 'applicant_signature',
        'signaturedate' => 'signature_date',
        'initials' => 'initials',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return [
            'all_acknowledgements_approved' => 'encrypted:json',
            'applicant_signature' => 'encrypted:json',
            'signature_date' => 'encrypted:json',
            'initials' => 'encrypted:json',
        ];
    }
}
