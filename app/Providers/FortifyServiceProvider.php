<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        Fortify::loginView(fn () => view('auth.login'));

        Fortify::authenticateUsing(function (Request $request): ?User {
            $username = Str::lower(
                trim((string) $request->input('username', ''))
            );

            $request->merge(['username' => $username]);

            $user = User::query()
                ->where('username', $username)
                ->where('account_status', 'active')
                ->first();

            if ($user === null) {
                return null;
            }

            return Hash::check(
                (string) $request->input('password', ''),
                $user->getAuthPassword()
            ) ? $user : null;
        });

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        RateLimiter::for('login', function (Request $request) {
            $username = Str::transliterate(
                Str::lower(trim((string) $request->input(Fortify::username(), '')))
            );

            $ip = (string) $request->ip();

            return [
                Limit::perMinute(5)->by('login:'.$username.'|'.$ip),
                Limit::perMinute(300)->by('login-ip:'.$ip),
            ];
        });

        RateLimiter::for('activation', function (Request $request) {
            $ip = (string) $request->ip();
            $token = (string) $request->input('token', '');
            $tokenHash = hash('sha256', $token);

            return [
                Limit::perMinute(30)->by('activation-ip:'.$ip),
                Limit::perMinute(5)->by('activation-token:'.$tokenHash.'|'.$ip),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }
}
