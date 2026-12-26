<?php

namespace App\Models;

use App\Enums\DepartureReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'original_user_id',
    'username',
    'email',
    'oidc_sub',
    'reason',
    'ended_at',
])]
class Departure extends Model
{
    #[Override]
    protected function casts(): array
    {
        return [
            'reason' => DepartureReason::class,
            'ended_at' => 'datetime',
        ];
    }
}
