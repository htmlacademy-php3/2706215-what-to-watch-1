<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

uses(RefreshDatabase::class);

test('user can log in and access profile until logging out', function (): void {
    /** @var TestCase $this */
    $password = 'password123';
    $user = User::factory()->create(['password' => $password]);

    $response = $this->postJson(route('auth.login'), [
        'email' => $user->email,
        'password' => $password,
    ]);

    $response->assertOk();
    $token = $response->json('data.token');
    $this->assertIsString($token);
    $this->assertNotEmpty($token);
    $this->assertDatabaseCount('personal_access_tokens', 1);

    session()->flush();
    Auth::forgetGuards();

    $this->withToken($token)->getJson(route('user.show'))
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);

    Auth::forgetGuards();

    $this->withToken($token)->postJson(route('auth.logout'))->assertOk();
    $this->assertDatabaseCount('personal_access_tokens', 0);

    Auth::forgetGuards();

    $this->withToken($token)->getJson(route('user.show'))
        ->assertUnauthorized()
        ->assertJsonStructure(['message']);
});

test('user cannot log in with an incorrect password', function (): void {
    /** @var TestCase $this */
    $user = User::factory()->create(['password' => 'password123']);

    $response = $this->postJson(route('auth.login'), [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ]);

    $response->assertUnauthorized();
    $response->assertJsonStructure(['message']);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('guest cannot log in without required fields', function (): void {
    /** @var TestCase $this */
    $response = $this->postJson(route('auth.login'), []);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
    $response->assertJsonValidationErrors(['email', 'password']);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});
