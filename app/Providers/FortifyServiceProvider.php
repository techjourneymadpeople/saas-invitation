<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\Template;
use App\Settings\SystemSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->instance(RegisterResponse::class, new class implements RegisterResponse
        {
            public function toResponse($request)
            {
                if ($request->session()->has('selected_template_id')) {
                    return redirect()->route('app.events.create');
                }

                return redirect()->intended(route('app.dashboard'));
            }
        });

        $this->app->instance(LoginResponse::class, new class implements LoginResponse
        {
            public function toResponse($request)
            {
                if ($request->session()->has('selected_template_id')) {
                    return redirect()->route('app.events.create');
                }

                $user = $request->user();
                $defaultHome = ($user && $user->hasAnyRole(['super-admin', 'admin', 'editor']))
                    ? config('fortify.home', '/admin/dashboard')
                    : route('app.dashboard');

                return redirect()->intended($defaultHome);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(function () {
            try {
                $system = app(SystemSettings::class);
                if (! $system->allow_registration) {
                    abort(403, 'Pendaftaran akun baru saat ini ditutup oleh Administrator.');
                }
            } catch (\Throwable $e) {
                if ($e instanceof HttpException) {
                    throw $e;
                }
            }

            $selectedTemplate = null;
            if (session()->has('selected_template_id')) {
                try {
                    $selectedTemplate = Template::query()->find(session('selected_template_id'));
                } catch (\Throwable $e) {
                    $selectedTemplate = null;
                }
            }

            return view('auth.register', [
                'selectedTemplate' => $selectedTemplate,
            ]);
        });
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn ($request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            $maxAttempts = 5;
            try {
                if (Schema::hasTable('settings')) {
                    $maxAttempts = app(SystemSettings::class)->max_login_attempts ?? 5;
                }
            } catch (\Throwable $e) {
                $maxAttempts = 5;
            }

            return Limit::perMinute($maxAttempts)->by($throttleKey);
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
