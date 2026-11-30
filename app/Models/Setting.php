<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    protected static ?array $requestMemo = null;

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allKeyed();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function setValue(string $key, mixed $value): self
    {
        $record = static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : ($value === null ? null : (string) $value)]
        );

        static::$requestMemo = null;
        Cache::forget('yomika_settings_all');

        return $record;
    }

    public static function allKeyed(): array
    {
        if (static::$requestMemo !== null && ! app()->runningUnitTests()) {
            return static::$requestMemo;
        }

        try {
            $data = Cache::rememberForever('yomika_settings_all', function () {
                return static::query()->pluck('value', 'key')->all();
            });

            if (! app()->runningUnitTests()) {
                static::$requestMemo = $data;
            }

            return $data;
        } catch (\Throwable) {
            return [];
        }
    }
}
