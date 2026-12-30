<?php

namespace App\Models;

use App\Support\Geocoder;
use Database\Factories\JobOfferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A job offer, submitted by an organisation and published once an
 * administrator approved it. Kept in the "jobs" table - the model is not
 * called "Job" so it is not mistaken for a queued job.
 */
#[Fillable([
    'title',
    'language',
    'description',
    'categories',
    'courses',
    'place',
    'remote',
    'link',
    'salary',
    'published_from',
    'published_until',
    'contact_person',
    'contact_email',
    'contact_phone',
    'contact_public',
])]
#[Table(name: 'jobs')]
class JobOffer extends Model
{
    /**
     * The radii (km) to choose around a place in the overview
     */
    public const array RADII = [10, 25, 50, 100];

    /** @use HasFactory<JobOfferFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_EXPIRED = 'expired';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'remote' => false,
        'contact_public' => false,
        'language' => 'de',
        'approved' => false,
        'featured' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'courses' => 'array',
            'remote' => 'boolean',
            'contact_public' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'approved' => 'boolean',
            'featured' => 'boolean',
            'published_from' => 'date',
            'published_until' => 'date',
            'approved_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /**
     * Identifies what is reviewed before the approval - the offer and the
     * company shown with it - to notice changes made in the meantime
     */
    public function reviewVersion(): string
    {
        return hash('sha256', json_encode([
            $this->only($this->getFillable()),
            $this->organization?->only(Organization::PUBLIC_FIELDS),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Publish the offer within its visibility period.
     */
    public function approve(Admin $admin): void
    {
        $this->forceFill(['approved' => true, 'approved_by' => $admin->id, 'approved_at' => today()])->save();
    }

    /**
     * Take the offer back from the public until it is approved again.
     */
    public function revokeApproval(): void
    {
        $this->forceFill(['approved' => false, 'approved_by' => null, 'approved_at' => null])->save();
    }

    /**
     * Offers in the given state, see status().
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, string $status): void
    {
        match ($status) {
            self::STATUS_PENDING => $query->where('approved', false),
            self::STATUS_SCHEDULED => $query->where('approved', true)->whereDate('published_from', '>', today())->whereDate('published_until', '>=', today()),
            self::STATUS_PUBLISHED => $query->published(),
            self::STATUS_EXPIRED => $query->where('approved', true)->whereDate('published_until', '<', today()),
            default => null,
        };
    }

    /**
     * The categories of the offer, by title
     *
     * @return Collection<int, Category>
     */
    public function categoryModels(): Collection
    {
        return Category::listed()->only($this->categories ?? [])->values();
    }

    /**
     * The degree programmes of the offer, by title
     *
     * @return Collection<int, Course>
     */
    public function courseModels(): Collection
    {
        return Course::listed()->only($this->courses ?? [])->values();
    }

    /**
     * Offers visitors see: approved and within their visibility period.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('approved', true)
            ->whereDate('published_from', '<=', today())
            ->whereDate('published_until', '>=', today());
    }

    /**
     * Published offers of organisations that are not blocked: what visitors see
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->published()
            ->whereDoesntHave('organization', fn (Builder $query) => $query->whereNotNull('blocked_at'));
    }

    /**
     * Offers in any of the given categories
     *
     * @param  Builder<static>  $query
     * @param  array<int|string>  $categories
     */
    #[Scope]
    protected function inCategories(Builder $query, array $categories): void
    {
        $this->containingAny($query, 'categories', $categories);
    }

    /**
     * Offers matching any of the given degree programmes
     *
     * @param  Builder<static>  $query
     * @param  array<int|string>  $courses
     */
    #[Scope]
    protected function forCourses(Builder $query, array $courses): void
    {
        $this->containingAny($query, 'courses', $courses);
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<int|string>  $ids
     */
    private function containingAny(Builder $query, string $column, array $ids): void
    {
        $query->where(function (Builder $query) use ($column, $ids): void {
            foreach ($ids as $id) {
                $query->orWhereJsonContains($column, (int) $id);
            }
        });
    }

    /**
     * The filters of the overview, shared by the start page and the feed:
     * search (title or company), categories and courses (ids, any of them
     * matches), organisations (ids), place, remote and languages (any of them).
     *
     * @param  Builder<static>  $query
     *                                  The place is searched by name, or with a radius (km) around it, see
     *                                  JobOffer::RADII - unless the place cannot be located.
     * @param  array{search?: string, categories?: array<int|string>, courses?: array<int|string>, organizations?: array<int|string>, place?: string, radius?: int, remote?: bool, languages?: array<string>}  $filters
     */
    #[Scope]
    protected function filtered(Builder $query, array $filters): void
    {
        $search = trim($filters['search'] ?? '');
        $place = trim($filters['place'] ?? '');
        $radius = (int) ($filters['radius'] ?? 0);
        $centre = $place !== '' && $radius > 0 ? Geocoder::locate($place) : null;

        $query
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('title', '%'.$search.'%')
                ->orWhereHas('organization', fn (Builder $query) => $query->whereLike('name', '%'.$search.'%'))))
            ->when(($filters['categories'] ?? []) !== [], fn (Builder $query) => $query->inCategories($filters['categories'] ?? []))
            ->when(($filters['courses'] ?? []) !== [], fn (Builder $query) => $query->forCourses($filters['courses'] ?? []))
            ->when(($filters['organizations'] ?? []) !== [], fn (Builder $query) => $query->whereIn('organization_id', array_map(intval(...), $filters['organizations'] ?? [])))
            ->when($centre, fn (Builder $query, array $centre) => $query->near($centre['latitude'], $centre['longitude'], $radius))
            ->when($place !== '' && $centre === null, fn (Builder $query) => $query->whereLike('place', '%'.$place.'%'))
            ->when($filters['remote'] ?? false, fn (Builder $query) => $query->where('remote', true))
            ->when(($filters['languages'] ?? []) !== [], fn (Builder $query) => $query->whereIn('language', $filters['languages'] ?? []));
    }

    /**
     * Offers within the radius (km) around the position, with their distance
     * (distance_squared, to sort by). Offers without position (e.g. remote only) are left out.
     *
     * An equirectangular approximation, plain arithmetic in SQL so it works
     * the same in MariaDB, PostgreSQL and SQLite: precise enough for the radii
     * of the overview.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function near(Builder $query, float $latitude, float $longitude, int $radius): void
    {
        $kilometresPerDegree = 111.32;
        $shrink = cos(deg2rad($latitude));
        $distance = '(((latitude - ?) * (latitude - ?)) + ((longitude - ?) * ? * (longitude - ?) * ?))';
        $bindings = [$latitude, $latitude, $longitude, $shrink, $longitude, $shrink];
        $degrees = $radius / $kilometresPerDegree;

        if ($query->getQuery()->columns === null) {
            $query->select($this->qualifyColumn('*'));
        }

        $query->whereNotNull('latitude')
            ->whereNotNull('longitude')
            // a box around the position first, then the circle
            ->whereBetween('latitude', [$latitude - $degrees, $latitude + $degrees])
            ->whereRaw($distance.' <= ?', [...$bindings, $degrees * $degrees])
            ->selectRaw($distance.' as distance_squared', $bindings);
    }

    /**
     * The distance in km found by JobOffer::near(), if searched that way
     */
    public function distance(): ?int
    {
        $squared = $this->getAttribute('distance_squared');

        return is_numeric($squared) ? (int) round(sqrt((float) $squared) * 111.32) : null;
    }

    /**
     * Whether visitors can see the offer.
     */
    public function isPublished(): bool
    {
        return $this->status() === self::STATUS_PUBLISHED;
    }

    /**
     * Where the job is, as [longitude, latitude] like MapLibre wants it
     *
     * @return array{0: float, 1: float}|null
     */
    public function coordinates(): ?array
    {
        return $this->latitude !== null && $this->longitude !== null ? [$this->longitude, $this->latitude] : null;
    }

    /**
     * Published, and not of a blocked organisation
     */
    public function isVisible(): bool
    {
        return $this->isPublished() && ! $this->organization?->isBlocked();
    }

    /**
     * The language the offer is written in, as in config('app.locales')
     *
     * @return array{name: string, flag: string}
     */
    public function languageDetails(): array
    {
        return config('app.locales')[$this->language] ?? config('app.locales')['de'];
    }

    /**
     * Where the offer stands: waiting for approval, approved but not yet
     * visible, visible, or past its visibility period.
     */
    public function status(): string
    {
        if (! $this->approved) {
            return self::STATUS_PENDING;
        }

        if ($this->published_until->endOfDay()->isPast()) {
            return self::STATUS_EXPIRED;
        }

        if ($this->published_from->isFuture()) {
            return self::STATUS_SCHEDULED;
        }

        return self::STATUS_PUBLISHED;
    }
}
