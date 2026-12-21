<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    /**
     * In-memory runtime cache to eliminate repeated queries within the same request lifecycle.
     *
     * @var array<string, mixed>
     */
    protected static array $runtimeCache = [];

    /**
     * Flag indicating whether all settings have been bulk-preloaded.
     */
    protected static bool $allLoaded = false;

    /**
     * Model boot hooks to ensure runtime caches are invalidated on save/delete.
     */
    protected static function booted(): void
    {
        static::saved(function () {
            static::flushRuntimeCache();
            if (class_exists(\App\Services\TypographyService::class)) {
                \App\Services\TypographyService::clearCache();
            }
            Cache::forget('all_settings_array');
        });

        static::deleted(function () {
            static::flushRuntimeCache();
            if (class_exists(\App\Services\TypographyService::class)) {
                \App\Services\TypographyService::clearCache();
            }
            Cache::forget('all_settings_array');
        });
    }

    /**
     * Preload all settings into runtime memory at once.
     */
    public static function preloadAll(): void
    {
        try {
            $settings = static::all();
            foreach ($settings as $s) {
                static::$runtimeCache[$s->key] = static::castValue($s->value, $s->type);
            }
            static::$allLoaded = true;
        } catch (\Throwable) {}
    }

    /**
     * Flush the in-memory runtime cache (useful for tests or setting updates).
     */
    public static function clearCache(): void
    {
        static::flushRuntimeCache();
        \Illuminate\Support\Facades\Cache::forget('all_settings_array');
    }

    public static function flushRuntimeCache(): void
    {
        static::$runtimeCache = [];
        static::$allLoaded = false;
    }

    /**
     * Get a setting value with fallback and high-speed in-memory caching.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    /**
     * Settings that must never be stored in plain text.
     *
     * @var array<int, string>
     */
    protected const SECRET_KEYS = [
        'payment_stripe_secret_key',
        'payment_stripe_webhook_secret',
        'fcm_server_key',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        if (app()->runningUnitTests()) {
            try {
                $setting = static::where('key', $key)->first();
                return $setting !== null ? static::castValue($setting->value, $setting->type) : $default;
            } catch (\Throwable) {
                return $default;
            }
        }

        if (array_key_exists($key, static::$runtimeCache)) {
            return static::$runtimeCache[$key];
        }

        // On first get, bulk load all settings into memory at once
        if (!static::$allLoaded) {
            static::preloadAll();
            if (array_key_exists($key, static::$runtimeCache)) {
                return static::$runtimeCache[$key];
            }
        }

        // If key was not in DB table, memoize the default value to avoid querying again
        static::$runtimeCache[$key] = $default;
        return $default;
    }

    /**
     * Set/save a setting value with group, type, and cache invalidation.
     *
     * @param string $key
     * @param mixed $value
     * @param string $group
     * @param string|null $type
     * @return static
     */
    public static function set(string $key, mixed $value, string $group = 'general', ?string $type = null): static
    {
        if ($type === null) {
            $type = static::detectType($value);
        }

        $serializedValue = is_array($value) || is_object($value) ? json_encode($value) : (string) $value;

        if ($serializedValue !== '' && in_array($key, self::SECRET_KEYS, true)) {
            $serializedValue = 'enc:' . \Illuminate\Support\Facades\Crypt::encryptString($serializedValue);
        }

        $setting = static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $serializedValue,
                'group' => $group,
                'type' => $type,
            ]
        );

        $cast = static::castValue($serializedValue, $type);
        static::$runtimeCache[$key] = $cast;

        if (class_exists(\App\Services\TypographyService::class)) {
            \App\Services\TypographyService::clearCache();
        }

        Cache::forget("setting_{$key}");
        Cache::forget('all_settings_array');

        return $setting;
    }

    /**
     * Get all settings grouped as an associative array.
     *
     * @return array<string, mixed>
     */
    public static function getAll(): array
    {
        try {
            return Cache::rememberForever('all_settings_array', function () {
                $settings = static::all();
                $result = [];

                foreach ($settings as $setting) {
                    $result[$setting->key] = static::castValue($setting->value, $setting->type);
                }

                return $result;
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Cast raw database value to appropriate PHP type.
     */
    protected static function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        if (str_starts_with($value, 'enc:')) {
            try {
                $value = \Illuminate\Support\Facades\Crypt::decryptString(substr($value, 4));
            } catch (\Throwable) {
                $value = '';
            }
        }

        return match ($type) {
            'integer', 'int' => (int) $value,
            'float', 'double', 'decimal' => (float) $value,
            'boolean', 'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json', 'array' => json_decode($value, true) ?? [],
            default => $value,
        };
    }

    /**
     * Detect type from value.
     */
    protected static function detectType(mixed $value): string
    {
        if (is_bool($value)) {
            return 'boolean';
        }
        if (is_int($value)) {
            return 'integer';
        }
        if (is_float($value)) {
            return 'float';
        }
        if (is_array($value) || is_object($value)) {
            return 'json';
        }

        return 'string';
    }

    /**
     * Get configured social media links for the storefront.
     * Returns only platforms that have non-empty URLs saved by the admin.
     *
     * @return array<string, array{name: string, icon: string, color: string, url: string}>
     */
    public static function getSocialLinks(): array
    {
        $definitions = [
            'instagram' => [
                'name' => 'Instagram',
                'action' => 'Follow on Instagram',
                'icon' => 'fa-brands fa-instagram',
                'color' => '#E1306C',
                'gradient' => 'linear-gradient(135deg, #833AB4 0%, #FD1D1D 50%, #F77737 100%)',
                'shadow' => 'rgba(225, 48, 108, 0.45)',
            ],
            'x' => [
                'name' => 'X',
                'action' => 'Follow on X',
                'icon' => 'fa-brands fa-x-twitter',
                'color' => '#111111',
                'gradient' => 'linear-gradient(135deg, #2A2A2A 0%, #000000 100%)',
                'shadow' => 'rgba(0, 0, 0, 0.4)',
            ],
            'facebook' => [
                'name' => 'Facebook',
                'action' => 'Follow on Facebook',
                'icon' => 'fa-brands fa-facebook-f',
                'color' => '#1877F2',
                'gradient' => 'linear-gradient(135deg, #1877F2 0%, #0D65D9 100%)',
                'shadow' => 'rgba(24, 119, 242, 0.45)',
            ],
            'linkedin' => [
                'name' => 'LinkedIn',
                'action' => 'Connect on LinkedIn',
                'icon' => 'fa-brands fa-linkedin-in',
                'color' => '#0A66C2',
                'gradient' => 'linear-gradient(135deg, #0A66C2 0%, #004182 100%)',
                'shadow' => 'rgba(10, 102, 194, 0.45)',
            ],
            'youtube' => [
                'name' => 'YouTube',
                'action' => 'Subscribe on YouTube',
                'icon' => 'fa-brands fa-youtube',
                'color' => '#FF0000',
                'gradient' => 'linear-gradient(135deg, #FF0000 0%, #CC0000 100%)',
                'shadow' => 'rgba(255, 0, 0, 0.45)',
            ],
            'tiktok' => [
                'name' => 'TikTok',
                'action' => 'Follow on TikTok',
                'icon' => 'fa-brands fa-tiktok',
                'color' => '#010101',
                'gradient' => 'linear-gradient(135deg, #00F2FE 0%, #000000 50%, #FE2C55 100%)',
                'shadow' => 'rgba(254, 44, 85, 0.45)',
            ],
            'snapchat' => [
                'name' => 'Snapchat',
                'action' => 'Add on Snapchat',
                'icon' => 'fa-brands fa-snapchat',
                'color' => '#EAA300',
                'gradient' => 'linear-gradient(135deg, #FFFC00 0%, #EAA300 100%)',
                'shadow' => 'rgba(234, 163, 0, 0.45)',
            ],
            'telegram' => [
                'name' => 'Telegram',
                'action' => 'Join on Telegram',
                'icon' => 'fa-brands fa-telegram',
                'color' => '#24A1DE',
                'gradient' => 'linear-gradient(135deg, #24A1DE 0%, #1783B8 100%)',
                'shadow' => 'rgba(36, 161, 222, 0.45)',
            ],
            'whatsapp' => [
                'name' => 'WhatsApp',
                'action' => 'Chat on WhatsApp',
                'icon' => 'fa-brands fa-whatsapp',
                'color' => '#25D366',
                'gradient' => 'linear-gradient(135deg, #25D366 0%, #128C7E 100%)',
                'shadow' => 'rgba(37, 211, 102, 0.45)',
            ],
            'pinterest' => [
                'name' => 'Pinterest',
                'action' => 'Follow on Pinterest',
                'icon' => 'fa-brands fa-pinterest-p',
                'color' => '#BD081C',
                'gradient' => 'linear-gradient(135deg, #BD081C 0%, #8C0010 100%)',
                'shadow' => 'rgba(189, 8, 28, 0.45)',
            ],
        ];

        $active = [];
        foreach ($definitions as $key => $meta) {
            $val = static::get("social_{$key}", '');
            $url = is_string($val) ? trim($val) : '';
            if ($url !== '') {
                $meta['url'] = $url;
                $active[$key] = $meta;
            }
        }

        return $active;
    }
}
