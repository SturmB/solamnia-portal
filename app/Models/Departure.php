<?php

namespace App\Models;

use App\Enums\DepartureReason;
use App\Enums\DirectoryIdentityStatus;
use App\Exceptions\LldapException;
use App\Services\Lldap;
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
    'directory_cleaned_at',
])]
class Departure extends Model
{
    public function checkDirectoryIdentity(Lldap $lldap): DirectoryIdentityStatus
    {
        if ($this->username === null) {
            return DirectoryIdentityStatus::NeedsReview;
        }

        try {
            $directoryUser = $lldap->findUser($this->username);
        } catch (LldapException $e) {
            report($e);

            return DirectoryIdentityStatus::NeedsReview;
        }

        if ($directoryUser === null) {
            return DirectoryIdentityStatus::Absent;
        }

        return $this->matchesDirectoryUser($directoryUser)
            ? DirectoryIdentityStatus::Verified
            : DirectoryIdentityStatus::NeedsReview;
    }

    /**
     * @param  array{id: string, email: string}  $directoryUser
     */
    private function matchesDirectoryUser(array $directoryUser): bool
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
            'directory_cleaned_at' => 'datetime',
        ];
    }
}
