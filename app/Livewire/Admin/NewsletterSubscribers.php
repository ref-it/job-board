<?php

namespace App\Livewire\Admin;

use App\Models\NewsletterSubscription;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The addresses the newsletter goes to, which administrators can delete
 */
class NewsletterSubscribers extends Component
{
    use WithPagination;

    public const string STATUS_CONFIRMED = 'confirmed';

    public const string STATUS_UNCONFIRMED = 'unconfirmed';

    /**
     * One of the STATUS_* or "all"
     */
    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: '')]
    public string $search = '';

    /**
     * The address about to be deleted
     */
    public ?int $deleting = null;

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->deleting = NewsletterSubscription::findOrFail($id)->id;
        Flux::modal('delete-subscriber')->show();
    }

    public function delete(): void
    {
        $subscription = NewsletterSubscription::findOrFail($this->deleting);
        $subscription->delete();

        $this->deleting = null;
        Flux::modal('delete-subscriber')->close();
        Flux::toast(variant: 'success', text: __('messages.subscriber_deleted', ['email' => $subscription->email]));
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.newsletter-subscribers', [
            'subscriptions' => NewsletterSubscription::query()
                ->when($this->status === self::STATUS_CONFIRMED, fn ($query) => $query->whereNotNull('confirmed_at'))
                ->when($this->status === self::STATUS_UNCONFIRMED, fn ($query) => $query->whereNull('confirmed_at'))
                ->when($search !== '', fn ($query) => $query->whereLike('email', '%'.$search.'%'))
                ->orderBy('email')
                ->orderBy('id')
                ->paginate(25),
            'counts' => [
                'all' => NewsletterSubscription::count(),
                self::STATUS_CONFIRMED => NewsletterSubscription::whereNotNull('confirmed_at')->count(),
                self::STATUS_UNCONFIRMED => NewsletterSubscription::whereNull('confirmed_at')->count(),
            ],
            'deletingSubscription' => $this->deleting !== null ? NewsletterSubscription::find($this->deleting) : null,
        ])->title(__('messages.newsletter_subscribers'));
    }
}
