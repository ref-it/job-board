<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class LanguageController extends Controller
{
    /**
     * Switch the language of the interface to one of config('app.locales').
     */
    public function __invoke(string $language): RedirectResponse
    {
        abort_unless(array_key_exists($language, config('app.locales')), 404);

        session()->put('language', $language);

        return back();
    }
}
