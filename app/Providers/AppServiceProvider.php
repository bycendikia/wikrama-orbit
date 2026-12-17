<?php

namespace App\Providers;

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
        if ($this->app->environment('production') && request()->header('X-Forwarded-Proto') === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Support\Facades\View::composer(['welcome', 'layouts.app'], function ($view) {
            if (array_key_exists('ongoingEvents', $view->getData())) {
                return;
            }

            $ongoingEvents = collect();
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('live_events')) {
                    $ongoingEvents = \App\Models\LiveEvent::with('seksiBidang')
                        ->where('status', 'berlangsung')
                        ->orderBy('mulai_at', 'asc')
                        ->orderBy('created_at', 'desc')
                        ->get();
                }
            } catch (\Throwable $e) {
                $ongoingEvents = collect();
            }

            $view->with('ongoingEvents', $ongoingEvents);
        });
    }
}
