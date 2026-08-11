<?php

use App\Models\DatabaseEntry;
use App\Models\NetcallLog;
use App\Models\NetcallSession;
use App\Models\User;
use App\Services\CheckinService;

test('search returns matching stations', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR', 'name' => 'EXIE']);

    $this->actingAs($user)
        ->getJson('/api/stations/search?q=dy3')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['callsign' => 'DY3EOR']);
});

test('search treats percent as a literal character', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    DatabaseEntry::factory()->create(['callsign' => 'AB%CD']);

    $this->actingAs($user)
        ->getJson('/api/stations/search?q=AB%25CD')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['callsign' => 'AB%CD']);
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

test('quick add to database only', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $this->actingAs($user)
        ->postJson('/api/database/quick', [
            'callsign' => 'DY3DBONLY', 'name' => 'ONLY', 'location' => 'MARILAO',
        ])
        ->assertOk()
        ->assertJson(['callsign' => 'DY3DBONLY']);

    expect(DatabaseEntry::where('callsign', 'DY3DBONLY')->exists())->toBeTrue();
});

test('quick add to database rejects duplicate callsign', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    $this->actingAs($user)
        ->postJson('/api/database/quick', ['callsign' => 'dy3eor'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('callsign');
});

test('check-in rejected for ended session', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create(['ended_at' => now()]);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertUnprocessable()
        ->assertJson(['session_ended' => true]);
});

test('acknowledge syncs the correct netcall log row', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    // two same-second checkins of the same callsign (force path)
    $first = CheckinService::checkIn($session, $entry);
    $second = CheckinService::checkIn($session, $entry);

    $this->actingAs($user)
        ->patchJson("/api/checkins/{$first->id}/acknowledge", ['acknowledged' => true])
        ->assertOk();

    expect($first->fresh()->acknowledged)->toBeTrue();
    expect($second->fresh()->acknowledged)->toBeFalse();
    expect(NetcallLog::where('checkin_id', $first->id)->first()->acknowledged)->toBeTrue();
    expect(NetcallLog::where('checkin_id', $second->id)->first()->acknowledged)->toBeFalse();
});

test('non-approved user cannot use checkin api', function () {
    $user = User::factory()->create(['status' => User::STATUS_PENDING]);
    $session = NetcallSession::factory()->create();

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertForbidden();
});
