<?php

namespace App\Providers;

use App\Models\FabSetting;
use App\Models\Lead;
use App\Models\News;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Property;
use App\Models\User;
use App\Policies\FabSettingPolicy;
use App\Policies\LeadPolicy;
use App\Policies\NewsPolicy;
use App\Policies\PagePolicy;
use App\Policies\PartnerPolicy;
use App\Policies\PropertyPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Property::class => PropertyPolicy::class,
        News::class => NewsPolicy::class,
        Partner::class => PartnerPolicy::class,
        FabSetting::class => FabSettingPolicy::class,
        Page::class => PagePolicy::class,
        User::class => UserPolicy::class,
        Lead::class => LeadPolicy::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        \Illuminate\Support\Facades\App::setLocale(config('app.locale', 'ru'));
        \Carbon\Carbon::setLocale(config('app.locale', 'ru'));
    }
}
