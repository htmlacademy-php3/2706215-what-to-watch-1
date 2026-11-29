<?php

use App\Dto\MovieData;
use App\Exceptions\MovieSourceException;
use App\Repositories\OmdbMovieRepository;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;

test('repository requests and normalizes movie details', function () {
    /** @var TestCase $this */
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->expects($this->once())
        ->method('sendRequest')
        ->with($this->callback(static fn (RequestInterface $request): bool => $request->getMethod() === 'GET'
            && (string) $request->getUri() === 'https://www.omdbapi.com/?apikey=test-api-key&i=tt0133093'))
        ->willReturn(new Response(200, [], json_encode([
            'Response' => 'True',
            'Title' => 'The Matrix',
            'Poster' => 'N/A',
            'Director' => 'Lana Wachowski, Lilly Wachowski',
            'Actors' => 'Keanu Reeves, Laurence Fishburne',
            'Runtime' => '136 min',
            'Year' => '1999',
            'Genre' => 'Action, Sci-Fi',
        ], JSON_THROW_ON_ERROR)));
    $repository = new OmdbMovieRepository($httpClient, new HttpFactory, 'test-api-key');

    $movieData = $repository->findByImdbId('tt0133093');

    $this->assertEquals(new MovieData(
        name: 'The Matrix',
        posterImage: null,
        description: null,
        director: 'Lana Wachowski, Lilly Wachowski',
        starring: ['Keanu Reeves', 'Laurence Fishburne'],
        runTime: 136,
        released: 1999,
        genres: ['Action', 'Sci-Fi'],
    ), $movieData);
});

test('repository reports an unsuccessful OMDb response', function () {
    /** @var TestCase $this */
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->expects($this->once())
        ->method('sendRequest')
        ->willReturn(new Response(200, [], json_encode([
            'Response' => 'False',
            'Error' => 'Movie not found!',
        ], JSON_THROW_ON_ERROR)));
    $repository = new OmdbMovieRepository($httpClient, new HttpFactory, 'test-api-key');

    $this->expectException(MovieSourceException::class);
    $this->expectExceptionMessage('Movie not found!');

    $repository->findByImdbId('tt0133093');
});

test('repository propagates HTTP client failures', function () {
    /** @var TestCase $this */
    $exception = new ConnectException('Connection failed.', new Request('GET', 'https://www.omdbapi.com/'));
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->expects($this->once())
        ->method('sendRequest')
        ->willThrowException($exception);
    $repository = new OmdbMovieRepository($httpClient, new HttpFactory, 'test-api-key');

    $this->expectExceptionObject($exception);

    $repository->findByImdbId('tt0133093');
});
