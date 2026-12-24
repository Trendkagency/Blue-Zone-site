<?php

namespace App\Support\Demo;

use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;

/**
 * Demo environment helpers (skill trendk-demo). Only on the `demo` branch.
 */
final class Demo
{
    public static function enabled(): bool
    {
        return (bool) config('demo.enabled');
    }

    // ------------------------------------------------------------------ demo identity

    /**
     * The demo brand as the app should show it: config first, then the copy kept outside the
     * database (storage/app/demo/brand.json), which survives a reset so a brand edited from the
     * settings screen is still there afterwards.
     *
     * @return array<string, mixed>
     */
    public static function brand(): array
    {
        $brand = (array) config('demo.brand', []);
        $stored = self::storedBrand();

        return $stored === [] ? $brand : array_replace($brand, $stored);
    }

    /** Where the brand edited from the settings screen is kept (outside the database). */
    public static function brandStorePath(): string
    {
        return storage_path('app/demo/brand.json');
    }

    /** @return array<string, string> */
    public static function storedBrand(): array
    {
        $path = self::brandStorePath();

        if (! File::exists($path)) {
            return [];
        }

        $decoded = rescue(fn () => json_decode((string) File::get($path), true), null, report: false);

        return is_array($decoded)
            ? array_filter($decoded, fn ($value) => is_string($value) && trim($value) !== '')
            : [];
    }

    /**
     * Save the brand chosen on the settings screen. It goes to a file, not to the database,
     * because the reset wipes the database; the seeder reads it back on every reset.
     *
     * @param  array<string, mixed>  $values
     */
    public static function storeBrand(array $values): void
    {
        $allowed = ['name', 'name_ar', 'tagline', 'tagline_ar', 'color', 'color_dark', 'email', 'phone', 'logo'];

        $clean = [];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $values) && is_string($values[$key]) && trim($values[$key]) !== '') {
                $clean[$key] = trim($values[$key]);
            }
        }

        // an empty name means "follow APP_NAME again": drop the override rather than keep the old one
        if (array_key_exists('name', $values) && trim((string) $values['name']) === '') {
            $stored = self::storedBrand();
            unset($stored['name']);
            $clean['name'] = '';
            $merged = array_replace($stored, $clean);
            $merged = array_filter($merged, fn ($value) => $value !== '');

            File::ensureDirectoryExists(dirname(self::brandStorePath()));
            File::put(self::brandStorePath(), json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            self::applyToSettings();

            return;
        }

        $merged = array_replace(self::storedBrand(), $clean);

        File::ensureDirectoryExists(dirname(self::brandStorePath()));
        File::put(self::brandStorePath(), json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        self::applyToSettings();
    }

    /** Keep the app's own settings rows in step with the demo brand, so every screen reads one value. */
    public static function applyToSettings(): void
    {
        // the brand can be saved before the database exists (a fresh demo box), so never fail on it
        if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return;
        }

        $brand = self::brand();

        Setting::set('brand_name_en', $brand['name'] ?? 'Nova Pharma', 'general');
        Setting::set('brand_name_ar', $brand['name_ar'] ?? 'نوفا فارما', 'general');
        Setting::set('brand_color', $brand['color'] ?? '#0F766E', 'general');
        Setting::set('contact_email', $brand['email'] ?? 'info@demo.test', 'general');
        Setting::set('support_email', $brand['email'] ?? 'info@demo.test', 'general');
    }

    public static function brandName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $brand = self::brand();

        return (string) (($locale === 'ar' ? ($brand['name_ar'] ?? null) : null) ?: ($brand['name'] ?? null) ?: config('app.name') ?: 'Demo');
    }

    public static function brandTagline(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $brand = self::brand();

        return (string) (($locale === 'ar' ? ($brand['tagline_ar'] ?? null) : null) ?: ($brand['tagline'] ?? 'Demo'));
    }

    public static function brandColor(): string
    {
        return (string) (self::brand()['color'] ?? '#0F766E');
    }

    public static function brandColorDark(): string
    {
        return (string) (self::brand()['color_dark'] ?? '#134E4A');
    }

    /**
     * The demo mark as an inline SVG: the brand's first two letters on the brand colour.
     * Used where the client's logo file would otherwise be printed (the Filament panel).
     */
    public static function logoDataUri(): string
    {
        $name = self::brandName();
        $initials = mb_strtoupper(mb_substr($name, 0, 2));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="16" fill="' . self::brandColor() . '"/>'
            . '<text x="32" y="43" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,sans-serif" '
            . 'font-size="26" font-weight="700" fill="#ffffff">'
            . htmlspecialchars($initials, ENT_QUOTES | ENT_XML1)
            . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /** Client name → demo name, longest first (so "X Travel Egypt" is replaced before "X Travel"). */
    public static function replacements(): array
    {
        $map = array_filter(
            (array) config('demo.brand.replace', []),
            fn ($to, $from): bool => filled($from) && is_string($to),
            ARRAY_FILTER_USE_BOTH,
        );

        uksort($map, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return $map;
    }

    /** @return list<string> */
    public static function clientMarkers(): array
    {
        return array_values(array_filter((array) config('demo.brand.client_markers', [])));
    }

    public static function protectsUsers(): bool
    {
        return self::enabled() && (bool) config('demo.protect_users', true);
    }

    // ------------------------------------------------------------------ demo users

    /** @return array<string, array{name: string, role: string, description?: string}> */
    public static function users(): array
    {
        return (array) config('demo.users', []);
    }

    public static function isDemoEmail(?string $email): bool
    {
        return filled($email) && array_key_exists(mb_strtolower($email), array_change_key_case(self::users()));
    }

    /** The demo user for a configured email, or null (never any other account). */
    public static function user(string $email): ?User
    {
        if (! self::enabled() || ! self::isDemoEmail($email)) {
            return null;
        }

        return User::query()
            ->where('email', mb_strtolower($email))
            ->where('status', 'active')
            ->first();
    }

    /** @return list<array{email: string, name: string, role: string, description: ?string}> */
    public static function loginCards(): array
    {
        $cards = [];

        foreach (self::users() as $email => $user) {
            $cards[] = [
                'email' => mb_strtolower((string) $email),
                'name' => __($user['name']),
                'role' => __($user['role']),
                'description' => filled($user['description'] ?? null) ? __($user['description']) : null,
            ];
        }

        return $cards;
    }

    // ------------------------------------------------------------------ SSO links

    /**
     * A signed SSO link for a demo user. $to: a same-site relative path to land on.
     */
    public static function link(string $email, ?string $to = null, ?int $days = null): string
    {
        return URL::temporarySignedRoute(
            'demo.sso',
            now()->addDays($days ?? (int) config('demo.link_days', 30)),
            array_filter([
                'email' => mb_strtolower($email),
                'to' => $to,
            ]),
        );
    }

    /** Only same-site relative paths are allowed as a destination (no open redirect). */
    public static function safePath(?string $to): ?string
    {
        if (blank($to) || ! str_starts_with($to, '/') || str_starts_with($to, '//') || str_contains($to, '\\')) {
            return null;
        }

        return $to;
    }

    public static function guard(): string
    {
        return (string) config('demo.guard', 'web');
    }

    public static function home(): string
    {
        return url((string) config('demo.home', '/admin'));
    }

    // ------------------------------------------------------------------ reset schedule

    public static function markerPath(): string
    {
        return storage_path('app/demo/last-reset.txt');
    }

    public static function lastResetAt(): ?CarbonImmutable
    {
        $path = self::markerPath();

        return File::exists($path) ? rescue(fn () => CarbonImmutable::parse(trim(File::get($path))), null, report: false) : null;
    }

    public static function markReset(): void
    {
        File::ensureDirectoryExists(dirname(self::markerPath()));
        File::put(self::markerPath(), now()->toIso8601String());
    }

    public static function resetDays(): int
    {
        return max(0, (int) config('demo.reset_days', 0));
    }

    public static function nextResetAt(): ?CarbonImmutable
    {
        $days = self::resetDays();
        $last = self::lastResetAt();

        if ($days === 0 || ! $last) {
            return null;
        }

        [$hour, $minute] = array_map('intval', explode(':', (string) config('demo.reset_time', '03:00')) + [1 => 0]);

        // whole days, at the scheduled time (the scheduler checks once a day)
        return $last->startOfDay()->addDays($days)->setTime($hour, $minute);
    }

    public static function isResetDue(): bool
    {
        $next = self::nextResetAt();

        // never reset yet → due (first deploy); reset disabled → never
        return self::resetDays() > 0 && ($next === null || now()->greaterThanOrEqualTo($next));
    }

    /** Whole days left until the next reset (0 = today), or null when it never resets. */
    public static function daysLeft(): ?int
    {
        $next = self::nextResetAt();

        return $next ? max(0, (int) now()->startOfDay()->diffInDays($next->startOfDay())) : null;
    }
}
