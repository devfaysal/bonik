<?php

namespace App\Actions;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Models\Activity;

class LogActivityWithContext extends LogActivityAction
{
    public function execute(Model $activity, string $description): Model
    {
        if ($activity instanceof Activity && app()->bound('request') && (! app()->runningInConsole() || app()->runningUnitTests())) {
            $request = request();
            $context = array_filter([
                'ip' => $activity->getProperty('ip') === null ? $request->ip() : null,
                'user_agent' => $activity->getProperty('user_agent') === null && $request->userAgent() !== null
                    ? mb_substr($request->userAgent(), 0, 255)
                    : null,
            ], fn (?string $value): bool => $value !== null && $value !== '');

            if ($context !== []) {
                $activity->properties = collect($activity->properties ?? [])->merge($context);
            }
        }

        return parent::execute($activity, $description);
    }
}
