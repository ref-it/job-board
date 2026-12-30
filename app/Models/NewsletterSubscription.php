<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\NewsletterSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * An address the newsletter goes to: new offers in the chosen categories,
 * degree programmes and languages (none chosen: all of them), daily or weekly. Confirmed by
 * email first; the token in the links of the emails leads to the settings and
 * to unsubscribing, which deletes the address.
 *
 * @property list<int>|null $categories
 * @property list<int>|null $courses
 * @property list<string>|null $languages
 */
#[Fillable(['email', 'locale', 'frequency', 'categories', 'courses', 'languages'])]
class NewsletterSubscription extends Model
{
    /** @use HasFactory<NewsletterSubscriptionFactory> */
    use HasFactory;

    public const string DAILY = 'daily';

    public const string WEEKLY = 'weekly';

    public const array FREQUENCIES = [self::DAILY, self::WEEKLY];

    /**
     * Unconfirmed addresses are deleted after this many days
     */
    public const int CONFIRMATION_DAYS = 7;

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'courses' => 'array',
            'languages' => 'array',
            'confirmed_at' => 'datetime',
            'sent_until' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (NewsletterSubscription $subscription): void {
            $subscription->token ??= Str::random(64);
        });
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->whereNotNull('confirmed_at');
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    /**
     * From now on newly published offers are sent.
     */
    public function confirm(): void
    {
        if (! $this->isConfirmed()) {
            $this->forceFill(['confirmed_at' => now(), 'sent_until' => today()])->save();
        }
    }

    /**
     * Whether a newsletter is due today: every day, or a week after the last one
     */
    public function isDue(CarbonInterface $today): bool
    {
        if (! $this->isConfirmed() || $this->sent_until === null) {
            return false;
        }

        return $this->frequency === self::WEEKLY
            ? $this->sent_until->lte($today->copy()->subDays(7))
            : $this->sent_until->lt($today);
    }

    /**
     * The visible offers matching the choice that were published since the
     * last newsletter, up to yesterday - offers of today come with the next one.
     *
     * @return Collection<int, JobOffer>
     */
    public function newOffers(CarbonInterface $today): Collection
    {
        $since = $this->sent_until ?? $today;

        return JobOffer::visible()
            ->filtered(['categories' => $this->categories ?? [], 'courses' => $this->courses ?? [], 'languages' => $this->languages ?? []])
            ->where(fn (Builder $query) => $query
                ->whereDate('published_from', '>=', $since)
                ->orWhereDate('approved_at', '>=', $since))
            ->with('organization')
            ->orderByDesc('featured')
            ->orderByDesc('published_from')
            ->orderBy('id')
            ->get()
            // published on the later of both days
            ->filter(function (JobOffer $jobOffer) use ($since, $today): bool {
                $published = $jobOffer->approved_at !== null && $jobOffer->approved_at->gt($jobOffer->published_from)
                    ? $jobOffer->approved_at
                    : $jobOffer->published_from;

                return $published->gte($since->copy()->startOfDay()) && $published->lt($today->copy()->startOfDay());
            })
            ->values()
            ->toBase();
    }

    /**
     * The chosen categories and degree programmes by title, all of them if none
     *
     * @return array{categories: array<int, string>, courses: array<int, string>}
     */
    public function topics(): array
    {
        return [
            'categories' => Category::listed()->only($this->categories ?? [])->map(fn (Category $category): string => $category->translatedTitle())->values()->all(),
            'courses' => Course::listed()->only($this->courses ?? [])->map(fn (Course $course): string => $course->translatedTitle())->values()->all(),
        ];
    }
}
