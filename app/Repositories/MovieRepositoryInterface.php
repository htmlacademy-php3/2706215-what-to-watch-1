<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dto\MovieData;
use App\Exceptions\MovieSourceException;

interface MovieRepositoryInterface
{
    /**
     * Finds a movie by its IMDb ID and returns normalized application data.
     *
     * @throws MovieSourceException If the external source reports an unsuccessful response.
     */
    public function findByImdbId(string $imdbId): MovieData;
}
