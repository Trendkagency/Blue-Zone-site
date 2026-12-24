<?php

namespace App\Support;

use Illuminate\Translation\Translator;

/**
 * Demo branch: a translated line is brand text too.
 *
 * The lang files carry the client's name inside sentences ("WHO IS BLUE ZONE?", the copyright
 * line, the intros). Rather than edit every usage, every line that comes back from the translator
 * is rewritten to the current brand, so a lang file can never put the client's name on a page.
 */
class BrandTranslator extends Translator
{
    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        $line = parent::get($key, $replace, $locale, $fallback);

        return \App\Support\Demo\Demo::enabled() ? BrandText::rewriteDeep($line) : $line;
    }
}
