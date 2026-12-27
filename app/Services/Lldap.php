<?php

namespace App\Services;

use App\Exceptions\LldapException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * The portal's provisioning surface into LLDAP, using the dedicated service
 * account (never the directory superuser): GraphQL for users and groups, LDAP
 * for the one thing GraphQL can't do, setting a password. A JWT is fetched
 * per request: acceptances are rare, so caching it buys nothing. A user's
 * `id` in LLDAP is their username.
 */
class Lldap
{
    public const string MEMBERS_GROUP = 'members';

    /** LDAP result code 49: the DN exists but the password is wrong. */
    private const int INVALID_CREDENTIALS = 49;

    /**
     * @return array{id: string, email: string}|null
     */
    public function findUser(string $id): ?array
    {
        // `users(filters:)` returns an empty list for a miss, where `user(userId:)`
        // would return a GraphQL error indistinguishable from any other failure.
        $users = $this->graphql(
            'query ($id: String!) { users(filters: { eq: { field: "user_id", value: $id } }) { id email } }',
            ['id' => $id],
        )['users'] ?? null;

        if ($users === []) {
            return null;
        }

        throw_unless(
            is_array($users)
                && array_is_list($users)
                && count($users) === 1
                && is_array($users[0])
                && is_string($users[0]['id'] ?? null)
                && is_string($users[0]['email'] ?? null),
            LldapException::class,
            __('LLDAP returned an invalid user lookup response.'),
        );

        return $users[0];
    }

    public function createUser(string $id, string $email, string $displayName): void
    {
        $this->graphql(
            'mutation ($user: CreateUserInput!) { createUser(user: $user) { id } }',
            ['user' => ['id' => $id, 'email' => $email, 'displayName' => $displayName]],
        );
    }

    public function updateDisplayName(string $id, string $displayName): void
    {
        $this->graphql(
            'mutation ($user: UpdateUserInput!) { updateUser(user: $user) { ok } }',
            ['user' => ['id' => $id, 'displayName' => $displayName]],
        );
    }

    public function deleteUser(string $id): void
    {
        $result = $this->graphql(
            'mutation ($userId: String!) { deleteUser(userId: $userId) { ok } }',
            ['userId' => $id],
        );

        throw_if(($result['deleteUser']['ok'] ?? false) !== true, new LldapException("LLDAP could not delete '{$id}'."));
    }

    public function addUserToGroup(string $id, string $groupName): void
    {
        $this->graphql(
            'mutation ($userId: String!, $groupId: Int!) { addUserToGroup(userId: $userId, groupId: $groupId) { ok } }',
            ['userId' => $id, 'groupId' => $this->groupId($groupName)],
        );
    }

    /**
     * Set a Member's password with LDAP Password Modify (RFC 3062), bound as the
     * service account. The password never enters an exception message.
     */
    public function setPassword(string $id, #[SensitiveParameter] string $password): void
    {
        $ldap = app(LdapConnection::class);

        if (! $ldap->bind($this->dn(config('services.lldap.username')), config('services.lldap.password'))) {
            throw new LldapException("LLDAP LDAP bind failed: {$ldap->error()}");
        }

        if (! $ldap->exopPasswd($this->dn($id), $password)) {
            throw new LldapException("LLDAP could not set the password for '{$id}': {$ldap->error()}");
        }
    }

    /**
     * Whether this is the Member's current password, checked by binding to LDAP
     * as the Member. The password never enters an exception message.
     * An empty password is refused up front, because LDAP treats it
     * as an anonymous bind and reports success. So is one containing a NUL byte,
     * which ext-ldap refuses to send and throws on instead.
     */
    public function checkPassword(string $id, #[SensitiveParameter] string $password): bool
    {
        if ($password === '' || Str::contains($password, "\0")) {
            return false;
        }

        $ldap = app(LdapConnection::class);

        if ($ldap->bind($this->dn($id), $password)) {
            return true;
        }

        if ($ldap->errno() === self::INVALID_CREDENTIALS) {
            return false;
        }

        throw new LldapException("LLDAP could not check the password for '{$id}': {$ldap->error()}");
    }

    private function dn(string $id): string
    {
        return 'uid='.ldap_escape($id, flags: LDAP_ESCAPE_DN).',ou=people,'.config('services.lldap.base_dn');
    }

    /**
     * Group ids are integers assigned per installation, so resolve by name every time.
     */
    private function groupId(string $name): int
    {
        $groups = $this->graphql('query { groups { id displayName } }')['groups'];

        $group = array_find($groups, fn (array $group): bool => $group['displayName'] === $name);

        return $group['id'] ?? throw new LldapException("LLDAP group '{$name}' does not exist.");
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed> the `data` object of the response
     */
    private function graphql(string $query, array $variables = []): array
    {
        $response = $this->send(
            fn () => Http::withToken($this->token())
                ->post($this->url('/api/graphql'), ['query' => $query, 'variables' => $variables]),
        );

        // GraphQL reports failures in-band with a 200, so the HTTP check alone is not enough.
        if ($errors = $response->json('errors')) {
            throw new LldapException(implode('; ', array_column($errors, 'message')));
        }

        $data = $response->json('data');

        throw_unless(
            is_array($data),
            LldapException::class,
            __('LLDAP returned an invalid GraphQL response.'),
        );

        return $data;
    }

    private function token(): string
    {
        $response = $this->send(
            fn () => Http::post($this->url('/auth/simple/login'), [
                'username' => config('services.lldap.username'),
                'password' => config('services.lldap.password'),
            ]),
        );

        $token = $response->json('token');

        throw_if(
            ! is_string($token) || trim($token) === '',
            LldapException::class,
            __('LLDAP returned an invalid authentication token.'),
        );

        return $token;
    }

    /**
     * Fold both ways an HTTP call fails (no connection, non-2xx) into one exception type.
     *
     * @param  callable(): Response  $request
     */
    private function send(callable $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException $e) {
            throw new LldapException("LLDAP unreachable: {$e->getMessage()}", previous: $e);
        }

        if ($response->failed()) {
            throw new LldapException("LLDAP responded {$response->status()}: {$response->body()}");
        }

        return $response;
    }

    private function url(string $path): string
    {
        return rtrim(config('services.lldap.base_url'), '/').$path;
    }
}
