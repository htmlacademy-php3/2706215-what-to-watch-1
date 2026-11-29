<?php

use App\Models\Film;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

test('user can view only own favorites in order', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $olderFilm = Film::factory()->create();
    $newerFilm = Film::factory()->create();
    $otherFilm = Film::factory()->create();

    $user->favorites()->attach($olderFilm->id, ['created_at' => now()->subDay()]);
    $user->favorites()->attach($newerFilm->id, ['created_at' => now()]);
    $otherUser->favorites()->attach($otherFilm->id);
    $this->actingAs($user);

    $response = $this->getJson(route('favorites.index'));

    $response->assertOk();
    $response->assertJsonCount(2, 'data');
    $response->assertJsonPath('data.0.id', $newerFilm->id);
    $response->assertJsonPath('data.1.id', $olderFilm->id);
    $response->assertJsonPath('per_page', 8);
    $response->assertJsonPath('total', 2);
});

test('user can add and remove a favorite', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $film = Film::factory()->create();
    $this->actingAs($user);

    $this->postJson(route('favorites.store', ['film' => $film->id]))->assertOk();

    $this->assertDatabaseHas('favorites', [
        'user_id' => $user->id,
        'film_id' => $film->id,
    ]);

    $this->postJson(route('favorites.store', ['film' => $film->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Фильм уже добавлен в избранное.');

    $this->assertDatabaseCount('favorites', 1);

    $this->deleteJson(route('favorites.destroy', ['film' => $film->id]))->assertOk();

    $this->assertDatabaseMissing('favorites', [
        'user_id' => $user->id,
        'film_id' => $film->id,
    ]);

    $this->deleteJson(route('favorites.destroy', ['film' => $film->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Фильм отсутствует в избранном.');
});

test('guest cannot access favorites', function () {
    /** @var TestCase $this */
    $film = Film::factory()->create();

    $this->getJson(route('favorites.index'))->assertUnauthorized();
    $this->postJson(route('favorites.store', ['film' => $film->id]))->assertUnauthorized();
    $this->deleteJson(route('favorites.destroy', ['film' => $film->id]))->assertUnauthorized();

    $this->assertDatabaseCount('favorites', 0);
});

test('user cannot change favorites for a nonexistent film', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $film = Film::factory()->create();
    $filmId = $film->id;
    $film->delete();
    $this->actingAs($user);

    $this->postJson(route('favorites.store', ['film' => $filmId]))->assertNotFound();
    $this->deleteJson(route('favorites.destroy', ['film' => $filmId]))->assertNotFound();

    $this->assertDatabaseCount('favorites', 0);
});
