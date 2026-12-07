<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['first_name', 'middle_name', 'last_name', 'date_of_birth', 'parish_of_birth', 'home_address', 'email', 'cell_phone', 'home_phone', 'gender', 'instagram', 'facebook', 'tiktok', 'other_social_media'])]
#[Hidden(['first_name', 'middle_name', 'last_name', 'date_of_birth', 'parish_of_birth', 'home_address', 'email', 'cell_phone', 'home_phone', 'gender', 'instagram', 'facebook', 'tiktok', 'other_social_media'])]
class WorkTravelPersonalDetail extends Model
{
    public const array FIELD_MAP = [
        'firstname' => 'first_name',
        'middlename' => 'middle_name',
        'lastname' => 'last_name',
        'dateofbirth' => 'date_of_birth',
        'parishofbirth' => 'parish_of_birth',
        'homeaddress' => 'home_address',
        'email' => 'email',
        'cellphone' => 'cell_phone',
        'homephone' => 'home_phone',
        'gender' => 'gender',
        'instagram' => 'instagram',
        'facebook' => 'facebook',
        'tiktok' => 'tiktok',
        'othersocialmedia' => 'other_social_media',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(WorkTravelApplication::class, 'application_id');
    }

    protected function casts(): array
    {
        return [
            'first_name' => 'encrypted:json',
            'middle_name' => 'encrypted:json',
            'last_name' => 'encrypted:json',
            'date_of_birth' => 'encrypted:json',
            'parish_of_birth' => 'encrypted:json',
            'home_address' => 'encrypted:json',
            'email' => 'encrypted:json',
            'cell_phone' => 'encrypted:json',
            'home_phone' => 'encrypted:json',
            'gender' => 'encrypted:json',
            'instagram' => 'encrypted:json',
            'facebook' => 'encrypted:json',
            'tiktok' => 'encrypted:json',
            'other_social_media' => 'encrypted:json',
        ];
    }
}
