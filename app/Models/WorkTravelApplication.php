<?php

namespace App\Models;

use Database\Factories\WorkTravelApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'year', 'application', 'payment', 'receipt_path', 'stages'])]
#[Hidden(['application', 'payment', 'receipt_path'])]
class WorkTravelApplication extends Model
{
    /** @use HasFactory<WorkTravelApplicationFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['application' => 'encrypted:array', 'payment' => 'encrypted:array', 'stages' => 'array', 'year' => 'integer'];
    }

    /** @return list<array<string, mixed>> */
    public static function initialStages(): array
    {
        $stages = [];
        foreach (array_keys(config('gpa-application.stage_descriptions')) as $index => $code) {
            $stages[] = [
                'stagecode' => $code,
                'stagename' => ucwords(strtolower(str_replace('_', ' ', $code))),
                'displayorder' => $index + 1,
                'statuscode' => $index === 0 ? 'COMPLETED' : 'NOT_STARTED',
                'statusname' => $index === 0 ? 'Completed' : 'Not started',
                'completedat' => $index === 0 ? now()->toIso8601String() : null,
                'startedat' => $index === 0 ? now()->toIso8601String() : null,
                'notes' => $index === 0 ? 'Application received. Payment proof is awaiting staff verification.' : null,
            ];
        }

        return $stages;
    }
}
