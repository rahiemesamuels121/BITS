<?php

namespace App\Models;

use Database\Factories\WorkAndTravelProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'year', 'starts_at', 'duration', 'duration_unit', 'description', 'code_program_type_id'])]
class WorkAndTravelProgram extends Model
{
    /** @use HasFactory<WorkAndTravelProgramFactory> */
    use HasFactory;

    protected $table = 'work_and_travel_programs';

    public static function forYear(int $year): self
    {
        return self::query()->firstOrCreate(['year' => $year], ['name' => 'Work & Travel '.$year, 'code_program_type_id' => self::defaultCategoryId(), 'duration_unit' => 'months']);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(WorkTravelApplication::class, 'work_and_travel_program_id');
    }

    public static function defaultCategoryId(): int
    {
        DB::table('code_program_type')->insertOrIgnore(['name' => 'Youth Mobility and Travel Education']);

        return (int) DB::table('code_program_type')->where('name', 'Youth Mobility and Travel Education')->value('id');
    }

    public function durationLabel(): string
    {
        if ($this->duration === null) {
            return 'To be confirmed';
        }
        $unit = $this->duration_unit ?? 'months';

        return $this->duration.' '.($this->duration === 1 ? rtrim($unit, 's') : $unit);
    }

    protected function casts(): array
    {
        return ['year' => 'integer', 'starts_at' => 'datetime', 'duration' => 'integer'];
    }
}
