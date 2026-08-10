<?php

use App\Models\DatabaseEntry;
use App\Models\NetcallLog;
use App\Models\NetcallSession;
use App\Models\User;

test('search returns matching stations', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR', 'name' => 'EXIE']);

    $this->actingAs($user)
        ->getJson('/api/stations/search?q=dy3')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['callsign' => 'DY3EOR']);
});

test('check-in endpoint logs a known callsign', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR', 'name' => 'EXIE']);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertOk()
        ->assertJson(['callsign' => 'DY3EOR', 'duplicate' => false]);

    expect($session->checkins()->count())->toBe(1);
});

test('check-in endpoint warns on duplicate but logs with force', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    $this->actingAs($user)->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR']);
    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertOk()
        ->assertJson(['duplicate' => true, 'callsign' => 'DY3EOR']);

    expect($session->checkins()->count())->toBe(1);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR', 'force' => true])
        ->assertOk()
        ->assertJson(['duplicate' => false]);

    expect($session->checkins()->count())->toBe(2);
});

test('check-in endpoint rejects unknown callsign unless force with raw data', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3UNK'])
        ->assertUnprocessable()
        ->assertJson(['not_found' => true]);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", [
            'callsign' => 'DY3UNK', 'name' => 'UNKNOWN', 'location' => 'SOMEWHERE', 'force' => true,
        ])
        ->assertOk()
        ->assertJson(['callsign' => 'DY3UNK']);

    expect($session->checkins()->count())->toBe(1);
});

test('acknowledge endpoint toggles checkin', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);
    $checkin = $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'checked_in_at' => now(),
    ]);

    $this->actingAs($user)
        ->patchJson("/api/checkins/{$checkin->id}/acknowledge", ['acknowledged' => true])
        ->assertOk()
        ->assertJson(['acknowledged' => true]);

    expect($checkin->fresh()->acknowledged)->toBeTrue();
});

test('quick-checkin creates database entry and logs in one call', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/quick-checkins", [
            'callsign' => 'DY3NEW', 'name' => 'NEW', 'location' => 'MARILAO',
            'group_affiliation' => 'DX3ARS',
        ])
        ->assertOk()
        ->assertJson(['callsign' => 'DY3NEW']);

    expect(DatabaseEntry::where('callsign', 'DY3NEW')->exists())->toBeTrue();
    expect($session->checkins()->count())->toBe(1);
    expect(NetcallLog::count())->toBe(1);
});

test('quick-checkin rejects duplicate callsign already in database', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/quick-checkins", ['callsign' => 'DY3EOR'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('callsign');

    expect($session->checkins()->count())->toBe(0);
});

test('check-in rejected for ended session', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create(['ended_at' => now()]);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertUnprocessable()
        ->assertJson(['session_ended' => true]);
});
