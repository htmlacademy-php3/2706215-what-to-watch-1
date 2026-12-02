<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dto\MovieData;
use App\Exceptions\MovieSourceException;
use JsonException;
use Override;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

final class OmdbMovieRepository implements MovieRepositoryInterface
{
    private const BASE_URL = 'https://www.omdbapi.com/';

    /**
     * Initialize the HTTP dependencies and OMDb API credentials.
     */
    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private string $apiKey,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @throws ClientExceptionInterface If the HTTP request cannot be completed.
     * @throws JsonException If the response contains invalid JSON.
     * @throws MovieSourceException If OMDb reports an unsuccessful response.
     */
    #[Override]
    public function findByImdbId(string $imdbId): MovieData
    {
        $query = http_build_query([
            'apikey' => $this->apiKey,
            'i' => $imdbId,
        ]);

        $request = $this->requestFactory->createRequest(
            'GET',
            self::BASE_URL . '?' . $query
        );

        $response = $this->httpClient->sendRequest($request);

        $movieData = json_decode(
            $response->getBody()->getContents(),
            true,
            flags: JSON_THROW_ON_ERROR
        );

        if (($movieData['Response'] ?? null) !== 'True') {
            throw new MovieSourceException($movieData['Error'] ?? 'Failed to retrieve movie data from OMDb.');
        }

        return $this->mapToMovieData($movieData);
    }

    /**
     * @param array{
     *     Title?: string|null,
     *     Poster?: string|null,
     *     Plot?: string|null,
     *     Director?: string|null,
     *     Actors?: string|null,
     *     Runtime?: string|null,
     *     Year?: string|null,
     *     Genre?: string|null
     * } $movieData
     */
    private function mapToMovieData(array $movieData): MovieData
    {
        foreach (['Title', 'Poster', 'Plot', 'Director', 'Actors', 'Runtime', 'Year', 'Genre'] as $field) {
            $value = $movieData[$field] ?? null;
            $movieData[$field] = $value === 'N/A' ? null : $value;
        }

        $runtime = $movieData['Runtime'];
        $year = $movieData['Year'];

        $starring = $movieData['Actors'] !== null
            ? array_map('trim', explode(',', $movieData['Actors']))
            : null;

        $genres = $movieData['Genre'] !== null
            ? array_map('trim', explode(',', $movieData['Genre']))
            : [];

        $durationInMinutes = ($runtime !== null && preg_match('/^([0-9]+) min$/D', $runtime, $runtimeMatches) === 1)
            ? (int) $runtimeMatches[1]
            : null;

        $releaseYear = ($year !== null && preg_match('/^[0-9]{4}$/D', $year) === 1)
            ? (int) $year
            : null;

        return new MovieData(
            name: $movieData['Title'],
            posterImage: $movieData['Poster'],
            description: $movieData['Plot'],
            director: $movieData['Director'],
            starring: $starring,
            runTime: $durationInMinutes,
            released: $releaseYear,
            genres: $genres,
        );
    }
}
