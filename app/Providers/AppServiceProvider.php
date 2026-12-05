<?php

namespace App\Providers;

use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(BusinessSetting::class, fn () => BusinessSetting::workspace());
    }

    public function boot(): void
    {
        Blade::directive('money', fn (string $expression): string => "<?php echo e(\\App\\Support\\Money::format($expression)); ?>");
    }
}
