<?php

namespace App\Support;

/**
 * Links entered without the part that is always the same, shown in front of
 * the input: "acme" for https://www.linkedin.com/company/acme.
 */
class Links
{
    /**
     * The fixed part of each kind of link
     */
    public const array PREFIXES = [
        'link' => 'https://',
        'website' => 'https://',
        'linkedin' => 'https://www.linkedin.com/company/',
        'xing' => 'https://www.xing.com/pages/',
        'instagram' => 'https://www.instagram.com/',
        'mastodon' => 'https://',
    ];

    /**
     * Remove the fixed part from a pasted address - with http or https, with
     * or without "www." - so it does not appear twice later.
     */
    public static function strip(string $kind, string $value): string
    {
        $value = trim($value);
        $prefix = self::PREFIXES[$kind] ?? null;
        if ($prefix === null || $value === '') {
            return $value;
        }

        // https://www.linkedin.com/company/ → (https?://)?(www\.)?linkedin\.com/company/
        $path = preg_replace('#^https://(www\.)?#', '', $prefix);
        $pattern = '#^(https?://)?'.($path === '' ? '' : '(www\.)?'.preg_quote((string) $path, '#')).'#i';

        $stripped = (string) preg_replace($pattern, '', $value);

        // a handle needs no trailing slash
        return $path === '' ? $stripped : rtrim($stripped, '/');
    }

    /**
     * The full address of a link stored without its fixed part
     */
    public static function url(string $kind, ?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return (self::PREFIXES[$kind] ?? 'https://').self::strip($kind, $value);
    }
}
