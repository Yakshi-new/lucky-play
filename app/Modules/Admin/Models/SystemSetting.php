<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SystemSetting extends Model
{
    public const CACHE_KEY = 'luckyplay:system_settings:all:v1';

    protected $fillable = [
        'key',
        'value',
        'value_type',
        'group',
        'description',
        'updated_by_admin_id',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => static::flushCache());
        static::deleted(static fn () => static::flushCache());
    }

    public static function flushCache(): void
    {
        if (app()->bound(self::CACHE_KEY)) {
            app()->forgetInstance(self::CACHE_KEY);
        }

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Non-fatal if cache store is unavailable
        }
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();
        if (! array_key_exists($key, $all)) {
            return $default;
        }

        $setting = $all[$key];

        return match ($setting['value_type']) {
            'int' => (int) $setting['value'],
            'bool' => filter_var($setting['value'], FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $setting['value'], true) ?? $default,
            default => $setting['value'],
        };
    }

    /**
     * @return array<string, array{value: ?string, value_type: string}>
     */
    protected static function allCached(): array
    {
        if (app()->bound(self::CACHE_KEY)) {
            return app()->make(self::CACHE_KEY);
        }

        $fetch = static function (): array {
            return static::query()
                ->select(['key', 'value', 'value_type'])
                ->get()
                ->mapWithKeys(static fn (self $item): array => [
                    $item->key => [
                        'value' => $item->value,
                        'value_type' => $item->value_type,
                    ],
                ])
                ->all();
        };

        try {
            $ttl = (int) config('luckyplay.cache.settings_ttl_seconds', 300);
            $cached = Cache::remember(self::CACHE_KEY, $ttl, $fetch);
            $resolved = is_array($cached) ? $cached : $fetch();
        } catch (Throwable) {
            $resolved = $fetch();
        }

        app()->instance(self::CACHE_KEY, $resolved);

        return $resolved;
    }
}
