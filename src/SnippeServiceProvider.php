<?php

namespace Snippe\LaravelSnippePg;

use Illuminate\Support\ServiceProvider;

class SnippeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        // Merge configuration
        $this->mergeConfigFrom(__DIR__ . '/../config/snippe.php', 'snippe');

        // Register the main class to use with the facade
        $this->app->singleton('snippe', function ($app) {
            return new Snippe();
        });
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        // Publish configuration
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/snippe.php' => config_path('snippe.php'),
            ], 'config');
        }
    }
}
