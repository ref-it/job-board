<?php

use App\Support\Links;

test('the fixed part of a pasted address is removed', function (string $kind, string $pasted, string $stored, string $url): void {
    expect(Links::strip($kind, $pasted))->toBe($stored)
        ->and(Links::url($kind, $stored))->toBe($url);
})->with([
    'linkedin' => ['linkedin', 'https://www.linkedin.com/company/acme/', 'acme', 'https://www.linkedin.com/company/acme'],
    'linkedin without www and with http' => ['linkedin', 'http://linkedin.com/company/acme', 'acme', 'https://www.linkedin.com/company/acme'],
    'linkedin handle' => ['linkedin', 'acme', 'acme', 'https://www.linkedin.com/company/acme'],
    'xing' => ['xing', 'https://www.xing.com/pages/acme-gmbh', 'acme-gmbh', 'https://www.xing.com/pages/acme-gmbh'],
    'instagram' => ['instagram', 'https://instagram.com/acme/', 'acme', 'https://www.instagram.com/acme'],
    'website' => ['website', 'https://www.acme.example/jobs', 'www.acme.example/jobs', 'https://www.acme.example/jobs'],
    'website without scheme' => ['website', 'acme.example', 'acme.example', 'https://acme.example'],
    'mastodon' => ['mastodon', 'https://social.example/@acme', 'social.example/@acme', 'https://social.example/@acme'],
    'link in capitals' => ['link', 'HTTP://example.org/x', 'example.org/x', 'https://example.org/x'],
]);

test('an empty link stays empty', function (): void {
    expect(Links::strip('linkedin', '  '))->toBe('')
        ->and(Links::url('linkedin', null))->toBeNull();
});
