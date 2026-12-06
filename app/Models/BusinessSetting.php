<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['name', 'address', 'email', 'phone', 'currency', 'timezone', 'locale'])]
class BusinessSetting extends Model
{
    use LogsActivity;

    public const WORKSPACE_ID = 1;

    public const LANGUAGES = ['en' => 'English', 'bn' => 'বাংলা'];

    public $incrementing = false;

    protected $attributes = ['id' => self::WORKSPACE_ID];

    public static function workspace(): self
    {
        $settings = self::whereKey(self::WORKSPACE_ID)->firstOrCreate();

        return $settings->wasRecentlyCreated ? $settings->refresh() : $settings;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('settings')
            ->logOnly(['name', 'address', 'email', 'phone', 'currency', 'timezone', 'locale', 'logo_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
