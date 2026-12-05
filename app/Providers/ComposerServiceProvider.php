<?php

namespace App\Providers;

use App\Repositories\SettingRepository;
use App\Repositories\CategoryRepository;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class ComposerServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot()
    {
        View::composer(['frontend.*', 'manage.*', 'errors.*'], function ($view) {
            $view->with($this->app->make('view.site-data'));
        });
    }

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->scoped('view.site-data', function () {
            return [
                'settings' => app(SettingRepository::class)->getSettings(),
                'categories' => app(CategoryRepository::class)->getListCategoryMenu(),
            ];
        });
    }
}
