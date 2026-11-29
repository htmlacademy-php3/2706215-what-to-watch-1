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

test('guest cannot update a profile', function () {
    /** @var TestCase $this */
    $response = $this->patchJson(route('user.update'), [
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
    ]);

    $response->assertUnauthorized();
    $response->assertJsonStructure(['message']);
});

test('user can update profile including password and avatar without changing role', function () {
    /** @var TestCase $this */
    Storage::fake('public');
    $user = User::factory()->create();
    $moderatorRole = Role::query()
        ->where('name', UserRole::MODERATOR->value)
        ->firstOrFail();
    $roleId = $user->role_id;
    $name = fake()->name();
    $email = fake()->unique()->safeEmail();
    $password = 'updated-password';
    $avatar = UploadedFile::fake()->image('avatar.jpg');
    $this->actingAs($user);

    $response = $this->patchJson(route('user.update'), [
        'name' => $name,
        'email' => $email,
        'password' => $password,
        'file' => $avatar,
        'role_id' => $moderatorRole->id,
        'role' => UserRole::MODERATOR->value,
    ]);

    $avatarPath = 'avatars/'.$avatar->hashName();
    $avatarUrl = Storage::disk('public')->url($avatarPath);

    $response->assertOk();
    $response->assertJsonPath('data.name', $name);
    $response->assertJsonPath('data.email', $email);
    $response->assertJsonPath('data.avatar', $avatarUrl);
    $response->assertJsonPath('data.role', UserRole::CLIENT->value);

    Storage::disk('public')->assertExists($avatarPath);
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => $name,
        'email' => $email,
        'avatar' => $avatarUrl,
        'role_id' => $roleId,
    ]);
    $this->assertTrue(Hash::check($password, $user->refresh()->password));
});

test('user can keep own email and preserve omitted password and avatar', function () {
    /** @var TestCase $this */
    $user = User::factory()->create([
        'avatar' => 'https://example.com/storage/avatars/original.jpg',
    ]);
    $passwordHash = $user->password;
    $avatarUrl = $user->avatar;
    $name = fake()->name();
    $this->actingAs($user);

    $response = $this->patchJson(route('user.update'), [
        'name' => $name,
        'email' => $user->email,
    ]);

    $response->assertOk();
    $response->assertJsonPath('data.name', $name);
    $response->assertJsonPath('data.email', $user->email);
    $response->assertJsonPath('data.avatar', $avatarUrl);
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => $name,
        'email' => $user->email,
        'password' => $passwordHash,
        'avatar' => $avatarUrl,
    ]);
});

test('user cannot update profile with another users email', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $originalName = $user->name;
    $originalEmail = $user->email;
    $this->actingAs($user);

    $response = $this->patchJson(route('user.update'), [
        'name' => fake()->name(),
        'email' => $otherUser->email,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
    $response->assertJsonValidationErrors(['email']);
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => $originalName,
        'email' => $originalEmail,
    ]);
});
