<?php

use App\Models\User;

test('pending user is blocked from dashboard and sees notice', function () {
    $user = User::factory()->create(['status' => User::STATUS_PENDING]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('approval.pending'));
});

test('rejected user sees notice', function () {
    $user = User::factory()->create(['status' => User::STATUS_REJECTED]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('approval.pending'));
});

test('approved user reaches dashboard', function () {
    $user = User::factory()->create(['status' => User::STATUS_APPROVED]);

    $this->actingAs($user)->get('/dashboard')->assertOk();
});

test('pending user is blocked from profile', function () {
    $user = User::factory()->create(['status' => User::STATUS_PENDING]);

    $this->actingAs($user)->get('/profile')->assertRedirect(route('approval.pending'));
});

test('approval notice route renders', function () {
    $user = User::factory()->create(['status' => User::STATUS_PENDING]);

    $this->actingAs($user)->get(route('approval.pending'))
        ->assertInertia(fn ($page) => $page->component('ApprovalNotice'));
});
