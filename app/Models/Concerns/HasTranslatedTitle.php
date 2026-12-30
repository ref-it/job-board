<?php

namespace App\Models\Concerns;

/**
 * A "title" column holding one title per language, e.g. {"de": "…", "en": "…"},
 * cast to an array by the model.
 */
trait HasTranslatedTitle
{
    /**
     * The title in the current language, falling back to the fallback
     * language and then to any title there is.
     */
    public function translatedTitle(): string
    {
        $titles = (array) $this->title;

        return (string) ($titles[app()->getLocale()]
            ?? $titles[config('app.fallback_locale')]
            ?? reset($titles)
            ?: '');
    }
}
