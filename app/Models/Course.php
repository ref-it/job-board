<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedTitle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A degree programme
 */
#[Fillable(['title'])]
#[WithoutTimestamps]
class Course extends Model
{
    use HasTranslatedTitle;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
        ];
    }

    /**
     * All of them, sorted by title and keyed by id - read once per request
     *
     * @return Collection<int, Course>
     */
    public static function listed(): Collection
    {
        return once(fn (): Collection => self::all()
            ->sortBy(fn (Course $entry): string => mb_strtolower($entry->translatedTitle()))
            ->keyBy('id')
            ->toBase());
    }
}
