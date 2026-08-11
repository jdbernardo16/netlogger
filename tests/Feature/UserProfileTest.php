<?php

use App\Models\User;

test('user has profile fields, role and status defaults', function () {
    $user = User::factory()->create();

    expect($user->callsign)->not->toBeNull();
    expect($user->role)->toBe('user');
    expect($user->status)->toBe('pending');
});

test('admin role can be assigned', function () {
    $user = User::factory()->create(['role' => 'admin']);

    expect($user->role)->toBe('admin');
    expect($user->isAdmin())->toBeTrue();
});
