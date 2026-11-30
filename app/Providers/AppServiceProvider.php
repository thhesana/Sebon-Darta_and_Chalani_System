<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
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
        View::composer('layouts.app', function ($view) {
            $pendingChalaniCount = 0;

            if (Auth::check()) {
                try {
                    $pendingChalaniCount = (int) (DB::selectOne('
                        SELECT COUNT(*) AS total
                        FROM vw_Chalani_Report
                        WHERE chalani_approved_datetime IS NULL
                    ')->total ?? 0);
                } catch (\Throwable $e) {
                    $pendingChalaniCount = 0;
                }
            }

            $view->with('pendingChalaniCount', $pendingChalaniCount);
        });
    }
}
