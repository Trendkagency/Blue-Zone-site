<?php

namespace App\Support;

use App\Support\Demo\Demo;

/**
 * The single rewrite rule for brand text.
 *
 * Used by the page filter and by the translator, so a name that lives in a lang file, a view, a
 * CMS row or a mail template ends up as `app.name` wherever it is rendered. Nothing here types a
 * name: every replacement is built from Brand, which reads `app.name`.
 */
final class BrandText
{
    /**
     * @param  bool  $safeInScripts  leave out the patterns that are also JavaScript identifiers
     * @return array<string, string>
     */
    public static function map(bool $safeInScripts = false): array
    {
        $name = Brand::name();

        $map = [
            'Blue Zone Bioceuticals' => $name . ' ' . Brand::legalSuffix(),
            'Blue Zone Pharmaceuticals' => $name . ' ' . Brand::legalSuffix(),
            // "Blue Zones" is the generic term for longevity regions, not the client's name:
            // replacing it with the brand produced "Nova Pharmas"
            'Blue Zones' => 'longevity zones',
            'BLUE ZONES' => 'LONGEVITY ZONES',
            'blue zones' => 'longevity zones',
            'BLUE ZONE' => Brand::upper(),
            'Blue Zone' => $name,
            'bluezone.com' => Brand::domain(),
            'example.com' => Brand::domain(),
            // the entity suffix, so the company is described the same way on every page
            'Bioceuticals Inc.' => Brand::legalSuffix(),
            'Longevity Research Inc.' => Brand::legalSuffix(),
            'Pharmaceuticals' => Brand::legalSuffix(),
            'بلو زون' => Demo::brandName('ar'),
            'Nova Pharma' => $name,
        ];

        if (! $safeInScripts) {
            // these two are also identifiers in the page's JavaScript
            $map['Bluezone'] = $name;
            $map['BZ-OS'] = Brand::upper() . ' OS';
        }

        return $map;
    }

    public static function rewrite(string $text, bool $safeInScripts = false): string
    {
        foreach (self::map($safeInScripts) as $from => $to) {
            if ($from !== '' && $from !== $to) {
                $text = str_replace($from, $to, $text);
            }
        }

        return $text;
    }

    public static function rewriteDeep(mixed $value, bool $safeInScripts = false): mixed
    {
        if (is_string($value)) {
            return self::rewrite($value, $safeInScripts);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::rewriteDeep($item, $safeInScripts);
            }
        }

        return $value;
    }
}
