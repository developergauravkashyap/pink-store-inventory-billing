<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            static $settings = null;
            if ($settings === null) {
                try {
                    if (Schema::hasTable('settings')) {
                        $settings = Setting::pluck('value', 'key')->toArray();
                    } else {
                        $settings = [];
                    }
                } catch (\Throwable $e) {
                    $settings = [];
                }
            }
            $view->with('storeSettings', $settings);
        });
    }
}
