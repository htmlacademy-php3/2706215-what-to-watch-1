<?php

namespace App\Policies;

use App\Enum\FilmStatus;
use App\Models\Film;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * @api
 */
class FilmPolicy
{
    /**
     * Determine whether the user can view the film.
     */
    public function view(?User $user, Film $film): Response
    {
        return $film->status === FilmStatus::READY || $user?->isModerator()
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
