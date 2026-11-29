<?php

namespace App\Http\Controllers;

use App\Http\Resources\FilmResource;
use App\Http\Responses\SuccessResponse;
use App\Models\Film;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\DB;

class PromoController extends Controller
{
    /**
     * Show the promo film.
     */
    public function index(): Responsable
    {
        $film = Film::with(['genres', 'comments'])
            ->where('is_promo', true)
            ->firstOrFail();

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

        $film->load(['genres', 'comments']);

        return new SuccessResponse(new FilmResource($film)->resolve());
    }
}
