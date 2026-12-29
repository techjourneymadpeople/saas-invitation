<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationActivity;
use App\Models\Article;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Plan;
use App\Models\Template;
use App\Services\MarketingCacheService;
use App\Settings\AdminBrandingSettings;
use App\Settings\LocalizationSettings;
use App\Settings\SystemSettings;
use App\Settings\WebSettings;
use App\Support\TenantContext;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);

        // Load global helpers
        if (file_exists(app_path('helpers.php'))) {
            require_once app_path('helpers.php');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Default team_id = 0 untuk role/permission tingkat platform sebelum konteks tenant aktif
        if (config('permission.teams') && app(PermissionRegistrar::class)->getPermissionsTeamId() === null) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        }

        // Implicitly grant 'super-admin' role all permissions (berlaku global di konteks platform tenant_id = 0)
        Gate::before(function ($user, $ability) {
            if (! config('permission.teams')) {
                return $user->hasRole('super-admin') ? true : null;
            }

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();

            if ($previousTeamId !== 0) {
                $registrar->setPermissionsTeamId(0);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }

            $isSuperAdmin = $user->hasRole('super-admin');

            $isImpersonatingAllowed = false;
            if (! $isSuperAdmin && $this->app->bound(TenantContext::class)) {
                $tenantContext = $this->app->make(TenantContext::class);
                if (
                    $tenantContext->isImpersonating()
                    && (int) session('impersonator_id') === (int) $user->id
                    && ($user->hasRole('admin') || $user->hasPermissionTo('tenants.impersonate'))
                ) {
                    $impersonatedAbilities = [
                        'tenant-manage',
                        'event-access', 'event-create', 'event-update', 'event-delete',
                        'invitation-access', 'invitation-create', 'invitation-update', 'invitation-publish', 'invitation-delete',
                        'guest-access', 'guest-create', 'guest-update', 'guest-delete', 'guest-import', 'guest-export',
                        'rsvp-access', 'wish-moderate',
                        'checkin-access', 'checkin-scan',
                        'media-access', 'media-create', 'media-delete',
                    ];
                    $isImpersonatingAllowed = in_array($ability, $impersonatedAbilities, true);
                }
            }

            if ($previousTeamId !== 0) {
                $registrar->setPermissionsTeamId($previousTeamId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }

            return ($isSuperAdmin || $isImpersonatingAllowed) ? true : null;
        });

        // Simpan tenant_id dan impersonator_id (bila ada) pada properties activity log saat konteks tenant aktif
        Activity::saving(function (Activity $activity): void {
            if ($this->app->bound(TenantContext::class)) {
                $tenantContext = $this->app->make(TenantContext::class);
                $properties = $activity->properties?->toArray() ?? [];
                $changed = false;

                if (($tenantId = $tenantContext->id()) !== null && ! array_key_exists('tenant_id', $properties)) {
                    $properties['tenant_id'] = $tenantId;
                    $changed = true;
                }

                if ($tenantContext->isImpersonating() && session()->has('impersonator_id') && ! array_key_exists('impersonator_id', $properties)) {
                    $properties['impersonator_id'] = (int) session('impersonator_id');
                    $changed = true;
                }

                if ($changed) {
                    $activity->properties = collect($properties);
                }
            }
        });

        // Audit Logging for Authentication
        Event::listen(Login::class, [LogAuthenticationActivity::class, 'handleLogin']);
        Event::listen(Logout::class, [LogAuthenticationActivity::class, 'handleLogout']);

        // Bind Localization and System Settings dynamically
        $this->bootDynamicSettings();

        // Register Global Blade Directives
        $this->registerBladeDirectives();

        // Rate limiter untuk endpoint publik (RSVP & Buku Tamu)
        RateLimiter::for('public-rsvp', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|'.(string) $request->route('slug'));
        });

        RateLimiter::for('midtrans-webhook', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('checkin-search', function (Request $request) {
            return Limit::perMinute(60)->by(($request->user()?->id ?: $request->ip()).'|'.(string) $request->route('event'));
        });

        RateLimiter::for('checkin-sync', function (Request $request) {
            return Limit::perMinute(30)->by(($request->user()?->id ?: $request->ip()).'|'.(string) $request->route('event'));
        });

        RateLimiter::for('promo-checkout', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('public-contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('public-wishes', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|'.(string) $request->route('slug'));
        });

        RateLimiter::for('public-read', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip().'|'.(string) $request->route('slug'));
        });

        RateLimiter::for('ai-customize', function (Request $request) {
            return Limit::perMinute(10)->by(($request->user()?->id ?: $request->ip()).'|'.(string) $request->route('event'));
        });

        $invalidateMarketing = function (): void {
            app(MarketingCacheService::class)->invalidateAll();
        };

        foreach ([
            Article::class,
            Category::class,
            Menu::class,
            Plan::class,
            Template::class,
        ] as $modelClass) {
            $modelClass::saved($invalidateMarketing);
            $modelClass::deleted($invalidateMarketing);
        }
    }

    /**
     * Apply settings from database into runtime configs and Carbon.
     */
    protected function bootDynamicSettings(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            // 1. Web & White Label Branding Settings
            $website = app(WebSettings::class);
            $branding = app(AdminBrandingSettings::class);

            $adminAppName = ! empty($branding->app_name) ? $branding->app_name : config('app.name');
            config(['app.name' => $adminAppName]);

            view()->share('website', $website);
            view()->share('branding', $branding);

            // 2. Regional & Localization Settings
            $localization = app(LocalizationSettings::class);

            if (! empty($localization->timezone)) {
                config(['app.timezone' => $localization->timezone]);
                date_default_timezone_set($localization->timezone);
            }

            if (! empty($localization->default_locale)) {
                app()->setLocale($localization->default_locale);
                Carbon::setLocale($localization->default_locale);
            }

            if (! empty($localization->first_day_of_week)) {
                Carbon::setWeekStartsAt(
                    $localization->first_day_of_week === 'sunday'
                        ? CarbonInterface::SUNDAY
                        : CarbonInterface::MONDAY
                );
            }

            // 3. System & Maintenance Settings
            $system = app(SystemSettings::class);
            view()->share('system', $system);

            if (isset($system->session_lifetime) && $system->session_lifetime > 0) {
                config(['session.lifetime' => (int) $system->session_lifetime]);
            }

            if (isset($system->enable_activity_log)) {
                config(['activitylog.enabled' => (bool) $system->enable_activity_log]);
            }

            if (! empty($system->force_https)) {
                URL::forceScheme('https');
            }
        } catch (\Throwable $e) {
            // Gracefully ignore during initial migrations or testing before settings table exists
        }
    }

    /**
     * Register blade directives for formatting.
     */
    protected function registerBladeDirectives(): void
    {
        Blade::directive('formatDate', function ($expression) {
            return "<?php echo \App\Support\FormatHelper::date({$expression}); ?>";
        });

        Blade::directive('formatTime', function ($expression) {
            return "<?php echo \App\Support\FormatHelper::time({$expression}); ?>";
        });

        Blade::directive('formatDateTime', function ($expression) {
            return "<?php echo \App\Support\FormatHelper::datetime({$expression}); ?>";
        });

        Blade::directive('formatCurrency', function ($expression) {
            return "<?php echo \App\Support\FormatHelper::currency({$expression}); ?>";
        });
    }
}
