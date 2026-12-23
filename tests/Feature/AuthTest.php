<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// A regra uncompromised() consulta a API do Have I Been Pwned.
beforeEach(fn () => Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]));

test('a user can register and use the returned token', function (): void {
    $token = $this->postJson('/api/register', [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'S3nha!Forte',
        'password_confirmation' => 'S3nha!Forte',
    ])->assertOk()->json('token');

    $this->withToken($token)->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', 'ana@example.com')
        ->assertJsonMissingPath('password');
});

test('weak passwords are rejected', function (): void {
    $this->postJson('/api/register', [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => '12345678',
        'password_confirmation' => '12345678',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');
});

test('a user can log in', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonStructure(['token']);
});

test('login fails with wrong credentials', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertUnprocessable();
});

test('unauthenticated requests get 401 even without an Accept header', function (): void {
    $this->get('/api/habits')->assertUnauthorized();
    $this->getJson('/api/habits')->assertUnauthorized();
});

test('login and register are rate limited separately', function (): void {
    foreach (['/api/login', '/api/register'] as $url) {
        foreach (range(1, 5) as $attempt) {
            $this->postJson($url)->assertUnprocessable();
        }

        $this->postJson($url)->assertTooManyRequests();
    }
});
