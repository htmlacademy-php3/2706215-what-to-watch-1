<?php

namespace App\Providers;

use App\Models\User;
use App\Repositories\MovieRepositoryInterface;
use App\Repositories\OmdbMovieRepository;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Override;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[Override]
    public function register(): void
    {
        $this->app->bind(MovieRepositoryInterface::class, function (): OmdbMovieRepository {
            $httpClient = new Client();
            $requestFactory = new HttpFactory();
            $omdbApiKey = config('services.omdb.key');

            return new OmdbMovieRepository(
                $httpClient,
                $requestFactory,
                $omdbApiKey,
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('moderate', fn (User $user): bool => $user->isModerator());
    }
}
