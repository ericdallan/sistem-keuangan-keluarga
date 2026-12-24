<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Auto-migrate & seed ephemeral SQLite database on Vercel Demo Mode cold starts
        if (
            (isset($_ENV['VERCEL']) || getenv('VERCEL'))
            && config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === '/tmp/database.sqlite'
        ) {
            if (! file_exists('/tmp/database.sqlite')) {
                @touch('/tmp/database.sqlite');
            }

            if (! Schema::hasTable('users')) {
                Artisan::call('migrate', ['--force' => true]);
                Artisan::call('db:seed', ['--force' => true]);
            }
        }
    }
}
