<?php

namespace Database\Seeders;

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\WorkTravelDocumentType;
use Illuminate\Database\Seeder;

class WorkTravelDocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CodeWorkAndTravelApplicationStatusSeeder::class);
        $statuses = CodeWorkAndTravelApplicationStatus::pluck('id', 'code');
        $stageStatuses = [1 => 'awaiting_registration_document', 2 => 'awaiting_program_fee_payment', 3 => 'interview_placement', 5 => 'pre_departure'];
        foreach ([
            [1, 'REGISTRATION_FORM', 'Registration Form', 1, true],
            [2, 'PRE_SCREENING_FORM', 'Pre-Screening Form', 1, true],
            [3, 'TERMS_CONDITIONS', 'Terms & Conditions', 1, true],
            [4, 'PASSPORT_PHOTOS', 'Passport-Sized Photos', 2, true],
            [5, 'RESUME', 'Updated Resume', 2, true],
            [6, 'STATUS_LETTER', 'Institution Status Letter', 2, true],
            [7, 'TRANSCRIPT', 'Academic Transcript', 2, true],
            [8, 'PASSPORT', 'Valid Passport', 2, true],
            [9, 'SCHOOL_ID', 'School ID', 2, true],
            [10, 'PREVIOUS_US_VISA', 'Previous U.S. Visa', 2, false],
            [11, 'JOB_OFFER', 'Official Job Offer', 3, true],
            [12, 'SPONSOR_DOCUMENTS', 'Sponsor Documents', 3, true],
            [13, 'FLIGHT_DETAILS', 'Flight Details', 5, true],
        ] as [$legacyId, $code, $name, $stageId, $required]) {
            WorkTravelDocumentType::firstOrCreate(['document_code' => $code], [
                'legacy_document_type_id' => $legacyId, 'document_name' => $name,
                'legacy_required_stage_id' => $stageId, 'required_status_id' => $statuses[$stageStatuses[$stageId]],
                'is_required' => $required, 'is_active' => true,
            ]);
        }
    }
}
