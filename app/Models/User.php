<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'first_name', 'last_name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'google_id', 'forget_password_token'])]
class User extends Authenticatable
{
    protected $attributes = ['is_active' => true];

    public function clientAccount(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function isMember(): bool
    {
        return $this->role?->code === Role::MEMBER;
    }

    public function hasCompleteMemberProfile(): bool
    {
        return filled($this->telephone) && filled($this->address);
    }

    public function isAdmin(): bool
    {
        return $this->is_active && $this->role?->code === Role::ADMIN;
    }

    public function usesClientDashboard(): bool
    {
        return ! $this->isAdmin();
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }

    public function contracts(): BelongsToMany
    {
        return $this->belongsToMany(Contract::class)->using(ContractAssignment::class)
            ->withPivot(['uses_contract_duration', 'starts_at', 'ends_at']);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login' => 'datetime',
            'verified_status' => 'boolean',
            'forget_password_token' => 'hashed',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
