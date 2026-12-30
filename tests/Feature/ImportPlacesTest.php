<?php

use App\Models\PlaceName;
use App\Support\Geocoder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\PendingCommand;

/**
 * @param  list<list<string|int|float>>  $rows
 */
function zipOf(string $name, array $rows): string
{
    $file = (string) tempnam(sys_get_temp_dir(), 'places');
    $zip = new ZipArchive;
    $zip->open($file, ZipArchive::OVERWRITE);
    $zip->addFromString($name, implode("\n", array_map(fn (array $row): string => implode("\t", $row), $rows))."\n");
    $zip->close();
    $content = File::get($file);
    File::delete($file);

    return $content;
}

/**
 * @return list<string|int|float>
 */
function geoName(string $name, string $others, float $latitude, float $longitude, string $country, int $population, string $class = 'P', string $code = 'PPL'): array
{
    return [1, $name, $name, $others, $latitude, $longitude, $class, $code, $country, '', '', '', '', '', $population, '', '', '', ''];
}

beforeEach(function (): void {
    config(['jobs.map.places_countries' => ['DE']]);
});

test('places, postal codes and the cities of the world are imported, replacing the previous ones', function (): void {
    fakePlaces(['Old place' => [1, 1]]);
    Http::fake([
        '*/dump/cities15000.zip' => Http::response(zipOf('cities15000.txt', [
            geoName('Vienna', 'Wien,VIE,Вена', 48.2, 16.37, 'AT', 1691468),
            geoName('Munich', 'München', 1, 1, 'DE', 1260391),
        ])),
        '*/dump/DE.zip' => Http::response(zipOf('DE.txt', [
            geoName('Munich', 'München,MUC', 48.14, 11.58, 'DE', 1260391),
            geoName('Ilmenau', '', 50.68, 10.92, 'DE', 38834),
            geoName('Some river', '', 2, 2, 'DE', 0, 'H', 'STM'),
            geoName('Gone village', '', 2, 2, 'DE', 0, 'P', 'PPLQ'),
        ])),
        '*/zip/DE.zip' => Http::response(zipOf('DE.txt', [['DE', '98693', 'Ilmenau', 'Thuringia', 'TH', '', '', '', '', 50.69, 10.91, 4]])),
    ]);

    /** @var PendingCommand $command */
    $command = $this->artisan('places:import');
    $command->assertSuccessful()->run();

    expect(PlaceName::query()->orderBy('name')->pluck('name')->all())->toBe(['98693', 'ilmenau', 'muenchen', 'munich', 'vienna', 'wien'])
        ->and(Geocoder::locate('München'))->toBe(['latitude' => 48.14, 'longitude' => 11.58])
        ->and(File::glob(storage_path('app/private/places-*')))->toBe([]);
});

test('a failed import keeps the previous places', function (): void {
    fakePlaces(['Ilmenau' => [50.68, 10.92]]);
    Http::fake([
        '*/dump/cities15000.zip' => Http::response(zipOf('cities15000.txt', [geoName('Vienna', '', 48.2, 16.37, 'AT', 1691468)])),
        '*/dump/DE.zip' => Http::response('no archive'),
        '*/zip/DE.zip' => Http::response('no archive'),
    ]);

    /** @var PendingCommand $command */
    $command = $this->artisan('places:import');
    $command->assertFailed()->run();

    expect(PlaceName::query()->pluck('name')->all())->toBe(['ilmenau']);
});
