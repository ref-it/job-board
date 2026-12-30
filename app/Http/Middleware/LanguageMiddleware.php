<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LanguageMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $language = session('language');

        // German unless one of the languages of the job portal was chosen
        app()->setLocale(is_string($language) && array_key_exists($language, config('app.locales')) ? $language : 'de');

        return $next($request);
    }
}
