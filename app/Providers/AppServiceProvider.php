<?php

namespace App\Providers;

use App\Filesystem\DatabaseAdapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use League\Flysystem\Filesystem;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Driver disk "database": berkas disimpan di tabel (untuk hosting tanpa disk permanen).
        Storage::extend('database', function ($app, array $config) {
            $adapter = new DatabaseAdapter($app['db']->connection($config['connection'] ?? null), $config['table'] ?? 'tb_berkas');

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });

        if (str_contains(request()->getHost(), 'ngrok')) {
            URL::forceScheme('https');
        }
    }
}
