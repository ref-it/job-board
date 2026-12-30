<div>
    <flux:sidebar.item icon="briefcase-business" wire:navigate href="{{ route('admin.jobs') }}" :current="$current" :badge="$pending ?: null" :aria-label="$pending ? __('messages.job_offers').' '.trans_choice('messages.pending_count', $pending, ['count' => $pending]) : null">
        {{ __('messages.job_offers') }}
    </flux:sidebar.item>
</div>
