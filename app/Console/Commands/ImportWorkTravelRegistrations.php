<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Models\WorkTravelApplication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportWorkTravelRegistrations extends Command
{
    protected $signature = 'work-travel:import-registrations {program : Former catalogue entry ID}';

    protected $description = 'Move Work & Travel programme registrations into dedicated applications and remove the former catalogue entry';

    public function handle(): int
    {
        $program = Program::query()->find($this->argument('program'));
        if (! $program || $program->name !== 'Work & Travel '.config('gpa.application_year')) {
            $this->error('The selected record is not the current Work & Travel catalogue entry.');

            return self::FAILURE;
        }
        $count = DB::transaction(function () use ($program): int {
            $program = Program::query()->lockForUpdate()->findOrFail($program->id);
            $registrations = $program->registrations()->lockForUpdate()->get();
            foreach ($registrations as $registration) {
                $record = WorkTravelApplication::firstOrCreate([
                    'user_id' => $registration->user_id, 'year' => config('gpa.application_year'),
                ], ['stages' => []]);
                if ($record->wasRecentlyCreated) {
                    $record->forceFill(['created_at' => $registration->created_at])->save();
                }
                if ($record->registration_details === null) {
                    $record->update(['registration_details' => [
                        'details' => $registration->details,
                        'registered_at' => $registration->created_at,
                        'former_registration_id' => $registration->id,
                        'programme' => $program->only(['name', 'description', 'starts_at', 'duration', 'duration_unit']),
                    ]]);
                }
            }
            $program->registrations()->delete();
            $program->delete();

            return $registrations->count();
        });
        $this->info('Moved '.$count.' registrations. Removed the former Work & Travel catalogue entry.');

        return self::SUCCESS;
    }
}
