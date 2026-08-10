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

test('callsign is normalized to uppercase', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'callsign' => 'dy3lower',
        'location' => 'MEYCAUAYAN, BULACAN',
        'group_affiliation' => 'DX3ARS',
        'email' => 'lower@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('approval.pending'));

    expect(User::where('email', 'lower@example.com')->first()->callsign)->toBe('DY3LOWER');
});

test('register page renders', function () {
    $this->get('/register')->assertOk();
});

test('duplicate callsign is rejected case-insensitively', function () {
    User::factory()->create(['callsign' => 'DY3EOR']);

    $this->post('/register', [
        'name' => 'Other',
        'callsign' => 'dy3eor',
        'location' => 'MARILAO',
        'email' => 'other@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('callsign');
});
