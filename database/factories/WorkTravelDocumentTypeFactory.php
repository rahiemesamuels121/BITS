<?php

namespace Database\Factories;

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\WorkTravelDocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkTravelDocumentType> */
class WorkTravelDocumentTypeFactory extends Factory
{
    public function definition(): array
    {
        return ['document_code' => fake()->unique()->lexify('DOCUMENT_????????'), 'document_name' => 'Supporting document',
            'required_status_id' => CodeWorkAndTravelApplicationStatus::factory(), 'is_required' => true, 'is_active' => true];
    }
}
