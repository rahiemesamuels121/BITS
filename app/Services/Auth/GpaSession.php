<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Auth;

class GpaSession
{
    /** @return array{id: int, name: string, role: string}|null */
    public function current(): ?array
    {
        $user = Auth::user();

        return $user?->is_active && $user->isMember()
            ? ['id' => (int) $user->id, 'name' => $user->name, 'role' => (string) $user->role_id]
            : null;
    }
}
