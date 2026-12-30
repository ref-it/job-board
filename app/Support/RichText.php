<?php

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

/**
 * HTML written with the Flux editor: only the markup its toolbar can produce
 * survives, everything else (scripts, styles, event handlers, ...) is removed.
 */
class RichText
{
    public static function clean(?string $html): string
    {
        return trim(Purifier::clean((string) $html, [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'HTML.Allowed' => 'h1,h2,h3,p,br,hr,strong,em,u,s,a[href|target|rel],ul,ol,li,blockquote',
            'Attr.AllowedFrameTargets' => ['_blank'],
            'URI.AllowedSchemes' => ['http' => true, 'https' => true, 'mailto' => true],
            'AutoFormat.AutoParagraph' => false,
            'AutoFormat.RemoveEmpty' => true,
        ]));
    }

    /**
     * The visible text, e.g. to check a minimum length.
     */
    public static function text(?string $html): string
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5));
    }
}
