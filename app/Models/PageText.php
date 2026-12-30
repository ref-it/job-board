<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A text administrators edit with the rich text editor, in German and
 * English: the introduction on the start page and the legal pages.
 */
#[Fillable(['key', 'de', 'en', 'updated_by'])]
class PageText extends Model
{
    /**
     * start: the notes on the start page, start_more: further offers below them
     * (optional, without a text the box is left out)
     */
    public const array KEYS = ['start', 'start_more', 'imprint', 'privacy', 'accessibility'];

    public const array LOCALES = ['de', 'en'];

    /**
     * The text in the current language - or in German, if there is none -
     * cleaned for output.
     */
    public static function html(string $key): string
    {
        $text = self::firstWhere('key', $key);
        if ($text === null) {
            return '';
        }

        $locale = in_array(app()->getLocale(), self::LOCALES, true) ? app()->getLocale() : 'de';
        $content = $text->{$locale};
        if (RichText::text($content) === '') {
            $content = $text->de;
        }

        return RichText::clean($content);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }
}
