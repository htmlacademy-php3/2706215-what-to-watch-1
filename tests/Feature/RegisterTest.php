<?php

use App\Enum\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(RefreshDatabase::class);

test('guest can register without avatar and access profile with issued token', function () {
    /** @var TestCase $this */
    $clientRole = Role::query()
        ->where('name', UserRole::CLIENT->value)
        ->firstOrFail();
    $moderatorRole = Role::query()
        ->where('name', UserRole::MODERATOR->value)
        ->firstOrFail();
    $name = fake()->name();
    $email = fake()->unique()->safeEmail();
    $password = 'password123';

    $response = $this->postJson(route('auth.register'), [
        'name' => $name,
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $password,
        'role_id' => $moderatorRole->id,
        'role' => UserRole::MODERATOR->value,
    ]);

    $response->assertOk();
    $response->assertJsonStructure([
        'data' => ['token'],
    ]);

    $user = User::query()->where('email', $email)->firstOrFail();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => $name,
        'email' => $email,
        'role_id' => $clientRole->id,
        'avatar' => null,
    ]);
    $this->assertNotSame($password, $user->password);
    $this->assertTrue(Hash::check($password, $user->password));

    $token = $response->json('data.token');

    $this->assertIsString($token);
    $this->assertNotEmpty($token);

    $profileResponse = $this->withToken($token)->getJson(route('user.show'));

    $profileResponse->assertOk();
    $profileResponse->assertJsonPath('data.name', $name);
    $profileResponse->assertJsonPath('data.email', $email);
    $profileResponse->assertJsonPath('data.role', UserRole::CLIENT->value);
    $profileResponse->assertJsonPath('data.avatar', null);
});

test('guest can register with avatar and view its public URL in profile', function () {
    /** @var TestCase $this */
    Storage::fake('public');
    $avatar = UploadedFile::fake()->image('avatar.jpg')->size(10240);
    $email = fake()->unique()->safeEmail();
    $password = 'password123';

    $response = $this->postJson(route('auth.register'), [
        'name' => fake()->name(),
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $password,
        'file' => $avatar,
    ]);

    $response->assertOk();
    $response->assertJsonStructure([
        'data' => ['token'],
    ]);

    $avatarPath = 'avatars/'.$avatar->hashName();
    $avatarUrl = Storage::disk('public')->url($avatarPath);
    $user = User::query()->where('email', $email)->firstOrFail();

    Storage::disk('public')->assertExists($avatarPath);
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'email' => $email,
        'avatar' => $avatarUrl,
    ]);

    $profileResponse = $this->withToken($response->json('data.token'))
        ->getJson(route('user.show'));

    $profileResponse->assertOk();
    $profileResponse->assertJsonPath('data.email', $email);
    $profileResponse->assertJsonPath('data.avatar', $avatarUrl);
});

test('guest cannot register without required fields', function () {
    /** @var TestCase $this */
    $response = $this->postJson(route('auth.register'), []);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
    $response->assertJsonValidationErrors(['name', 'email', 'password']);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('guest cannot register when password confirmation does not match', function () {
    /** @var TestCase $this */
    $response = $this->postJson(route('auth.register'), [
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password123',
        'password_confirmation' => 'different-password',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
    $response->assertJsonValidationErrors(['password']);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('guest cannot register with an existing email', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();

    $response = $this->postJson(route('auth.register'), [
        'name' => fake()->name(),
        'email' => $user->email,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['email']);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});
