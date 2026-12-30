<?php

/**
 * @param  array<string, mixed>  $translations
 * @return list<string>
 */
function translationKeys(array $translations, string $prefix = ''): array
{
    $keys = [];
    foreach ($translations as $key => $value) {
        $keys = [...$keys, ...(is_array($value) ? translationKeys($value, "{$prefix}{$key}.") : ["{$prefix}{$key}"])];
    }

    return $keys;
}

test('the german and english :dataset translations have the same keys', function (string $file): void {
    $de = translationKeys(require __DIR__."/../../lang/de/{$file}.php");
    $en = translationKeys(require __DIR__."/../../lang/en/{$file}.php");

    expect(array_values(array_diff($en, $de)))->toBe([], 'missing in german')
        ->and(array_values(array_diff($de, $en)))->toBe([], 'missing in english');
})->with(['messages', 'account', 'mail', 'auth', 'passwords', 'pagination']);
