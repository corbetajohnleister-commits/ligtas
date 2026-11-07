<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\CapacityCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CapacityCalculator::class, fn (): CapacityCalculator => new CapacityCalculator(config('ligtas.near_capacity_percent')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        Auth::guard('web')->setRememberDuration(config('ligtas.remember_minutes'));
    }
}
