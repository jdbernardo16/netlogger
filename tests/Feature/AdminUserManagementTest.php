<?php

use App\Models\User;

test('admin can approve a pending user', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
    $user = User::factory()->create(['status' => User::STATUS_PENDING]);

    $this->actingAs($admin)->post("/admin/users/{$user->id}/approve")->assertRedirect();

    expect($user->fresh()->status)->toBe(User::STATUS_APPROVED);
});

test('admin can reject a user', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
    $user = User::factory()->create(['status' => User::STATUS_PENDING]);

    $this->actingAs($admin)->post("/admin/users/{$user->id}/reject")->assertRedirect();

    expect($user->fresh()->status)->toBe(User::STATUS_REJECTED);
});

test('admin can toggle another user role', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/role", ['role' => User::ROLE_ADMIN])->assertRedirect();

    expect($user->fresh()->role)->toBe(User::ROLE_ADMIN);
});

test('non-admin cannot manage users', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
});

test('admin sees user list', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);

    $this->actingAs($admin)->get('/admin/users')->assertOk();
});

test('admin cannot demote themselves', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);

    $this->actingAs($admin)->patch("/admin/users/{$admin->id}/role", ['role' => User::ROLE_USER])
        ->assertForbidden();

    expect($admin->fresh()->role)->toBe(User::ROLE_ADMIN);
});

test('admin cannot reject themselves', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);

    $this->actingAs($admin)->post("/admin/users/{$admin->id}/reject")
        ->assertForbidden();

    expect($admin->fresh()->status)->toBe(User::STATUS_APPROVED);
});

test('last admin cannot be demoted', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
    $other = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_APPROVED]);

    $this->actingAs($admin)->patch("/admin/users/{$other->id}/role", ['role' => User::ROLE_ADMIN])->assertRedirect();
    $this->actingAs($admin)->patch("/admin/users/{$admin->id}/role", ['role' => User::ROLE_USER])
        ->assertForbidden();

    expect($admin->fresh()->role)->toBe(User::ROLE_ADMIN);
});

test('invalid role value fails validation', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED]);
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/role", ['role' => 'superadmin'])
        ->assertSessionHasErrors('role');
});
