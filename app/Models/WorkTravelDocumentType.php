<?php

namespace App\Models;

use Database\Factories\WorkTravelDocumentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['legacy_document_type_id', 'document_code', 'document_name', 'legacy_required_stage_id', 'required_status_id', 'is_required', 'is_active'])]
class WorkTravelDocumentType extends Model
{
    /** @use HasFactory<WorkTravelDocumentTypeFactory> */
    use HasFactory;

    public function requiredStatus(): BelongsTo
    {
        return $this->belongsTo(CodeWorkAndTravelApplicationStatus::class, 'required_status_id');
    }

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'is_active' => 'boolean'];
    }
}
