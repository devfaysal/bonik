<?php

namespace App\Support;

class CustomerPhone
{
    public const RULE = 'regex:/^(?=(?:\D*\d){6,20}\D*$)\+?[\d ().-]+$/D';

    public static function digits(?string $phone): ?string
    {
        return filled($phone) ? preg_replace('/\D/', '', $phone) : null;
    }
}
