<?php

namespace App\Console\Commands;

use App\Models\WorkTravelApplication;
use App\Services\WorkTravelApplicationService;
use Illuminate\Console\Command;

class SplitWorkTravelApplications extends Command
{
    protected $signature = 'work-travel:split-steps';

    protected $description = 'Move existing encrypted Work & Travel answers into linked step tables';

    public function handle(WorkTravelApplicationService $applications): int
    {
        $migrated = 0;
        WorkTravelApplication::query()->whereNotNull('application')->chunkById(100, function ($records) use ($applications, &$migrated): void {
            foreach ($records as $record) {
                if ($applications->saveSteps($record, $record->application ?? [], $record->payment ?? [], $record->receipt_path ?? '')) {
                    $migrated++;
                }
            }
        });
        $this->info('Migrated '.$migrated.' applications into linked step tables.');

        return self::SUCCESS;
    }
}
