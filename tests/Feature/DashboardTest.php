<?php

use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard', absolute: false));
    $response->assertRedirect(route('login', absolute: false));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', absolute: false))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard', false));
});

test('authenticated users receive their conversations in shared props', function () {
    $user = User::factory()->create();
    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'Shared conversation',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', absolute: false))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->where('chat.conversations.0.id', $conversation->id)
                ->where('chat.conversations.0.title', 'Shared conversation')
        );
});
