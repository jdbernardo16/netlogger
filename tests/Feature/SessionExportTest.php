<?php

use App\Models\NetcallSession;
use App\Models\User;

test('session CSV export contains checkins', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();
    $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'location' => 'MEYCAUAYAN',
        'group_affiliation' => 'DX3ARS', 'acknowledged' => true, 'checked_in_at' => now(),
    ]);

    $response = $this->actingAs($user)->get("/sessions/{$session->id}/export");

    $response->assertOk();
    $response->assertDownload();
    $response->assertHeaderContains('Content-Type', 'text/csv');
    $content = $response->streamedContent();
    expect($content)->toContain('DY3EOR');
    expect($content)->toContain('CALLSIGN');
});

test('print view renders session', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    $session = NetcallSession::factory()->create();

    $this->actingAs($user)
        ->get("/sessions/{$session->id}/print")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Sessions/Print'));
});
