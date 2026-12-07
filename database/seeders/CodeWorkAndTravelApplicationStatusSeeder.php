<?php

namespace Database\Seeders;

use App\Models\CodeWorkAndTravelApplicationStatus;
use Illuminate\Database\Seeder;

class CodeWorkAndTravelApplicationStatusSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            CodeWorkAndTravelApplicationStatus::REGISTERED => 'Registered',
            CodeWorkAndTravelApplicationStatus::SUBMITTED => 'Submitted',
            CodeWorkAndTravelApplicationStatus::PENDING_REVIEW => 'Pending review',
            CodeWorkAndTravelApplicationStatus::AWAITING_REGISTRATION_DOCUMENT => 'Awaiting registration document',
            CodeWorkAndTravelApplicationStatus::AWAITING_PROGRAM_FEE_PAYMENT => 'Awaiting program fee payment',
            'interview_placement' => 'Interview & Job Placement',
            'visa_processing' => 'Visa Processing',
            'pre_departure' => 'Pre-Departure',
            'ready_to_travel' => 'Ready to Travel',
        ] as $code => $name) {
            $status = CodeWorkAndTravelApplicationStatus::query()->firstOrCreate(['code' => $code], ['name' => $name] + (CodeWorkAndTravelApplicationStatus::WORKFLOW[$code] ?? []));
            foreach (CodeWorkAndTravelApplicationStatus::WORKFLOW[$code] ?? [] as $field => $value) {
                if ($status->{$field} === null) {
                    $status->{$field} = $value;
                }
            }
            $status->save();
        }
    }
}
