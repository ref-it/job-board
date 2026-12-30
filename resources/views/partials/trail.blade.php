{{-- the trail of the current page; error pages show their error instead of the trail of the route --}}
@if (isset($errorTitle))
    @include('partials.breadcrumbs', ['breadcrumbs' => [(object) ['title' => $errorTitle, 'url' => null]]])
@elseif (Diglactic\Breadcrumbs\Breadcrumbs::exists())
    {{ Diglactic\Breadcrumbs\Breadcrumbs::render() }}
@endif
