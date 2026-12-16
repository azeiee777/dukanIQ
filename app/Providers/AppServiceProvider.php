<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use App\Interfaces\TransactionRepositoryInterface;
use App\Repositories\TransactionRepository;
use App\Interfaces\ProductRepositoryInterface;
use App\Repositories\ProductRepository;
use App\Interfaces\PartyRepositoryInterface;
use App\Repositories\PartyRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */

    public function register(): void
    {
        $this->app->bind(TransactionRepositoryInterface::class, TransactionRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(PartyRepositoryInterface::class, PartyRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Known-leaked passwords are refused in production (only a partial hash leaves the server).
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->uncompromised()
            : Password::min(8));

        // Per-IP limits are a generous backstop: many customers can share one
        // address. The strict limits sit on each login code and email (OtpService).
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(30)->by('auth|' . $request->ip()));
        RateLimiter::for('sensitive', fn (Request $request) => Limit::perMinute(6)->by('sensitive|' . ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('exports', fn (Request $request) => Limit::perMinute(20)->by('exports|' . $request->user()?->id));
    }
}
