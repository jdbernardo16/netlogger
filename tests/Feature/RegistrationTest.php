<?php

use App\Models\User;

test('new users can register with full profile and are pending approval', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'callsign' => 'DY3TEST',
        'location' => 'MEYCAUAYAN, BULACAN',
        'group_affiliation' => 'DX3ARS',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('approval.pending'));

    $user = User::where('email', 'test@example.com')->first();
    expect($user->callsign)->toBe('DY3TEST');
    expect($user->location)->toBe('MEYCAUAYAN, BULACAN');
    expect($user->group_affiliation)->toBe('DX3ARS');
    expect($user->status)->toBe(User::STATUS_PENDING);
});

test('registration requires callsign and location', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test2@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['callsign', 'location']);
});
