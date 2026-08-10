<?php

use App\Models\DatabaseEntry;
use App\Models\User;

test('database page is searchable and lists entries', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);
    DatabaseEntry::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/database?q=DY3EOR');
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Database/Index'));
});

test('admin can create a database entry', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);

    $this->actingAs($admin)->post('/database', [
        'callsign' => 'DY3NEW',
        'name' => 'NEW GUY',
        'location' => 'MARILAO, BULACAN',
        'group_affiliation' => 'DX3ARS',
    ])->assertRedirect();

    expect(DatabaseEntry::where('callsign', 'DY3NEW')->exists())->toBeTrue();
});

test('duplicate callsign is rejected', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    $this->actingAs($admin)->post('/database', ['callsign' => 'DY3EOR'])
        ->assertSessionHasErrors('callsign');
});

test('admin can update and delete an entry', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
    $entry = DatabaseEntry::factory()->create();

    $this->actingAs($admin)->patch("/database/{$entry->id}", ['callsign' => $entry->callsign, 'name' => 'UPDATED'])->assertRedirect();
    expect($entry->fresh()->name)->toBe('UPDATED');

    $this->actingAs($admin)->delete("/database/{$entry->id}")->assertRedirect();
    expect(DatabaseEntry::find($entry->id))->toBeNull();
});

test('non-admin cannot create entries', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $this->actingAs($user)->post('/database', ['callsign' => 'DY3X'])->assertForbidden();
});
