<?php

namespace App\Http\Controllers;

use App\Http\Resources\FilmListCollection;
use App\Http\Responses\PaginatedResponse;
use App\Http\Responses\SuccessResponse;
use App\Models\Film;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * List favorite films.
     */
    public function index(Request $request): Responsable
    {
        $films = $this->authenticatedUser($request)->favorites()
            ->forList()
            ->paginate(8);

        return new PaginatedResponse(new FilmListCollection($films)->resource);
    }

    /**
     * Add a film to favorites.
     */
    public function store(Request $request, Film $film): Responsable
    {
        $favorites = $this->authenticatedUser($request)->favorites();

        if ($favorites->whereKey($film->id)->exists()) {
            abort(422, 'Фильм уже добавлен в избранное.');
        }

        $favorites->attach($film->id);

        return new SuccessResponse([]);
    }

    /**
     * Remove a film from favorites.
     */
    public function destroy(Request $request, Film $film): Responsable
    {
        $deletedCount = $this->authenticatedUser($request)->favorites()->detach($film->id);

        if ($deletedCount === 0) {
            abort(422, 'Фильм отсутствует в избранном.');
        }

        return new SuccessResponse([]);
    }
}
