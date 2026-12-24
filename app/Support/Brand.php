<?php

namespace App\Support;

use App\Support\Demo\Demo;

/**
 * The one place a brand name comes from.
 *
 * Every name a visitor reads is derived here from `app.name` (the APP_NAME value in the env), so
 * the demo's identity is one value rather than a literal in a view. In demo mode the demo's own
 * name is used, which is `app.name` unless it was changed on the demo identity settings screen.
 *
 * Nothing that hangs off the name is typed anywhere else: the legal line, the contact addresses
 * and the mail sender are all built from these methods.
 */
final class Brand
{
    public static function name(): string
    {
        $name = Demo::enabled()
            ? Demo::brandName()
            : (string) config('app.name');

        return trim($name) !== '' ? $name : 'Demo';
    }

    /** The name as a headline: upper case, for the display type the storefront uses. */
    public static function upper(): string
    {
        return mb_strtoupper(self::name());
    }

    /** The entity suffix the whole demo uses: "Nova Pharma Labs", "Nova Pharma Labs is committed…". */
    public static function legalSuffix(): string
    {
        return trim((string) config('brand.legal_suffix', 'Labs'));
    }

    /** The legal entity line, built from the name rather than typed beside it. */
    public static function legal(): string
    {
        return self::name() . ' ' . self::legalSuffix();
    }

    /** The domain the brand's addresses hang off: the mail sender's domain, or the app's host. */
    public static function domain(): string
    {
        $from = (string) config('mail.from.address', '');

        if (str_contains($from, '@')) {
            return mb_strtolower(substr($from, strpos($from, '@') + 1));
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : 'demo.test';
    }

    /** support@…, research@…, press@… — derived, never typed. */
    public static function email(string $mailbox): string
    {
        return $mailbox . '@' . self::domain();
    }

    /** A page title that carries the brand, for the meta tags. */
    public static function title(string $page): string
    {
        return $page . ' — ' . self::name();
    }
}
