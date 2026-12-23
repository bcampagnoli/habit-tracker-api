<?php

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->habit = Habit::factory()->for($this->user)->create();
    Sanctum::actingAs($this->user);
});

test('logs can be created, listed, shown and deleted', function (): void {
    $url = "/api/habits/{$this->habit->uuid}/logs";

    $created = $this->postJson($url, ['completed_at' => '2025-12-20 08:00:00'])
        ->assertCreated()
        ->json('data');

    $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0', $created);
    $this->getJson($created['links']['self'])->assertOk()->assertJsonPath('data', $created);
    $this->deleteJson($created['links']['self'])->assertNoContent();
    $this->assertDatabaseEmpty('habit_logs');
});

test('logging the same moment twice does not duplicate', function (): void {
    $url = "/api/habits/{$this->habit->uuid}/logs";

    $this->postJson($url, ['completed_at' => '2025-12-20 08:00:00']);
    $this->postJson($url, ['completed_at' => '2025-12-20 08:00:00'])->assertOk();

    $this->assertDatabaseCount('habit_logs', 1);
});

test('logs of other users are forbidden', function (): void {
    $log = HabitLog::factory()->create();
    $url = "/api/habits/{$log->habit->uuid}/logs";

    $this->getJson($url)->assertForbidden();
    $this->postJson($url, ['completed_at' => '2025-12-20'])->assertForbidden();
    $this->getJson("{$url}/{$log->uuid}")->assertForbidden();
    $this->deleteJson("{$url}/{$log->uuid}")->assertForbidden();
});

test('a log is not reachable through another habit', function (): void {
    $log = HabitLog::factory()->create();

    $this->deleteJson("/api/habits/{$this->habit->uuid}/logs/{$log->uuid}")->assertNotFound();
});
