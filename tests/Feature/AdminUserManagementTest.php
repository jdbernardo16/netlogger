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
