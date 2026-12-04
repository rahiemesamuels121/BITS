<?php

namespace App\Models;

use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'code_program_type_id', 'starts_at'])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;

    public function registrations(): HasMany
    {
        return $this->hasMany(ProgramRegistration::class);
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }
}
