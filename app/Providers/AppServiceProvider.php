<?php

namespace App\Providers;

use App\Models\User;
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
            $this->bootstrapVercelSqlite();
        }
    }

    /**
     * Thread/process-safe SQLite initialization using an exclusive file lock
     * so concurrent cold-start requests do not collide during migration/seeding.
     */
    private function bootstrapVercelSqlite(): void
    {
        $marker = '/tmp/skk_db_ready.flag';

        if (file_exists($marker) && file_exists('/tmp/database.sqlite') && filesize('/tmp/database.sqlite') > 0) {
            return;
        }

        $lockHandle = @fopen('/tmp/skk_db.lock', 'c+');
        if ($lockHandle) {
            flock($lockHandle, LOCK_EX);
        }

        try {
            if (file_exists($marker) && file_exists('/tmp/database.sqlite') && filesize('/tmp/database.sqlite') > 0) {
                return;
            }

            if (! file_exists('/tmp/database.sqlite')) {
                @touch('/tmp/database.sqlite');
            }

            if (! Schema::hasTable('users')) {
                Artisan::call('migrate', ['--force' => true]);
            }

            if (User::count() === 0) {
                Artisan::call('db:seed', ['--force' => true]);
            }

            @file_put_contents($marker, (string) time());
        } finally {
            if ($lockHandle) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
        }
    }
}
