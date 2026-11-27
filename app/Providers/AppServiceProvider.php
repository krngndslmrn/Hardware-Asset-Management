<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('manage-assets', fn (User $user): bool => $user->role->canManageAssets());
        Gate::define('manage-inventory', fn (User $user): bool => $user->role->canManageInventory());
        Gate::define('manage-procurement', fn (User $user): bool => $user->role->canManageProcurement());
        Gate::define('approve-purchase-requests', fn (User $user): bool => $user->role->canApprovePurchaseRequests());
        Gate::define('export-reports', fn (User $user): bool => $user->role->canExportReports());
        Gate::define('delete-assets', fn (User $user): bool => $user->role->canDeleteAssets());
        Gate::define('manage-staff', fn (User $user): bool => $user->role->canManageStaff());
    }
}
