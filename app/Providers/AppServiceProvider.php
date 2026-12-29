<?php

namespace App\Providers;

use App\Support\DatabaseTranslationLoader;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\TranslationServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->register(TranslationServiceProvider::class);

        $this->app->singleton('translation.loader', function (Application $app) {
            return new DatabaseTranslationLoader($app['files'], [
                $app->basePath('vendor/laravel/framework/src/Illuminate/Translation/lang'),
                $app->langPath(),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_contains((string) request()->server('SCRIPT_NAME'), '/public/')) {
            URL::forceRootUrl(config('app.url'));
        }
    }
}
