<?php

namespace Tests\Feature;

use App\Dto\MovieData;
use App\Enum\FilmStatus;
use App\Enum\UserRole;
use App\Jobs\UpdateFilmFromSource;
use App\Models\Film;
use App\Models\Genre;
use App\Models\Role;
use App\Models\User;
use App\Repositories\MovieRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UpdateFilmFromSourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_updates_film_from_source(): void
    {
        $genre = Genre::factory()->create();
        $film = Film::factory()->create([
            'status' => FilmStatus::PENDING,
        ]);

        $movieData = new MovieData(
            name: 'The Matrix',
            posterImage: 'https://example.com/poster.jpg',
            description: 'A hacker discovers a simulated world.',
            director: 'Lana Wachowski, Lilly Wachowski',
            starring: ['Keanu Reeves', 'Laurence Fishburne'],
            runTime: 136,
            released: 1999,
            genres: [$genre->name],
        );

        $repository = $this->createMock(MovieRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findByImdbId')
            ->with($film->imdb_id)
            ->willReturn($movieData);

        $job = new UpdateFilmFromSource($film->imdb_id);
        $job->handle($repository);

        $this->assertDatabaseHas('films', [
            'id' => $film->id,
            'imdb_id' => $film->imdb_id,
            'name' => $movieData->name,
            'poster_image' => $movieData->posterImage,
            'description' => $movieData->description,
            'director' => $movieData->director,
            'run_time' => $movieData->runTime,
            'released' => $movieData->released,
            'status' => FilmStatus::MODERATE->value,
        ]);
        $this->assertSame($movieData->starring, $film->refresh()->starring);
        $this->assertDatabaseHas('film_genre', [
            'film_id' => $film->id,
            'genre_id' => $genre->id,
        ]);
    }

    public function test_creating_film_pushes_update_job_to_queue(): void
    {
        Queue::fake();

        $moderatorRole = Role::query()
            ->where('name', UserRole::MODERATOR->value)
            ->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $moderatorRole->id,
        ]);
        $this->actingAs($user);

        $response = $this->postJson(route('films.store'), [
            'imdb_id' => 'tt0133093',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('films', [
            'imdb_id' => 'tt0133093',
            'status' => FilmStatus::PENDING->value,
        ]);
        Queue::assertPushed(UpdateFilmFromSource::class, 1);
    }
}
