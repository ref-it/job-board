<?php

namespace App\Http\Controllers;

use App\Models\JobOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The published job offers as RSS 2.0 feed - filtered like the overview,
 * so any selection there can be subscribed to.
 */
class FeedController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validator = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:255'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer'],
            'courses' => ['nullable', 'array'],
            'courses.*' => ['integer'],
            'organizations' => ['nullable', 'array'],
            'organizations.*' => ['integer'],
            'place' => ['nullable', 'string', 'max:255'],
            'radius' => ['nullable', 'integer', Rule::in(JobOffer::RADII)],
            'remote' => ['nullable', 'boolean'],
            'languages' => ['nullable', 'array'],
            'languages.*' => ['string', Rule::in(array_keys(config('app.locales')))],
        ]);
        abort_if($validator->fails(), 400);
        $filters = $validator->validated();

        // the address alone decides about the language, as the feed is cached by it
        $languages = $filters['languages'] ?? [];
        app()->setLocale(count($languages) === 1 ? array_first($languages) : 'de');

        $jobOffers = JobOffer::visible()
            ->filtered(array_filter($filters))
            ->with('organization')
            ->orderByDesc('published_from')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()
            ->view('feed', [
                'jobOffers' => $jobOffers,
                'selfUrl' => $request->fullUrl(),
                'filtered' => array_filter($filters) !== [],
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=900');
    }
}
