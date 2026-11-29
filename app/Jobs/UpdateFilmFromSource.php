<?php

namespace App\Jobs;

use App\Enum\FilmStatus;
use App\Models\Film;
use App\Models\Genre;
use App\Repositories\MovieRepositoryInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UpdateFilmFromSource implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(private string $imdbId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(MovieRepositoryInterface $repository): void
    {
        $movieData = $repository->findByImdbId($this->imdbId);

        $film = Film::query()
            ->where('imdb_id', $this->imdbId)
            ->firstOrFail();

        $filmAttributes = $movieData->toFilmAttributes();
        $filmAttributes['status'] = FilmStatus::MODERATE;
        $genreNames = $movieData->genres;

        DB::transaction(function () use ($film, $filmAttributes, $genreNames): void {
            $film->update($filmAttributes);

            $genreIds = [];

            foreach ($genreNames as $genreName) {
                $genreIds[] = Genre::firstOrCreate(['name' => $genreName])->id;
            }

            $film->genres()->sync($genreIds);
        });

        Cache::forget('promo');
    }
}
