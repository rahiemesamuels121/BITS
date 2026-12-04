<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['company', 'first_name', 'last_name', 'email', 'password', 'status'])]
#[Hidden(['password', 'remember_token', 'forget_password_token'])]
class Client extends Authenticatable
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessionFingerprint(): string
    {
        return hash_hmac('sha256', $this->getAuthPassword(), (string) config('app.key'));
    }

    public static function syncAccount(User $user): self
    {
        $names = preg_split('/\\s+/', trim($user->name), 2);
        $client = self::firstOrNew(['user_id' => $user->id]);
        $client->forceFill([
            'user_id' => $user->id,
            'company' => $client->company ?: $user->name,
            'first_name' => $user->first_name ?: ($names[0] ?? ''),
            'last_name' => $user->last_name ?: ($names[1] ?? ''),
            'email' => $user->email,
            'password' => $user->getAuthPassword(),
            'status' => $user->is_active && ! $user->trashed(),
            'verified_status' => $user->email_verified_at !== null,
        ])->save();

        return $client;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'boolean',
            'verified_status' => 'boolean',
            'last_login' => 'datetime',
            'forget_password_token' => 'hashed',
        ];
    }
}
