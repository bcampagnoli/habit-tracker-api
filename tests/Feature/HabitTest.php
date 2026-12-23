<?php

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

test('index lists only the habits of the authenticated user', function (): void {
    $mine = Habit::factory()->for($this->user)->create();
    Habit::factory()->create();

    $this->getJson('/api/habits')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $mine->uuid);
});

test('relations can be included', function (string $with, array $present): void {
    $habit = Habit::factory()->for($this->user)->create();
    HabitLog::factory()->for($habit)->create();

    $index = $this->getJson("/api/habits?with={$with}")->assertOk()->json('data.0');
    $show = $this->getJson("/api/habits/{$habit->uuid}?with={$with}")->assertOk()->json('data');

    expect($index)->toHaveKeys($present)
        ->and($show)->toHaveKeys($present);
})->with([
    ['logs', ['logs']],
    ['user', ['user']],
    ['logs,user', ['logs', 'user']],
]);

test('unknown relations are rejected', function (string $with): void {
    $habit = Habit::factory()->for($this->user)->create();

    $this->getJson("/api/habits?with={$with}")->assertUnprocessable();
    $this->getJson("/api/habits/{$habit->uuid}?with={$with}")->assertUnprocessable();
})->with(['foo', 'logs,foo', 'user,user.tokens']);

test('a habit can be created', function (): void {
    $this->postJson('/api/habits', ['title' => 'Beber água'])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Beber água');

    $this->assertDatabaseHas('habits', ['title' => 'Beber água', 'user_id' => $this->user->id]);
});

test('a habit needs a valid title', function (): void {
    $this->postJson('/api/habits', ['title' => 'ab'])->assertJsonValidationErrors('title');
});

test('a habit can be updated', function (): void {
    $habit = Habit::factory()->for($this->user)->create();

    $this->putJson("/api/habits/{$habit->uuid}", ['title' => 'Novo título'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Novo título');
});

test('deleting a habit also deletes its logs', function (): void {
    $habit = Habit::factory()->for($this->user)->create();
    HabitLog::factory()->count(2)->for($habit)->create();

    $this->deleteJson("/api/habits/{$habit->uuid}")->assertNoContent();

    $this->assertDatabaseEmpty('habits');
    $this->assertDatabaseEmpty('habit_logs');
});

test('habits of other users are forbidden', function (): void {
    $habit = Habit::factory()->create();

    $this->getJson("/api/habits/{$habit->uuid}")->assertForbidden();
    $this->putJson("/api/habits/{$habit->uuid}", ['title' => 'Hacked'])->assertForbidden();
    $this->deleteJson("/api/habits/{$habit->uuid}")->assertForbidden();
});

test('the uuid of a habit is immutable', function (): void {
    $habit = Habit::factory()->for($this->user)->create();
    $uuid = $habit->uuid;

    $habit->update(['uuid' => 'other']);

    expect(Habit::sole())->id->toBe($habit->id)->uuid->toBe($uuid);
});
