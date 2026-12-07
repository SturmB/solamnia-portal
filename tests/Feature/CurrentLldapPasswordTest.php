<?php

use App\Rules\CurrentLldapPassword;
use App\Services\LdapConnection;
use Illuminate\Support\Facades\Validator;

beforeEach(function (): void {
    config(['services.lldap.base_dn' => 'dc=solamnia,dc=tv']);
});

it('refuses a wrong current password', function (): void {
    $this->mock(LdapConnection::class, function ($mock): void {
        $mock->shouldReceive('bind')->andReturnFalse();
        $mock->shouldReceive('errno')->andReturn(49);
    });

    $validator = Validator::make(
        ['current_password' => 'correct horse battery'],
        ['current_password' => [new CurrentLldapPassword('brightblade')]],
    );

    expect($validator->errors()->first('current_password'))->toBe('The password is incorrect.');
});

it('accepts the current password', function (): void {
    $this->mock(LdapConnection::class, function ($mock): void {
        $mock->shouldReceive('bind')->andReturnTrue();
        $mock->shouldNotReceive('errno');
    });

    $validator = Validator::make(
        ['current_password' => 'correct horse battery'],
        ['current_password' => [new CurrentLldapPassword('brightblade')]],
    );

    expect($validator->passes())->toBeTrue();
});
