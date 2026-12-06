<?php

namespace App\Providers;

use App\Models\BusinessSetting;
use App\Policies\ActivityPolicy;
use App\Policies\RolePolicy;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(BusinessSetting::class, fn () => BusinessSetting::workspace());
    }

    public function boot(): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Blade::directive('money', fn (string $expression): string => "<?php echo e(\\App\\Support\\Money::format($expression)); ?>");
    }
}
