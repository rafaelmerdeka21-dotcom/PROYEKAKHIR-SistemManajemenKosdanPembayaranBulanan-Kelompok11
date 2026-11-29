<?php

namespace App\Providers;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use App\Policies\InvoicePolicy;
use App\Policies\PropertyPolicy;
use App\Policies\RoomPolicy;
use App\Policies\TenancyPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        // Modul 2 & 6: Pertahanan Berlapis (Strict Model Checks)
        // Mencegah N+1 Lazy Loading Query & Mass Assignment Silent Discard saat development
        Model::preventLazyLoading(!app()->isProduction());
        Model::preventSilentlyDiscardingAttributes(!app()->isProduction());

        // Modul 5 & 6: Registrasi Policy & Gate (Mencegah IDOR & BFLA)
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::policy(Room::class, RoomPolicy::class);
        Gate::policy(Tenancy::class, TenancyPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);

        // Gate Global
        Gate::define('kelola-kos', function (User $user): bool {
            return $user->isOwner();
        });
    }
}
