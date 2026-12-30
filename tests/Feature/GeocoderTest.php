<?php

use App\Support\Geocoder;

beforeEach(function (): void {
    fakePlaces([
        'Ilmenau' => [50.68, 10.92, 38834],
        'Thüringen' => [47.20, 9.77, 2100],
        'Martinroda' => [50.72, 10.89, 900],
        'Erfurt' => [50.98, 11.03, 213000],
        'Weimar' => [50.98, 11.32, 65000],
        'Frankfurt am Main' => [50.12, 8.68, 650000],
        'Frankfurt (Oder)' => [52.34, 14.55, 58000],
        'München' => [48.14, 11.58, 1260000],
        '98693' => [50.69, 10.91],
        '15230' => [52.34, 14.55],
    ]);
    // of the same name: a city and a hamlet nearby, the same hamlet twice
    fakePlaces(['Frankfurt' => [50.12, 8.68, 650000], 'Neudorf' => [50.60, 10.90]]);
    fakePlaces(['Frankfurt' => [52.34, 14.55, 58000]]);
    fakePlaces(['Frankfurt' => [49.68, 10.53], 'Neudorf' => [53.50, 9.90]]);
});

test('places are found in what people write', function (string $place, ?float $latitude): void {
    expect(Geocoder::locate($place)['latitude'] ?? null)->toBe($latitude);
})->with([
    'name' => ['Ilmenau', 50.68],
    'other case and spaces' => ['  ILMENAU ', 50.68],
    'umlaut' => ['München', 48.14],
    'without umlaut' => ['Muenchen', 48.14],
    'postal code' => ['98693', 50.69],
    'postal code and name' => ['98693 Martinroda', 50.72],
    'address' => ['Ehrenbergstraße 29, 98693 Ilmenau', 50.68],
    'address without comma' => ['Ehrenbergstr. 29 98693 Ilmenau', 50.69],
    'with country' => ['Ilmenau, Deutschland', 50.68],
    'brackets' => ['Ilmenau (Thüringen)', 50.68],
    'several, the largest' => ['Weimar / Erfurt', 50.98],
    'words around' => ['Raum Erfurt', 50.98],
    'university' => ['TU Ilmenau', 50.68],
    'region, not the village' => ['Thüringen', null],
    'full name' => ['Frankfurt (Oder)', 52.34],
    'large rather than near' => ['Frankfurt', 50.12],
    'told apart by the postal code' => ['15230 Frankfurt', 52.34],
    'near rather than far' => ['Neudorf', 50.60],
    'unknown' => ['Nirgendwo', null],
    'empty' => [' ', null],
    'too long' => [str_repeat('Ilmenau, ', 50), null],
]);
