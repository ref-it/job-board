<?php

namespace App\Support;

use App\Models\PlaceName;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The position of the place of a job offer or of a radius search: looked up
 * in the places of GeoNames kept in the own database (places:import), so
 * nothing is sent to others. Knows places and postal codes, but no streets.
 *
 * @phpstan-type Position array{latitude: float, longitude: float}
 */
class Geocoder
{
    private const float KILOMETRES_PER_DEGREE = 111.32;

    /**
     * How far (km) a place may be away from the postal code in front of it
     */
    private const int POSTAL_CODE_RADIUS = 30;

    /**
     * Words around the name of a place, e.g. "Raum Erfurt"
     */
    private const array FILLERS = ['raum', 'grossraum', 'region', 'umgebung', 'standort', 'stadt', 'naehe', 'nahe', 'bei', 'in', 'near', 'area', 'city', 'of', 'tu', 'uni', 'universitaet', 'campus'];

    /**
     * Too large for a position - and the names of villages far away, too
     */
    private const array REGIONS = [
        'deutschland', 'germany', 'oesterreich', 'austria', 'schweiz', 'switzerland', 'europa', 'europe',
        'baden wuerttemberg', 'bayern', 'bavaria', 'brandenburg', 'hessen', 'mecklenburg vorpommern', 'niedersachsen', 'nordrhein westfalen',
        'nrw', 'rheinland pfalz', 'saarland', 'sachsen', 'saxony', 'sachsen anhalt', 'schleswig holstein', 'thueringen', 'thuringia',
    ];

    /**
     * Whether there are places to look up
     */
    public static function isAvailable(): bool
    {
        return PlaceName::query()->exists();
    }

    /**
     * @return Position|null
     */
    public static function locate(string $place): ?array
    {
        $place = trim($place);
        if ($place === '' || mb_strlen($place) > 255) {
            return null;
        }

        $centre = ['latitude' => (float) config('jobs.map.latitude'), 'longitude' => (float) config('jobs.map.longitude')];

        // as it is: "Ilmenau", "Frankfurt (Oder)" or "98693"
        $position = self::best([self::key($place)], $centre);
        if ($position !== null) {
            return $position;
        }

        // the parts of an address or a list: "Ehrenbergstraße 29, 98693 Ilmenau", "Erfurt / Weimar"
        $names = self::parts($place);

        // a postal code tells places of the same name apart
        preg_match_all('/\b\d{4,5}\b/', $place, $matches);
        $postalCode = self::best($matches[0], $centre);
        if ($postalCode !== null) {
            return self::best($names, $postalCode, self::POSTAL_CODE_RADIUS) ?? $postalCode;
        }

        return self::best($names, $centre);
    }

    /**
     * A name as it is looked up: lower case letters and digits only, so
     * "Halle (Saale)" and "halle/saale" are the same
     */
    public static function key(string $name): string
    {
        $name = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], mb_strtolower($name));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($name))));
    }

    /**
     * @return list<string> keys
     */
    private static function parts(string $place): array
    {
        $parts = preg_split('#[,;/|()&+]|\s[-–—]\s|\s(?:und|oder|and|or)\s#iu', $place) ?: [];

        return array_values(collect($parts)
            ->take(10)
            ->map(function (string $part): string {
                $words = array_filter(
                    explode(' ', self::key($part)),
                    fn (string $word): bool => ! in_array($word, self::FILLERS, true) && preg_match('/^\d{4,5}$/', $word) !== 1,
                );

                return implode(' ', $words);
            })
            ->filter(fn (string $key): bool => $key !== '')
            ->unique()
            ->all());
    }

    /**
     * Of all places with one of the names the one most likely meant: large
     * ones rather than small ones, near ones rather than far ones.
     *
     * @param  array<string>  $keys
     * @param  Position  $centre
     * @param  int|null  $radius  km around the centre to stay within
     * @return Position|null
     */
    private static function best(array $keys, array $centre, ?int $radius = null): ?array
    {
        $keys = array_values(array_diff($keys, self::REGIONS));
        if ($keys === []) {
            return null;
        }

        /** @var Collection<int, PlaceName> $places */
        $places = PlaceName::query()->whereIn('name', $keys)->orderBy('id')->get()->toBase();

        $best = $places
            ->filter(fn (PlaceName $place): bool => $radius === null || self::distance($place, $centre) <= $radius)
            ->sortByDesc(fn (PlaceName $place): float => ($place->population + 1) / (self::distance($place, $centre) + 10))
            ->first();

        return $best === null ? null : ['latitude' => $best->latitude, 'longitude' => $best->longitude];
    }

    /**
     * In km, approximated like in JobOffer::near()
     *
     * @param  Position  $centre
     */
    private static function distance(PlaceName $place, array $centre): float
    {
        return self::KILOMETRES_PER_DEGREE * hypot(
            $place->latitude - $centre['latitude'],
            ($place->longitude - $centre['longitude']) * cos(deg2rad($centre['latitude'])),
        );
    }
}
