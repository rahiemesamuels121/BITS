<?php

namespace App\Services\Auth;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;

class GpaSession
{
    /** @return array{id: int, name: string, role: string, expires_at: int}|null */
    public function current(): ?array
    {
        $account = Session::get('gpa.account');

        if ($account === null || $account['expires_at'] <= now()->timestamp) {
            return null;
        }

        return $account;
    }

    public function token(): ?string
    {
        if ($this->current() === null || ! Session::has('gpa.token')) {
            return null;
        }

        try {
            return Crypt::decryptString(Session::get('gpa.token'));
        } catch (DecryptException) {
            $this->forget();

            return null;
        }
    }

    public function start(int $id, string $name, string $role, string $token): void
    {
        Session::regenerate(true);
        Session::put([
            'gpa.account' => [
                'id' => $id,
                'name' => $name,
                'role' => $role,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
            'gpa.token' => Crypt::encryptString($token),
        ]);
    }

    public function forget(): void
    {
        Session::forget(['gpa.account', 'gpa.token']);
    }
}
