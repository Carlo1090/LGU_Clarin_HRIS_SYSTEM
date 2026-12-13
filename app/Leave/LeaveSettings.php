<?php

namespace App\Leave;

use App\Models\SystemSetting;

class LeaveSettings
{
    public static function enabled(string $key): bool
    {
        return filter_var(self::value($key) ?? 'true', FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true;
    }

    public static function value(string $key): ?string
    {
        return SystemSetting::query()->where('key', 'leave.'.$key)->where('is_active', true)->value('value');
    }
}
