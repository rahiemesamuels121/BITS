<?php

namespace Database\Factories;

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\WorkTravelApplication;
use App\Models\WorkTravelDocument;
use App\Models\WorkTravelDocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkTravelDocument> */
class WorkTravelDocumentFactory extends Factory
{
    public function definition(): array
    {
        return ['application_id' => WorkTravelApplication::factory(), 'document_type_id' => WorkTravelDocumentType::factory(),
            'uploaded_status_id' => CodeWorkAndTravelApplicationStatus::factory(),
            'file_path' => 'work-travel/documents/test.pdf', 'original_name' => 'document.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100];
    }
}
