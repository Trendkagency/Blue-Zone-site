<?php

namespace App\Http\Middleware;

use App\Support\Brand;
use App\Support\BrandText;
use App\Support\Demo\Demo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Demo branch: no page may show a brand that did not come from `app.name`.
 *
 * Views, lang files and PDF templates still carry the client's name in places, and a name typed
 * into a view cannot follow a setting. Rather than trust that every one of them was found, this
 * rewrites the finished HTML: client markers and the demo's previous default name become the
 * current brand. Script and style blocks are left alone, because a JavaScript identifier is not a
 * name a visitor reads and renaming it would break the page.
 */
class ReplaceBrandLiterals
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! Demo::enabled() || ! $this->isHtml($response)) {
            return $response;
        }

        $html = (string) $response->getContent();

        // split on script/style so their contents are carried through untouched
        $parts = preg_split('/(<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $response;
        }

        foreach ($parts as $index => $part) {
            // inside a script, only the patterns that cannot be JavaScript identifiers are rewritten,
            // so a JSON payload of page text follows the brand without breaking window.BLUEZONE_*
            $inScript = (bool) preg_match('/^<(script|style)\b/i', $part);

            $parts[$index] = BrandText::rewrite($part, safeInScripts: $inScript);
        }

        $response->setContent(implode('', $parts));

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        $type = (string) $response->headers->get('Content-Type', '');

        return str_contains($type, 'text/html');
    }
}
