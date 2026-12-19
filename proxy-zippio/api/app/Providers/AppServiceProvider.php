<?php

namespace App\Providers;

use App\Models\GoogleApiSetting;
use App\Models\ServiceM8Setting;
use App\Models\ProxyAlertSetting;
use App\Models\SmtpSetting;
use App\Models\ZiaKnowledgePack;
use App\Models\ZiaSetting;
use App\Models\User;
use App\Policies\GoogleApiSettingPolicy;
use App\Policies\ServiceM8SettingPolicy;
use App\Policies\ProxyAlertSettingPolicy;
use App\Policies\SmtpSettingPolicy;
use App\Policies\ZiaKnowledgePackPolicy;
use App\Policies\ZiaSettingPolicy;
use App\Policies\UserPolicy;
use App\Services\SmtpMailConfigService;
use App\Services\UserProvisioningService;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
  public function register(): void
  {
    $this->app->singleton(UserProvisioningService::class);
  }

  public function boot(): void
  {
    $connections = config('database.connections');
    unset($connections['mysql']);
    config(['database.connections' => $connections]);

    Gate::policy(User::class, UserPolicy::class);
    Gate::policy(GoogleApiSetting::class, GoogleApiSettingPolicy::class);
    Gate::policy(ServiceM8Setting::class, ServiceM8SettingPolicy::class);
    Gate::policy(SmtpSetting::class, SmtpSettingPolicy::class);
    Gate::policy(ProxyAlertSetting::class, ProxyAlertSettingPolicy::class);
    Gate::policy(ZiaSetting::class, ZiaSettingPolicy::class);
    Gate::policy(ZiaKnowledgePack::class, ZiaKnowledgePackPolicy::class);

    Passport::tokensExpireIn(CarbonInterval::minutes(15));
    Passport::refreshTokensExpireIn(CarbonInterval::days(7));
    Passport::personalAccessTokensExpireIn(CarbonInterval::years(100));

    RateLimiter::for('api', function (Request $request) {
      return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
    });

    RateLimiter::for('auth', function (Request $request) {
      return Limit::perMinute(5)->by($request->ip());
    });

    $proxyIpLimit = function (Request $request) {
      $perMinute = (int) config('zippio.rate_limit_ip_per_minute', 30);

      return Limit::perMinute($perMinute)->by($request->ip());
    };

    // Unauthenticated ServiceM8 connect/callback and other IP-only backstop routes.
    RateLimiter::for('proxy', $proxyIpLimit);
    RateLimiter::for('proxy-ip', $proxyIpLimit);

    RateLimiter::for('proxy-tenant', function (Request $request) {
      $tenant = $request->attributes->get('zippio_install_id');
      $key = $tenant ? 'install:'.$tenant : 'ip:'.$request->ip();
      $perMinute = (int) config('zippio.rate_limit_per_install_per_minute', 60);

      return Limit::perMinute($perMinute)->by($key);
    });

    $this->app->booted(function () {
      $this->app->make(SmtpMailConfigService::class)->applyFromDatabase();
    });
  }
}
