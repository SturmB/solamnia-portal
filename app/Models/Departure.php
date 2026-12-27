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
    /**
     * @param  array{id: string, email: string}  $directoryUser
     */
    public function matchesDirectoryUser(array $directoryUser): bool
    {
        return $this->username === $directoryUser['id']
            && strcasecmp($this->email, $directoryUser['email']) === 0;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'reason' => DepartureReason::class,
            'ended_at' => 'datetime',
        ];
    }
}
