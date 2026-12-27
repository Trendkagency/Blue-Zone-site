<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeZone;

/**
 * Singleton Service for the public "coming soon" page: whether it is on,
 * who still sees the real storefront, and what the page says.
 */
class ComingSoonService
{
    private const GROUP = 'coming_soon';

    /**
     * Hour of the day treated as sunrise when choosing the place to open on.
     */
    private const SUNRISE_HOUR = 5.5;

    /**
     * @var array<string, array{timezone: string, image: string}>
     */
    private const PLACES = [
        'okinawa' => ['timezone' => 'Asia/Tokyo', 'image' => 'assets/images/okinawa.webp'],
        'ikaria' => ['timezone' => 'Europe/Athens', 'image' => 'assets/images/ikaria.webp'],
        'sardinia' => ['timezone' => 'Europe/Rome', 'image' => 'assets/images/sardinia.webp'],
        'nicoya' => ['timezone' => 'America/Costa_Rica', 'image' => 'assets/images/nicoya.webp'],
        'loma_linda' => ['timezone' => 'America/Los_Angeles', 'image' => 'assets/images/loma_linda.webp'],
    ];

    private static ?self $instance = null;

    private function __construct() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    public function isEnabled(): bool
    {
        return (bool) Setting::get('coming_soon_enabled', false);
    }

    /**
     * Staff who can open the settings keep seeing the real storefront.
     */
    public function canSeeStorefront(?User $user): bool
    {
        return $user !== null && $user->hasPermission('settings.view');
    }

    /**
     * Launch moment, or null when the admin has not set one.
     */
    public function launchAt(): ?CarbonImmutable
    {
        $value = Setting::get('coming_soon_launch_at', '');

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC')->setTimezone($this->siteTimezone());
        } catch (\Throwable) {
            return null;
        }
    }

    public function siteTimezone(): string
    {
        $timezone = Setting::get('timezone', '');

        return is_string($timezone) && in_array($timezone, DateTimeZone::listIdentifiers(), true)
            ? $timezone
            : config('app.timezone');
    }

    /**
     * Saved text for one language. Empty when the admin has not written any.
     */
    public function savedText(string $field, string $locale): string
    {
        $value = Setting::get("coming_soon_{$field}_{$locale}", '');

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param  array{enabled: bool, title_en: ?string, title_ar: ?string, message_en: ?string, message_ar: ?string, launch_at: ?string}  $data
     */
    public function save(array $data): void
    {
        foreach (['title_en', 'title_ar', 'message_en', 'message_ar'] as $field) {
            Setting::set("coming_soon_{$field}", trim((string) $data[$field]), self::GROUP, 'string');
        }

        $launchAt = $data['launch_at']
            ? CarbonImmutable::parse($data['launch_at'], $this->siteTimezone())->utc()->toIso8601ZuluString()
            : '';

        Setting::set('coming_soon_launch_at', $launchAt, self::GROUP, 'string');
        Setting::set('coming_soon_enabled', $data['enabled'], self::GROUP, 'boolean');
    }

    /**
     * Everything the public page needs, in the current language.
     *
     * @return array<string, mixed>
     */
    public function pageData(): array
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $places = $this->places();

        return [
            'headline' => $this->savedText('title', $locale) ?: __('coming_soon.title'),
            'message' => $this->savedText('message', $locale) ?: __('coming_soon.message'),
            'launchAt' => $this->launchAt(),
            'places' => $places,
            'opening' => $this->openingPlace($places),
            'contact' => $this->contact(),
            'socialLinks' => Setting::getSocialLinks(),
        ];
    }

    /**
     * @return array<string, array{key: string, name: string, place: string, timezone: string, image: string, hour: float, time: string, light: string}>
     */
    private function places(): array
    {
        $places = [];

        foreach (self::PLACES as $key => $place) {
            $now = CarbonImmutable::now($place['timezone'])->locale(app()->getLocale());
            $hour = $now->hour + $now->minute / 60;

            $places[$key] = [
                'key' => $key,
                'name' => __("coming_soon.places.{$key}.name"),
                'place' => __("coming_soon.places.{$key}.place"),
                'timezone' => $place['timezone'],
                'image' => asset($place['image']),
                'hour' => $hour,
                'time' => $now->format('g:i').' '.__($now->hour < 12 ? 'coming_soon.am' : 'coming_soon.pm'),
                'light' => $this->lightAt($hour),
            ];
        }

        return $places;
    }

    /**
     * The place where the sun rose most recently, so the page opens in daylight.
     *
     * @param  array<string, array<string, mixed>>  $places
     * @return array<string, mixed>
     */
    private function openingPlace(array $places): array
    {
        return collect($places)
            ->sortBy(fn (array $place): float => fmod($place['hour'] - self::SUNRISE_HOUR + 24, 24))
            ->first();
    }

    private function lightAt(float $hour): string
    {
        return match (true) {
            $hour < 5 || $hour >= 20 => 'night',
            $hour < 8 => 'dawn',
            $hour < 17 => 'day',
            default => 'dusk',
        };
    }

    /**
     * @return array{email: string, phone: string, whatsapp: string}
     */
    private function contact(): array
    {
        $whatsapp = Setting::get('enable_whatsapp', false) ? (string) Setting::get('whatsapp_number', '') : '';

        return [
            'email' => (string) Setting::get('contact_email', ''),
            'phone' => (string) Setting::get('contact_phone', ''),
            'whatsapp' => (string) preg_replace('/\D+/', '', $whatsapp),
        ];
    }
}
