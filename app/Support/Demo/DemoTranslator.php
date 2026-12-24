<?php

namespace App\Support\Demo;

use Illuminate\Translation\Translator;

/**
 * Demo identity in texts (skill trendk-demo): every translated line has the client's name replaced
 * by the demo name (config demo.brand.replace) while DEMO_MODE is on. Covers __() / trans() in
 * screens, prints, PDFs and emails without touching the project's lang files.
 * Registered by DemoServiceProvider::register().
 */
class DemoTranslator extends Translator
{
    public static function wrap(Translator $translator): self
    {
        $demo = new self($translator->getLoader(), $translator->getLocale());
        $demo->setFallback($translator->getFallback());

        return $demo;
    }

    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        $line = parent::get($key, $replace, $locale, $fallback);

        if (! is_string($line) || ! Demo::enabled()) {
            return $line;
        }

        $replacements = Demo::replacements();

        return $replacements === [] ? $line : strtr($line, $replacements);
    }
}
