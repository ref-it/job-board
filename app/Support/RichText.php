<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * HTML written with the Flux editor: only the markup its toolbar can produce
 * survives, everything else (scripts, styles, event handlers, ...) is removed.
 */
class RichText
{
    private const array ELEMENTS = ['h1', 'h2', 'h3', 'p', 'br', 'hr', 'strong', 'em', 'u', 's', 'ul', 'ol', 'li', 'blockquote'];

    /**
     * Removed with their content. Of all other elements, the text is kept.
     */
    private const array DROPPED = ['script', 'style', 'template', 'noscript', 'iframe', 'object', 'embed', 'svg', 'math', 'textarea', 'select', 'title'];

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        self::$sanitizer ??= new HtmlSanitizer(self::config());

        return self::withoutEmptyElements(trim(self::$sanitizer->sanitize((string) $html)));
    }

    private static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowElement('a', ['href', 'target'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowRelativeLinks()
            // longer texts would be cut off silently: the forms limit the length
            ->withMaxInputLength(-1);

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element);
        }

        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        return $config;
    }

    /**
     * The editor writes an empty paragraph for an empty text. Expects
     * sanitized HTML, where < and > are encoded within texts and attributes.
     */
    private static function withoutEmptyElements(string $html): string
    {
        do {
            $html = (string) preg_replace('~<(h[1-3]|p|strong|em|u|s|a|ul|ol|li|blockquote)(?: [^>]*)?>\s*</\1>~', '', $html, count: $count);
        } while ($count > 0);

        return trim($html);
    }

    /**
     * The visible text, e.g. to check a minimum length.
     */
    public static function text(?string $html): string
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5));
    }
}
