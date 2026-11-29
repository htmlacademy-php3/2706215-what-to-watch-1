<?php

namespace App\Http\Controllers;

use App\Http\Resources\FilmResource;
use App\Http\Responses\SuccessResponse;
use App\Models\Film;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PromoController extends Controller
{
    /**
     * Show the promo film.
     */
    public function index(Request $request): Responsable
    {
        $film = Film::query()
            ->with('genres')
            ->withAvg('comments as average_rating', 'rating')
            ->withAggregate('comments as scores_count', 'rating', 'count')
            ->where('is_promo', true)
            ->firstOrFail();

        Gate::forUser($request->user('sanctum'))->authorize('view', $film);

        return new SuccessResponse(new FilmResource($film)->resolve());
    }

    /**
     * Set the promo film.
     */
    public function store(Film $film): Responsable
    {
        DB::transaction(function () use ($film): void {
            Film::query()->whereKeyNot($film->id)->where('is_promo', true)
                ->update(['is_promo' => false]);

            $film->update(['is_promo' => true]);
        });

        $film->load('genres')
            ->loadAvg('comments as average_rating', 'rating')
            ->loadAggregate('comments as scores_count', 'rating', 'count');

        return new SuccessResponse(new FilmResource($film)->resolve());
    }
}
