<?php

use App\Enum\FilmStatus;
use App\Enum\UserRole;
use App\Models\Comment;
use App\Models\Film;
use App\Models\Genre;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::forget('promo');
});

test('guest can view the film list', function () {
    /** @var TestCase $this */
    $films = Film::factory()->count(3)
        ->sequence(['released' => 2001], ['released' => 2003], ['released' => 2002])
        ->create(['status' => FilmStatus::READY->value]);
    Film::factory()->create(['status' => FilmStatus::PENDING->value]);

    $response = $this->getJson(route('films.index'));

    $response->assertOk();
    $response->assertJsonCount(3, 'data');
    $response->assertJsonStructure([
        'data' => [
            '*' => [
                'id',
                'name',
                'preview_image',
                'preview_video_link',
            ],
        ],
        'current_page',
        'first_page_url',
        'last_page_url',
        'next_page_url',
        'prev_page_url',
        'per_page',
        'total',
    ]);
    $response->assertJsonPath('per_page', 8);
    $response->assertJsonPath('total', 3);
    $response->assertJsonPath('data.0.id', $films[1]->id);
    $response->assertJsonPath('data.1.id', $films[2]->id);
    $response->assertJsonPath('data.2.id', $films[0]->id);

    foreach ($films as $film) {
        $response->assertJsonFragment([
            'id' => $film->id,
            'name' => $film->name,
        ]);
    }
});

test('guest can view the second page of films', function () {
    /** @var TestCase $this */
    $oldestFilm = Film::factory()->create([
        'status' => FilmStatus::READY->value,
        'released' => 2000,
    ]);
    Film::factory()->count(8)->create([
        'status' => FilmStatus::READY->value,
        'released' => 2020,
    ]);

    $response = $this->getJson(route('films.index', ['page' => 2]));

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.id', $oldestFilm->id);
    $response->assertJsonPath('current_page', 2);
    $response->assertJsonPath('per_page', 8);
    $response->assertJsonPath('total', 9);
});

test('guest can follow pagination links preserving film filters and sorting', function () {
    /** @var TestCase $this */
    $genre = Genre::factory()->create();
    $newestFilm = Film::factory()->hasAttached($genre)->create([
        'status' => FilmStatus::READY->value,
        'released' => 2020,
    ]);
    Film::factory()->count(8)->hasAttached($genre)->create([
        'status' => FilmStatus::READY->value,
        'released' => 2000,
    ]);
    Film::factory()->create([
        'status' => FilmStatus::READY->value,
        'released' => 2020,
    ]);

    $filters = [
        'genre' => $genre->id,
        'status' => FilmStatus::READY->value,
        'order_by' => 'released',
        'order_to' => 'asc',
    ];
    $firstPageResponse = $this->getJson(route('films.index', $filters));

    $firstPageResponse->assertOk();
    $firstPageResponse->assertJsonCount(8, 'data');
    $nextPageUrl = $firstPageResponse->json('next_page_url');
    $this->assertIsString($nextPageUrl);

    $response = $this->getJson($nextPageUrl);

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.id', $newestFilm->id);
    $response->assertJsonPath('current_page', 2);
    $response->assertJsonPath('total', 9);
});

test('guest can filter films by genre', function () {
    /** @var TestCase $this */
    $genre = Genre::factory()->create();
    $film = Film::factory()->create(['status' => FilmStatus::READY->value]);
    $film->genres()->attach($genre->id);
    Film::factory()->create(['status' => FilmStatus::READY->value]);

    $response = $this->getJson(route('films.index', ['genre' => $genre->id]));

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.id', $film->id);
});

test('guest can sort films by release year ascending', function () {
    /** @var TestCase $this */
    $newFilm = Film::factory()->create([
        'status' => FilmStatus::READY->value,
        'released' => 2020,
    ]);
    $oldFilm = Film::factory()->create([
        'status' => FilmStatus::READY->value,
        'released' => 2000,
    ]);

    $response = $this->getJson(route('films.index', [
        'order_by' => 'released',
        'order_to' => 'asc',
    ]));

    $response->assertOk();
    $response->assertJsonPath('data.0.id', $oldFilm->id);
    $response->assertJsonPath('data.1.id', $newFilm->id);
});

test('guest can sort films by average rating', function () {
    /** @var TestCase $this */
    $film = Film::factory()->create(['status' => FilmStatus::READY->value]);
    Comment::factory()->for($film)->create(['rating' => 4]);
    Comment::factory()->for($film)->create(['rating' => 8]);
    $higherRatedFilm = Film::factory()->create(['status' => FilmStatus::READY->value]);
    Comment::factory()->for($higherRatedFilm)->create(['rating' => 9]);
    $unratedFilm = Film::factory()->create(['status' => FilmStatus::READY->value]);

    $response = $this->getJson(route('films.index', ['order_by' => 'rating']));

    $response->assertOk();
    $response->assertJsonPath('data.0.id', $higherRatedFilm->id);
    $response->assertJsonPath('data.1.id', $film->id);
    $response->assertJsonPath('data.2.id', $unratedFilm->id);
});

test('moderator can filter films by status', function () {
    /** @var TestCase $this */
    $moderatorRole = Role::query()
        ->where('name', UserRole::MODERATOR->value)
        ->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $moderatorRole->id,
    ]);
    $film = Film::factory()->create(['status' => FilmStatus::MODERATE->value]);
    Film::factory()->create(['status' => FilmStatus::READY->value]);
    $this->actingAs($user);

    $response = $this->getJson(route('films.index', ['status' => FilmStatus::MODERATE->value]));

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.id', $film->id);
});

test('guest cannot request films with an unpublished status', function (string $status) {
    /** @var TestCase $this */
    $response = $this->getJson(route('films.index', ['status' => $status]));

    $response->assertUnauthorized();
})->with(['pending', 'moderate']);

test('client cannot view films awaiting moderation', function (string $status) {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->getJson(route('films.index', ['status' => $status]));

    $response->assertForbidden();
})->with(['pending', 'moderate']);

test('film card and promo respect publication status and user role', function (?string $role, string $status, int $expectedStatus) {
    /** @var TestCase $this */
    $film = Film::factory()->create([
        'status' => $status,
        'is_promo' => true,
    ]);

    if ($role !== null) {
        $userRole = Role::query()->where('name', $role)->firstOrFail();
        $user = User::factory()->create(['role_id' => $userRole->id]);
        $this->withToken($user->createToken('test-token')->plainTextToken);
    }

    $filmResponse = $this->getJson(route('films.show', ['film' => $film->id]));
    $promoResponse = $this->getJson(route('promo.index'));

    $filmResponse->assertStatus($expectedStatus);
    $promoResponse->assertStatus($expectedStatus);
})->with([
    'guest cannot view a pending film' => [null, 'pending', 404],
    'client cannot view a film under moderation' => ['client', 'moderate', 404],
    'moderator can view a film under moderation' => ['moderator', 'moderate', 200],
]);

test('guest can view film card and promo after publication', function () {
    /** @var TestCase $this */
    $film = Film::factory()->create([
        'status' => FilmStatus::PENDING,
        'is_promo' => true,
    ]);
    $filmUrl = route('films.show', ['film' => $film->id]);
    $promoUrl = route('promo.index');

    $this->getJson($filmUrl)->assertNotFound();
    $this->getJson($promoUrl)->assertNotFound();

    $film->update(['status' => FilmStatus::READY]);
    Cache::forget('promo');

    $this->getJson($filmUrl)->assertOk();
    $this->getJson($promoUrl)->assertOk();
});

test('repeated promo requests use cached data without database queries', function (): void {
    /** @var TestCase $this */
    $genre = Genre::factory()->create();
    $film = Film::factory()->hasAttached($genre)->create([
        'status' => FilmStatus::READY,
        'is_promo' => true,
    ]);
    Comment::factory()->for($film)->create(['rating' => 8]);
    $firstResponse = $this->getJson(route('promo.index'));
    $firstResponse->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $cachedResponse = $this->getJson(route('promo.index'));
        $queries = DB::getQueryLog();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    $cachedResponse->assertOk();
    $this->assertSame($firstResponse->json('data'), $cachedResponse->json('data'));
    $this->assertCount(0, $queries);
});

test('changing promo through the API invalidates cached data', function (): void {
    /** @var TestCase $this */
    $originalPromo = Film::factory()->create([
        'status' => FilmStatus::READY,
        'is_promo' => true,
    ]);
    $newPromo = Film::factory()->create([
        'status' => FilmStatus::READY,
        'is_promo' => false,
    ]);
    $moderatorRole = Role::query()
        ->where('name', UserRole::MODERATOR->value)
        ->firstOrFail();
    $moderator = User::factory()->create(['role_id' => $moderatorRole->id]);

    $this->getJson(route('promo.index'))
        ->assertOk()
        ->assertJsonPath('data.id', $originalPromo->id);

    $this->actingAs($moderator, 'sanctum');
    $this->postJson(route('promo.store', ['film' => $newPromo->id]))->assertOk();

    $this->getJson(route('promo.index'))
        ->assertOk()
        ->assertJsonPath('data.id', $newPromo->id);
});

test('cached promo keeps favorite status specific to each user', function (): void {
    /** @var TestCase $this */
    $film = Film::factory()->create([
        'status' => FilmStatus::READY,
        'is_promo' => true,
    ]);
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $user->favorites()->attach($film->id);

    $this->actingAs($user, 'sanctum');
    $this->getJson(route('promo.index'))
        ->assertOk()
        ->assertJsonPath('data.is_favorite', true);

    $this->actingAs($otherUser, 'sanctum');
    $this->getJson(route('promo.index'))
        ->assertOk()
        ->assertJsonPath('data.is_favorite', false);
});

test('guest can view a film', function () {
    /** @var TestCase $this */
    $film = Film::factory()->create([
        'status' => FilmStatus::READY->value,
    ]);
    $genres = Genre::factory()->count(2)->create();
    $film->genres()->attach($genres->modelKeys());
    Comment::factory()->for($film)->create(['rating' => 6]);
    Comment::factory()->for($film)->create(['rating' => 8]);
    Comment::factory()->for($film)->create(['rating' => null]);

    $response = $this->getJson(route('films.show', ['film' => $film->id]));

    $response->assertOk();
    $response->assertJsonStructure([
        'data' => [
            'id',
            'name',
            'imdb_id',
            'poster_image',
            'preview_image',
            'background_image',
            'background_color',
            'video_link',
            'preview_video_link',
            'description',
            'director',
            'starring',
            'run_time',
            'released',
            'status',
            'genres' => [
                '*' => ['id', 'name'],
            ],
            'rating',
            'scores_count',
        ],
    ]);
    $response->assertJsonPath('data.id', $film->id);
    $response->assertJsonPath('data.name', $film->name);
    $response->assertJsonPath('data.rating', 7);
    $response->assertJsonPath('data.scores_count', 2);
    $response->assertJsonCount(2, 'data.genres');

    foreach ($genres as $genre) {
        $response->assertJsonFragment([
            'id' => $genre->id,
            'name' => $genre->name,
        ]);
    }
});

test('guest cannot view a nonexistent film', function () {
    /** @var TestCase $this */
    $film = Film::factory()->create([
        'status' => FilmStatus::READY->value,
    ]);
    $filmId = $film->id;
    $film->delete();

    $response = $this->getJson(route('films.show', ['film' => $filmId]));

    $response->assertNotFound();
    $response->assertJsonStructure(['message']);
});

test('authenticated user can view a favorite film', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $film = Film::factory()->create([
        'status' => FilmStatus::READY->value,
    ]);
    $user->favorites()->attach($film->id);
    $this->actingAs($user);

    $response = $this->getJson(route('films.show', ['film' => $film->id]));

    $response->assertOk();
    $response->assertJsonPath('data.id', $film->id);
    $response->assertJsonPath('data.is_favorite', true);
});

test('authenticated user can view a film outside favorites', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $film = Film::factory()->create([
        'status' => FilmStatus::READY->value,
    ]);
    $this->actingAs($user);

    $response = $this->getJson(route('films.show', ['film' => $film->id]));

    $response->assertOk();
    $response->assertJsonPath('data.id', $film->id);
    $response->assertJsonPath('data.is_favorite', false);
});

test('guest can view similar films', function () {
    /** @var TestCase $this */
    $genre = Genre::factory()->create();
    $film = Film::factory()->create([
        'status' => FilmStatus::READY->value,
    ]);
    $film->genres()->attach($genre->id);

    $similarFilms = Film::factory()->count(5)->create([
        'status' => FilmStatus::READY->value,
    ]);

    foreach ($similarFilms as $similarFilm) {
        $similarFilm->genres()->attach($genre->id);
    }

    Film::factory()->create([
        'status' => FilmStatus::READY->value,
    ]);

    $response = $this->getJson(route('films.similar', ['film' => $film->id]));

    $response->assertOk();
    $response->assertJsonCount(4, 'data');
    $response->assertJsonStructure([
        'data' => [
            '*' => [
                'id',
                'name',
                'preview_image',
                'preview_video_link',
            ],
        ],
    ]);

    foreach ($response->json('data') as $similarFilm) {
        $this->assertContains($similarFilm['id'], $similarFilms->modelKeys());
    }
});

test('guest cannot create a film', function () {
    /** @var TestCase $this */
    $response = $this->postJson(route('films.store'), [
        'imdb_id' => 'tt0111161',
    ]);

    $response->assertUnauthorized();
});

test('client cannot create a film', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->postJson(route('films.store'), [
        'imdb_id' => 'tt0111161',
    ]);

    $response->assertForbidden();
});

test('moderator can create a film', function () {
    /** @var TestCase $this */
    Queue::fake();

    $moderatorRole = Role::query()
        ->where('name', UserRole::MODERATOR->value)
        ->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $moderatorRole->id,
    ]);
    $this->actingAs($user);

    $response = $this->postJson(route('films.store'), [
        'imdb_id' => 'tt0111161',
    ]);

    $response->assertCreated();
    $response->assertJsonStructure([
        'data' => ['id', 'imdb_id', 'status'],
    ]);
    $response->assertJsonPath('data.imdb_id', 'tt0111161');
    $response->assertJsonPath('data.status', FilmStatus::PENDING->value);

    $this->assertDatabaseHas('films', [
        'imdb_id' => 'tt0111161',
        'status' => FilmStatus::PENDING->value,
    ]);
});

test('guest cannot update a film', function () {
    /** @var TestCase $this */
    $film = Film::factory()->create();

    $response = $this->patchJson(route('films.update', ['film' => $film->id]), [
        'name' => 'Updated film name',
    ]);

    $response->assertUnauthorized();
});

test('client cannot update a film', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $film = Film::factory()->create();
    $this->actingAs($user);

    $response = $this->patchJson(route('films.update', ['film' => $film->id]), [
        'name' => 'Updated film name',
    ]);

    $response->assertForbidden();
});

test('moderator can update a film', function () {
    /** @var TestCase $this */
    $moderatorRole = Role::query()
        ->where('name', UserRole::MODERATOR->value)
        ->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $moderatorRole->id,
    ]);
    $film = Film::factory()->create([
        'name' => 'Original film name',
        'status' => FilmStatus::MODERATE->value,
    ]);
    $oldGenre = Genre::factory()->create(['name' => 'Comedy']);
    $newGenre = Genre::factory()->create(['name' => 'Drama']);
    $film->genres()->attach($oldGenre->id);
    $released = now()->year + 1;
    $this->actingAs($user);

    $response = $this->patchJson(route('films.update', ['film' => $film->id]), [
        'name' => 'Updated film name',
        'imdb_id' => $film->imdb_id,
        'status' => FilmStatus::READY->value,
        'background_color' => '#A1b2C3ff',
        'released' => $released,
        'genre' => [$newGenre->name, 'Thriller'],
    ]);

    $response->assertOk();
    $response->assertJsonPath('data.id', $film->id);
    $response->assertJsonPath('data.name', 'Updated film name');
    $response->assertJsonPath('data.status', FilmStatus::READY->value);
    $response->assertJsonPath('data.background_color', '#A1b2C3ff');
    $response->assertJsonPath('data.released', $released);
    $response->assertJsonCount(2, 'data.genres');
    $response->assertJsonFragment(['id' => $newGenre->id, 'name' => $newGenre->name]);
    $response->assertJsonFragment(['name' => 'Thriller']);

    $this->assertDatabaseHas('films', [
        'id' => $film->id,
        'name' => 'Updated film name',
        'imdb_id' => $film->imdb_id,
        'status' => FilmStatus::READY->value,
        'background_color' => '#A1b2C3ff',
        'released' => $released,
    ]);

    $this->assertDatabaseHas('film_genre', [
        'film_id' => $film->id,
        'genre_id' => $newGenre->id,
    ]);
    $this->assertDatabaseHas('film_genre', [
        'film_id' => $film->id,
        'genre_id' => Genre::query()->where('name', 'Thriller')->firstOrFail()->id,
    ]);
    $this->assertDatabaseMissing('film_genre', [
        'film_id' => $film->id,
        'genre_id' => $oldGenre->id,
    ]);
});

test('guest cannot view similar films for a nonexistent film', function () {
    /** @var TestCase $this */
    $film = Film::factory()->create();
    $filmId = $film->id;
    $film->delete();

    $response = $this->getJson(route('films.similar', ['film' => $filmId]));

    $response->assertNotFound();
    $response->assertJsonStructure(['message']);
});

test('moderator cannot update a nonexistent film', function () {
    /** @var TestCase $this */
    $moderatorRole = Role::query()
        ->where('name', UserRole::MODERATOR->value)
        ->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $moderatorRole->id,
    ]);
    $film = Film::factory()->create();
    $filmId = $film->id;
    $film->delete();
    $this->actingAs($user);

    $response = $this->patchJson(route('films.update', ['film' => $filmId]), [
        'name' => 'Updated film name',
        'imdb_id' => $film->imdb_id,
        'status' => FilmStatus::READY->value,
    ]);

    $response->assertNotFound();
    $response->assertJsonStructure(['message']);
});
