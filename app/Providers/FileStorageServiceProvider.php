<?php

namespace Modules\FileStorage\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\FileStorage\Services\FileStorageService;

class FileStorageServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'FileStorage';
    protected string $moduleNameLower = 'filestorage';

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/config.php',
            $this->moduleNameLower
        );

        $this->app->singleton(FileStorageService::class);
    }

    public function boot(): void
    {
        $this->registerConfig();
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../../routes/api.php');
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/config.php' => config_path($this->moduleNameLower . '.php'),
        ], 'filestorage-config');
    }

    public function provides(): array
    {
        return [FileStorageService::class];
    }
}
