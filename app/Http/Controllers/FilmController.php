<?php

namespace App\Http\Controllers;

use App\Enum\FilmStatus;
use App\Http\Requests\IndexFilmRequest;
use App\Http\Requests\StoreFilmRequest;
use App\Http\Requests\UpdateFilmRequest;
use App\Http\Resources\FilmListCollection;
use App\Http\Resources\FilmResource;
use App\Http\Responses\PaginatedResponse;
use App\Http\Responses\SuccessResponse;
use App\Jobs\UpdateFilmFromSource;
use App\Models\Film;
use App\Models\Genre;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class FilmController extends Controller
{
    /**
     * List films.
     */
    public function index(IndexFilmRequest $request): Responsable
    {
        $status = $request->validated('status', FilmStatus::READY->value);
        $genreId = $request->validated('genre');
        $orderBy = $request->validated('order_by', 'released');
        $orderDirection = $request->validated('order_to', 'desc');
        $films = Film::query()
            ->forList()
            ->where('status', $status);

        if ($request->has('genre')) {
            $films->whereHas('genres', fn (Builder $query): Builder => $query->whereKey($genreId));
        }

        if ($orderBy === 'rating') {
            $films->withAvg('comments as average_rating', 'rating')
                ->orderBy('average_rating', $orderDirection);
        } else {
            $films->orderBy('released', $orderDirection);
        }

        $films = $films->paginate(8)->withQueryString();

        return new PaginatedResponse(new FilmListCollection($films)->resource);
    }

    /**
     * Add a film.
     */
    public function store(StoreFilmRequest $request): Responsable
    {
        $film = Film::create([
            'imdb_id' => $request->validated('imdb_id'),
            'status' => FilmStatus::PENDING,
        ]);

        UpdateFilmFromSource::dispatch($film->imdb_id);

        return new SuccessResponse([
            'id' => $film->id,
            'imdb_id' => $film->imdb_id,
            'status' => $film->status->value,
        ], code: 201);
    }

    /**
     * Show a film.
     */
    public function show(Request $request, Film $film): Responsable
    {
        Gate::forUser($request->user('sanctum'))->authorize('view', $film);

        $film->load('genres')
            ->loadAvg('comments as average_rating', 'rating')
            ->loadAggregate('comments as scores_count', 'rating', 'count');

        return new SuccessResponse(new FilmResource($film)->resolve());
    }

    /**
     * Update a film.
     */
    public function update(UpdateFilmRequest $request, Film $film): Responsable
    {
        DB::transaction(function () use ($request, $film): void {
            $film->update($request->safe()->except('genre'));

            $genreNames = $request->validated('genre');

            if ($request->has('genre')) {
                $genreIds = [];

                foreach ($genreNames as $genreName) {
                    $genreIds[] = Genre::firstOrCreate(['name' => $genreName])->id;
                }

                $film->genres()->sync($genreIds);
            }
        });

        Cache::forget('promo');

        $film->load('genres')
            ->loadAvg('comments as average_rating', 'rating')
            ->loadAggregate('comments as scores_count', 'rating', 'count');

        return new SuccessResponse(new FilmResource($film)->resolve());
    }

    /**
     * List similar films.
     */
    public function similar(Film $film): Responsable
    {
        $genreIds = $film->genres()->allRelatedIds();

        $similarFilms = Film::query()
            ->forList()
            ->where('status', FilmStatus::READY->value)
            ->whereKeyNot($film->id)
            ->whereHas('genres', fn (Builder $query): Builder => $query->whereIn('genres.id', $genreIds))
            ->limit(4)
            ->get();

        return new SuccessResponse(new FilmListCollection($similarFilms)->resolve());
    }
}
