<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\SystemSetting;
use App\Models\WelfareCase;
use App\Policies\ApplicationPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\WelfareCasePolicy;
use App\Services\ContentRevisionService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        foreach (ContentRevisionService::TYPES as $type) {
            $type::saved(function (Model $item) {
                if ($item->wasRecentlyCreated || $item->wasChanged()) {
                    app(ContentRevisionService::class)->record($item);
                }
            });
        }

        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(WelfareCase::class, WelfareCasePolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        RateLimiter::for('verification', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        View::composer('*', function ($view) {
            $logoPath = (string) SystemSetting::getValue('brand_logo_path', '');
            $sharedBranding = [
                'org_full_name' => SystemSetting::getValue('org_full_name', 'Association of Benue Solar Installers and Dealers (ABSID)'),
                'org_short_name' => SystemSetting::getValue('org_short_name', 'ABSID'),
                'primary_color' => SystemSetting::getValue('brand_primary_color', '#14532D'),
                'secondary_color' => SystemSetting::getValue('brand_secondary_color', '#16A34A'),
                'accent_color' => SystemSetting::getValue('brand_accent_color', '#FACC15'),
                'navy_color' => SystemSetting::getValue('brand_navy_color', '#0F172A'),
                'logo_path' => $logoPath,
                'logo_url' => $logoPath !== '' ? asset('storage/'.$logoPath) : asset('images/absid-logo.png'),
                'contact_approved' => (bool) SystemSetting::getValue('contact_approved', true),
                'contact_address' => SystemSetting::getValue('contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State'),
                'contact_email' => SystemSetting::getValue('contact_email', 'absedi.ng@gmail.com'),
                'contact_phone' => SystemSetting::getValue('contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959'),
                'contact_hours' => SystemSetting::getValue('contact_hours', ''),
                'welfare_enabled' => (bool) SystemSetting::getValue('welfare_enabled', false),
            ];
            $view->with('absidBrand', $sharedBranding);
        });
    }
}
