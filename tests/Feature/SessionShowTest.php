<?php

use App\Models\NetcallSession;
use App\Models\User;
use Carbon\Carbon;

test('session page shows the started time formatted in the app timezone', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create([
        'started_at' => Carbon::create(2026, 8, 13, 16, 48, 0),
    ]);

    $this->actingAs($user)
        ->get(route('sessions.show', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Sessions/Show')
            ->where('session.started_at', 'Aug 13, 2026 · 04:48 PM'));
});

test('session page renders with checkins', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'location' => 'MEYCAUAYAN',
        'group_affiliation' => 'DX3ARS', 'checked_in_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('sessions.show', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Sessions/Show')
            ->has('session')
            ->has('checkins', 1)
            ->where('is_live', true));
});

test('ended session page reports is_live false', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create(['ended_at' => now()]);

    $this->actingAs($user)
        ->get(route('sessions.show', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('is_live', false));
});
