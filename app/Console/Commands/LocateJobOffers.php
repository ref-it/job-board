<?php

namespace App\Console\Commands;

use App\Models\JobOffer;
use App\Support\Geocoder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Looks up the position for the map of offers saved before there was a map,
 * or whose place could not be found back then.
 */
#[Signature('jobs:locate {--all : Look up offers with a position again, too}')]
#[Description('Look up the positions of the places of job offers for the map')]
class LocateJobOffers extends Command
{
    public function handle(): int
    {
        if (! Geocoder::isAvailable()) {
            $this->error('There are no places to look up yet, import them with places:import.');

            return self::FAILURE;
        }

        $jobOffers = JobOffer::query()
            ->whereNotNull('place')
            ->where('place', '!=', '')
            ->unless($this->option('all'), fn ($query) => $query->where(fn (Builder $query) => $query->whereNull('latitude')->orWhereNull('longitude')))
            ->orderBy('id')
            ->get();

        $found = 0;
        foreach ($jobOffers as $jobOffer) {
            $place = (string) $jobOffer->place;
            $position = Geocoder::locate($place);
            if ($position !== null) {
                $jobOffer->forceFill($position)->saveQuietly();
                $found++;
                $this->line("#{$jobOffer->id} {$place}: {$position['latitude']}, {$position['longitude']}");
            } else {
                $this->warn("#{$jobOffer->id} {$place}: not found");
            }
        }

        $this->info("Located {$found} of {$jobOffers->count()} job offers.");

        return self::SUCCESS;
    }
}
