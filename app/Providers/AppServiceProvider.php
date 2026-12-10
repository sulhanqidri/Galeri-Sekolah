<?php

namespace App\Providers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Models\User;
use App\Policies\AlbumPolicy;
use App\Policies\EventPolicy;
use App\Policies\MediaPolicy;
use App\Support\Access\RoleNames;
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
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(Album::class, AlbumPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);

        Gate::before(static function (
            ?User $user,
            string $ability,
            array $arguments
        ): ?bool {
            if ($user === null) {
                return null;
            }

            if ($user->account_status !== 'active') {
                return false;
            }

            if (! $user->hasRole(RoleNames::SUPER_ADMIN)) {
                return null;
            }

            // Media uploads must always pass through MediaPolicy.
            if (
                $ability === 'upload'
                && ($arguments[0] ?? null) === Media::class
            ) {
                return null;
            }

            return true;
        });
    }
}
