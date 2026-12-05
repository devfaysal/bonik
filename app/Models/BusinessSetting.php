<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'address', 'email', 'phone', 'currency', 'timezone', 'locale'])]
class BusinessSetting extends Model
{
    public const WORKSPACE_ID = 1;

    public const LANGUAGES = ['en' => 'English', 'bn' => 'বাংলা'];

    public $incrementing = false;

    protected $attributes = ['id' => self::WORKSPACE_ID];

    public static function workspace(): self
    {
        $settings = self::whereKey(self::WORKSPACE_ID)->firstOrCreate();

        return $settings->wasRecentlyCreated ? $settings->refresh() : $settings;
    }
}
