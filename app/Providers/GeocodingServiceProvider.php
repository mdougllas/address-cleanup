<?php

namespace App\Providers;

use App\Contracts\GeocoderContract;
use App\Services\GeocodioService\GeocodioService;
use App\Services\GeocodioService\ResultNormalizer;
use Illuminate\Support\ServiceProvider;

class GeocodingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ResultNormalizer::class);

        $this->app->bind(GeocoderContract::class, function ($app) {
            return new GeocodioService(
                $app->make(\Geocodio\Geocodio::class),
                $app->make(ResultNormalizer::class),
            );
        });
    }
}
