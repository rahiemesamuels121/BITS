<?php

namespace App\Models;

use Database\Factories\WorkTravelDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['file_path', 'original_name', 'mime_type', 'file_size', 'uploaded_status_id'])]
#[Hidden(['file_path', 'original_name'])]
class WorkTravelDocument extends Model
{
    /** @use HasFactory<WorkTravelDocumentFactory> */
    use HasFactory;

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(WorkTravelDocumentType::class, 'document_type_id');
    }

    public function uploadedStatus(): BelongsTo
    {
        return $this->belongsTo(CodeWorkAndTravelApplicationStatus::class, 'uploaded_status_id');
    }

    protected function casts(): array
    {
        return ['original_name' => 'encrypted', 'file_size' => 'integer'];
    }
}
