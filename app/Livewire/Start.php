<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\PageText;
use App\Support\Geocoder;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The start page: a short introduction and the published job offers.
 */
class Start extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** @var array<int, string> */
    #[Url(except: [])]
    public array $categories = [];

    /** @var array<int, string> */
    #[Url(except: [])]
    public array $courses = [];

    /** @var array<int, string> */
    #[Url(except: [])]
    public array $organizations = [];

    #[Url(except: '')]
    public string $place = '';

    /**
     * km around the place, one of JobOffer::RADII - 0 searches by name
     */
    #[Url(except: 0)]
    public int $radius = 0;

    #[Url(except: false)]
    public bool $remote = false;

    /**
     * One of self::SORTS - the distance with a radius search only, which is
     * chosen along with the radius
     */
    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public const array SORTS = ['newest', 'ending', 'title', 'title_desc', 'distance'];

    /**
     * Languages of the offers, empty for all of them
     *
     * @var array<int, string>
     */
    #[Url]
    public array $languages = [];

    public function mount(): void
    {
        // the offers in the language of the page, unless the URL says otherwise
        if (! request()->has('languages')) {
            $this->languages = [app()->getLocale()];
        }

        if (! request()->has('sort')) {
            $this->followRadius();
        }
    }

    /**
     * Back to the first page whenever a filter changes.
     */
    public function updated(string $property): void
    {
        if (in_array(str($property)->before('.')->toString(), ['search', 'categories', 'courses', 'organizations', 'place', 'radius', 'remote', 'languages', 'sort'], true)) {
            $this->resetPage();
        }

        if (in_array($property, ['place', 'radius'], true)) {
            $this->followRadius();
        }
    }

    /**
     * The filters are applied with the button only: the changed fields come
     * along with this call, updated() goes back to the first page.
     */
    public function applyFilters(): void
    {
        $this->resetPage();
    }

    public function removeOrganization(string $id): void
    {
        $this->organizations = array_values(array_diff($this->organizations, [$id]));
        $this->resetPage();
    }

    /**
     * The sort in effect: the chosen one if possible, the newest otherwise
     */
    private function sort(): string
    {
        $radiusSearch = ($this->filters()['radius'] ?? 0) > 0;

        return in_array($this->sort, self::SORTS, true) && ($this->sort !== 'distance' || $radiusSearch) ? $this->sort : 'newest';
    }

    /**
     * Nearest first when searching around a place, as long as the sort was
     * not chosen otherwise
     */
    private function followRadius(): void
    {
        $radiusSearch = ($this->filters()['radius'] ?? 0) > 0;

        if ($radiusSearch && $this->sort === 'newest') {
            $this->sort = 'distance';
        } elseif (! $radiusSearch && $this->sort === 'distance') {
            $this->sort = 'newest';
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'categories', 'courses', 'organizations', 'place', 'radius', 'remote', 'sort');
        $this->languages = [app()->getLocale()];
        $this->resetPage();
    }

    /**
     * The filters set, as in the URL
     *
     * @return array{search?: string, categories?: list<string>, courses?: list<string>, organizations?: list<string>, place?: string, radius?: int, remote?: bool, languages?: list<string>}
     */
    private function filters(): array
    {
        return array_filter([
            'search' => trim($this->search),
            'categories' => array_values($this->categories),
            'courses' => array_values($this->courses),
            'organizations' => array_values($this->organizations),
            'place' => trim($this->place),
            // only with a place, and one of the radii offered
            'radius' => trim($this->place) !== '' && in_array($this->radius, JobOffer::RADII, true) ? $this->radius : 0,
            'remote' => $this->remote,
            'languages' => array_values($this->languages),
        ]);
    }

    public function render(): View
    {
        $radiusSearch = ($this->filters()['radius'] ?? 0) > 0;
        $sort = $this->sort();

        $jobOffers = JobOffer::visible()
            ->filtered($this->filters())
            ->with('organization')
            ->when($sort === 'newest', fn ($query) => $query->orderByDesc('featured')->orderByDesc('published_from'))
            ->when($sort === 'ending', fn ($query) => $query->orderBy('published_until')->orderByDesc('published_from'))
            ->when($sort === 'title', fn ($query) => $query->orderBy('title'))
            ->when($sort === 'title_desc', fn ($query) => $query->orderByDesc('title'))
            // the distance comes with the radius search, see JobOffer::near()
            ->when($sort === 'distance', fn ($query) => $query->orderBy('distance_squared')->orderByDesc('published_from'))
            ->orderBy('id')
            ->paginate(20);

        // anything else than the default: the language of the page
        $filtered = array_diff_key($this->filters(), ['languages' => true]) !== []
            || array_values($this->languages) !== [app()->getLocale()];

        return view('livewire.start', [
            'notes' => PageText::html('start'),
            'moreOffers' => PageText::html('start_more'),
            'jobOffers' => $jobOffers,
            'categoryOptions' => Category::all()->sortBy(fn (Category $category): string => $category->translatedTitle()),
            'courseOptions' => Course::all()->sortBy(fn (Course $course): string => $course->translatedTitle()),
            'selectedOrganizations' => $this->organizations === [] ? collect() : Organization::whereIn('id', array_map(intval(...), $this->organizations))->orderBy('name')->get(['id', 'name']),
            'filtered' => $filtered,
            // whether other filters, the language included, would find offers
            'othersExist' => $jobOffers->isEmpty() && JobOffer::visible()->exists(),
            'languageOptions' => config('app.locales'),
            'radii' => JobOffer::RADII,
            // the radius needs the place on the map - searched by name otherwise
            'radiusSearch' => $radiusSearch,
            'sortOptions' => array_filter(self::SORTS, fn (string $option): bool => $option !== 'distance' || $radiusSearch),
            // the feed with the filters applied, the language included
            'feedUrl' => route('feed', $this->filters()),
            // the source of the places is named with them
            'placesAvailable' => Geocoder::isAvailable(),
            'placeNotFound' => ($this->filters()['radius'] ?? 0) > 0 && Geocoder::locate($this->place) === null,
        ])->title(__('messages.job_offers'));
    }
}
