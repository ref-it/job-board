<?php

namespace App\Console\Commands;

use App\Models\PlaceName;
use App\Support\Geocoder;
use Generator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Fills the places App\Support\Geocoder looks up, from GeoNames (CC BY 4.0):
 * all places and postal codes of the countries in MAP_PLACES_COUNTRIES, and
 * the larger cities of the world. Replaces the places imported before.
 */
#[Signature('places:import')]
#[Description('Import the places for the map and the radius search from GeoNames')]
class ImportPlaces extends Command
{
    private const string URL = 'https://download.geonames.org/export/';

    /**
     * Cities of at least 15,000 inhabitants
     */
    private const string CITIES = 'cities15000';

    /**
     * Places that are no more: historical, abandoned and destroyed ones
     */
    private const array GONE = ['PPLH', 'PPLQ', 'PPLW', 'PPLCH'];

    public function handle(): int
    {
        /** @var list<string> $countries */
        $countries = config('jobs.map.places_countries');
        $directory = storage_path('app/private/places-'.Str::random(8));
        File::ensureDirectoryExists($directory);

        try {
            // everything is loaded before the first place is replaced
            $cities = $this->download('dump/'.self::CITIES.'.zip', $directory.'/cities.zip');
            $places = [];
            $postalCodes = [];
            foreach ($countries as $country) {
                $places[] = $this->download("dump/{$country}.zip", "{$directory}/places-{$country}.zip");
                $postalCodes[] = $this->download("zip/{$country}.zip", "{$directory}/codes-{$country}.zip");
            }

            $count = DB::transaction(function () use ($cities, $places, $postalCodes, $countries): int {
                PlaceName::query()->delete();

                // the cities of the countries come with their places
                $count = $this->store($this->places($cities, self::CITIES.'.txt', except: $countries));
                foreach ($countries as $i => $country) {
                    $count += $this->store($this->places($places[$i], $country.'.txt'));
                    $count += $this->store($this->postalCodes($postalCodes[$i], $country.'.txt'));
                }

                return $count;
            });
        } catch (Throwable $e) {
            $this->error('The places were not imported, the previous ones are kept: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            File::deleteDirectory($directory);
        }

        $this->info("Imported {$count} names of places.");

        return self::SUCCESS;
    }

    private function download(string $path, string $file): string
    {
        $this->line('Loading '.self::URL.$path);
        Http::timeout(300)->sink($file)->get(self::URL.$path)->throw();

        return $file;
    }

    /**
     * The columns of every line of a file in the archive
     *
     * @return Generator<int, list<string>>
     */
    private function lines(string $archive, string $name, int $columns): Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($archive) !== true) {
            throw new RuntimeException("{$name}: no ZIP archive.");
        }

        $stream = $zip->getStream($name);
        if ($stream === false) {
            throw new RuntimeException("{$name}: missing in the archive.");
        }

        $found = false;
        while (($line = fgets($stream)) !== false) {
            $values = explode("\t", rtrim($line, "\r\n"));
            if (count($values) >= $columns) {
                $found = true;
                yield $values;
            }
        }
        fclose($stream);
        $zip->close();

        if (! $found) {
            throw new RuntimeException("{$name}: no places in there.");
        }
    }

    /**
     * Format: https://download.geonames.org/export/dump/readme.txt
     *
     * @param  list<string>  $except  countries to leave out
     * @return Generator<int, array{name: string, latitude: float, longitude: float, population: int}>
     */
    private function places(string $archive, string $name, array $except = []): Generator
    {
        foreach ($this->lines($archive, $name, 15) as $values) {
            if ($values[6] !== 'P' || in_array($values[7], self::GONE, true) || in_array($values[8], $except, true)) {
                continue;
            }

            // other names: in Latin script, without codes like "MUC"
            $others = array_filter(
                explode(',', $values[3]),
                fn (string $other): bool => preg_match('/^[\p{Latin}\p{M}\s\-\'’.()\/]{3,}$/u', $other) === 1 && preg_match('/^[A-Z]{3,4}$/', $other) !== 1,
            );

            foreach (array_unique(array_map(Geocoder::key(...), [$values[1], $values[2], ...$others])) as $key) {
                if ($key !== '' && strlen($key) <= 100) {
                    yield ['name' => $key, 'latitude' => (float) $values[4], 'longitude' => (float) $values[5], 'population' => (int) $values[14]];
                }
            }
        }
    }

    /**
     * Format: https://download.geonames.org/export/zip/readme.txt
     *
     * @return Generator<int, array{name: string, latitude: float, longitude: float, population: int}>
     */
    private function postalCodes(string $archive, string $name): Generator
    {
        foreach ($this->lines($archive, $name, 11) as $values) {
            yield ['name' => Geocoder::key($values[1]), 'latitude' => (float) $values[9], 'longitude' => (float) $values[10], 'population' => 0];
        }
    }

    /**
     * @param  Generator<int, array{name: string, latitude: float, longitude: float, population: int}>  $rows
     */
    private function store(Generator $rows): int
    {
        $count = 0;
        $chunk = [];
        foreach ($rows as $row) {
            $chunk[] = $row;
            if (count($chunk) === 1000) {
                PlaceName::query()->insert($chunk);
                $count += 1000;
                $chunk = [];
            }
        }
        PlaceName::query()->insert($chunk);

        return $count + count($chunk);
    }
}
