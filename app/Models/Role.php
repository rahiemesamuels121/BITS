<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name'])]
class Role extends Model
{
    public const string AGENCY = 'agency';

    public const string ADMIN = 'admin';

    public const string STAFF = 'staff';

    public const string APPLICANT = 'applicant';

    public const string MEMBER = 'member';

    public const int MEMBER_ID = 4;

    public static function signupMember(): self
    {
        $role = self::query()->whereKey(self::MEMBER_ID)->where('code', self::MEMBER)->first();
        abort_unless($role, 503, 'Member registration is temporarily unavailable.');

        return $role;
    }

    public static function member(): self
    {
        return self::firstOrCreate(['code' => self::MEMBER], ['name' => 'Member']);
    }

    public static function applicant(): self
    {
        return self::firstOrCreate(['code' => self::APPLICANT], ['name' => 'Applicant']);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
