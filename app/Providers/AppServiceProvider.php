<?php

namespace App\Providers;

use App\Models\Period;
use App\Models\Restaurant;
use App\Models\ShiftRecord;
use App\Policies\PeriodPolicy;
use App\Policies\RestaurantPolicy;
use App\Policies\ShiftRecordPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        Carbon::setLocale('vi');

        Gate::policy(Period::class, PeriodPolicy::class);
        Gate::policy(Restaurant::class, RestaurantPolicy::class);
        Gate::policy(ShiftRecord::class, ShiftRecordPolicy::class);
    }
}
