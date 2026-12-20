<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

class SettingStore
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                if (Schema::hasTable('settings')) {
                    self::$cache = Setting::pluck('value', 'key')->all();
                }
            } catch (\Throwable $e) {
                self::$cache = [];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $cache = self::all();
        if (array_key_exists($key, $cache)) {
            $value = $cache[$key];
            if (is_string($value) && in_array($value, ['__TRUE__', '__FALSE__'], true)) {
                return $value === '__TRUE__';
            }
            return $value;
        }
        return $default;
    }

    public static function set(string $key, $value): void
    {
        if (is_bool($value)) $value = $value ? '1' : '0';
        if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        if (self::$cache === null) self::all();
        self::$cache[$key] = $value;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
