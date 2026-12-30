<?php

use App\Support\RichText;

test('the markup of the editor is kept', function (string $html): void {
    expect(RichText::clean($html))->toBe($html);
})->with([
    '<h1>Eins</h1><h2>Zwei</h2><h3>Drei</h3>',
    '<p><strong>a</strong> <em>b</em> <u>c</u> <s>d</s></p>',
    '<ul><li><p>a</p></li></ul><ol><li><p>b</p></li></ol><blockquote><p>Grüße</p></blockquote>',
    '<p><a href="https://example.org/" target="_blank" rel="noopener noreferrer">Link</a></p>',
    '<p><a href="/imprint" rel="noopener noreferrer">Link</a></p>',
]);

test('everything else is removed', function (string $html, string $expected): void {
    expect(RichText::clean($html))->toBe($expected);
})->with([
    'script' => ['<p>a<script>alert(1)</script></p>', '<p>a</p>'],
    'style' => ['<style>p{}</style><p>a</p>', '<p>a</p>'],
    'attributes' => ['<p onclick="alert(1)" style="color:red" class="x" id="y">a</p>', '<p>a</p>'],
    'image' => ['<p>a<img src=x onerror=alert(1)></p>', '<p>a</p>'],
    'javascript link' => ['<a href="javascript:alert(1)">a</a>', '<a rel="noopener noreferrer">a</a>'],
    'data link' => ['<a href="data:text/html,x">a</a>', '<a rel="noopener noreferrer">a</a>'],
    'svg' => ['<svg><script>alert(1)</script></svg><p>a</p>', '<p>a</p>'],
    'other elements, but not their text' => ['<h4>a</h4><div>b <span>c</span></div>', 'ab c'],
]);

test('empty elements are removed, so that an empty text stays empty', function (?string $html, string $expected): void {
    expect(RichText::clean($html))->toBe($expected);
})->with([
    [null, ''],
    ['<p></p>', ''],
    ['<ul><li><p> </p></li></ul>', ''],
    ['<p>a</p><p><strong></strong></p><p>b</p>', '<p>a</p><p>b</p>'],
]);

test('long texts are not cut off', function (): void {
    $html = '<p>'.str_repeat('Wort ', 40000).'Ende</p>';

    expect(RichText::clean($html))->toBe($html);
});

test('special characters survive cleaning more than once', function (): void {
    $html = RichText::clean('<p>C++ & "R" = 1 < 2, a@example.org</p>');

    expect(RichText::clean($html))->toBe($html)
        ->and(RichText::text($html))->toBe('C++ & "R" = 1 < 2, a@example.org');
});
