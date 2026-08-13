<?php

use App\Models\NetcallSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

test('session started_at is stored in the app timezone, not UTC', function () {
    Carbon::setTestNow('2026-08-13 16:48:00');
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $this->actingAs($user)->post('/sessions', [
        'name' => 'DX3ARS NET',
        'controller_callsign' => 'DX3ARS',
    ]);

    $session = NetcallSession::first();
    expect($session->fresh()->started_at->format('Y-m-d H:i:s'))->toBe('2026-08-13 16:48:00');
    expect(DB::table('netcall_sessions')->value('started_at'))->toBe('2026-08-13 16:48:00');
});

test('session factory stores started_at in the app timezone, not UTC', function () {
    Carbon::setTestNow('2026-08-13 16:48:00');

    $session = NetcallSession::factory()->create();

    expect($session->fresh()->started_at->format('Y-m-d H:i:s'))->toBe('2026-08-13 16:48:00');
    expect(DB::table('netcall_sessions')->value('started_at'))->toBe('2026-08-13 16:48:00');
});

test('approved user can create a session', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $response = $this->actingAs($user)->post('/sessions', [
        'name' => 'DX3ARS NET',
        'frequency' => '145.620',
        'controller_callsign' => 'dy3eor',
        'controller_name' => 'EXIE',
        'notes' => 'Weekly net',
    ]);

    $response->assertRedirect(route('sessions.show', NetcallSession::first()));
    expect(NetcallSession::first()->frequency)->toBe('145.620');
    expect(NetcallSession::first()->controller_callsign)->toBe('DY3EOR');
    expect(NetcallSession::first()->controller_name)->toBe('EXIE');
    expect(NetcallSession::first()->started_at)->not->toBeNull();
    expect(NetcallSession::first()->ended_at)->toBeNull();
});

test('dashboard lists sessions with station counts', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'location' => 'MEYCAUAYAN',
        'group_affiliation' => 'DX3ARS', 'acknowledged' => false, 'checked_in_at' => now(),
    ]);

    $this->actingAs($user)->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('sessions', 1)
            ->where('sessions.0.checkins_count', 1));
});

test('controller can end a session', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create(['created_by' => $user->id]);

    $this->actingAs($user)->post("/sessions/{$session->id}/end")->assertRedirect();

    expect($session->fresh()->ended_at)->not->toBeNull();
});

test('non-approved user cannot access sessions', function () {
    $user = User::factory()->create(['status' => User::STATUS_PENDING]);

    $this->actingAs($user)->get('/')->assertRedirect(route('approval.pending'));
});
