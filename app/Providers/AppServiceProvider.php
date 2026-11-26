<?php

namespace App\Providers;

use App\Models\Setting;
use App\Support\Context;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Shared with every view: current school / year and app name
        View::composer('layouts.*', function ($view) {
            $view->with('ctxSchool', Context::school())
                ->with('ctxYear', Context::year())
                ->with('appName', rescue(fn () => Setting::get(null, 'app_name'), null, false) ?: 'ប្រព័ន្ធគ្រប់គ្រងសាលាបឋមសិក្សា');
        });
    }
}
