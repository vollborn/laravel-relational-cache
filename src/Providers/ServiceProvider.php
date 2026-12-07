<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Providers;

use Illuminate\Support\ServiceProvider as LaravelServiceProvider;

class ServiceProvider extends LaravelServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/relational-cache.php', 'relational-cache'
        );
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/relational-cache.php' => config_path('relational-cache.php'),
        ]);
    }
}
