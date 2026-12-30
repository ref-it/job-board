{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ config('app.name') }}{{ $filtered ? ' – '.__('messages.feed_selection') : '' }}</title>
        <link>{{ route('start') }}</link>
        <description>{{ __('messages.feed_description') }}</description>
        <language>{{ app()->getLocale() }}</language>
        <atom:link href="{{ $selfUrl }}" rel="self" type="application/rss+xml" />
        @if ($jobOffers->isNotEmpty())
            <lastBuildDate>{{ $jobOffers->max('published_from')->toRssString() }}</lastBuildDate>
        @endif
        @foreach ($jobOffers as $jobOffer)
            <item>
                <title>{{ $jobOffer->title }} – {{ $jobOffer->organization?->name }}</title>
                <link>{{ route('jobs.show', $jobOffer) }}</link>
                <guid isPermaLink="true">{{ route('jobs.show', $jobOffer) }}</guid>
                <pubDate>{{ $jobOffer->published_from->toRssString() }}</pubDate>
                @foreach ($jobOffer->categoryModels() as $category)
                    <category>{{ $category->translatedTitle() }}</category>
                @endforeach
                <description>{{ App\Support\RichText::clean($jobOffer->description) }}</description>
            </item>
        @endforeach
    </channel>
</rss>
