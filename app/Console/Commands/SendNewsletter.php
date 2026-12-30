<?php

namespace App\Console\Commands;

use App\Models\NewsletterSubscription;
use App\Notifications\NewsletterDigest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Sends the newsletter to every confirmed address it is due for (daily, or
 * a week after the last one): the offers published since then that match its
 * choice - nothing without new offers. Unconfirmed addresses are deleted
 * after NewsletterSubscription::CONFIRMATION_DAYS.
 */
#[Signature('newsletter:send')]
#[Description('Send the newsletter with the new job offers to the subscribers it is due for')]
class SendNewsletter extends Command
{
    public function handle(): int
    {
        $today = today();

        $deleted = NewsletterSubscription::whereNull('confirmed_at')
            ->where('created_at', '<', now()->subDays(NewsletterSubscription::CONFIRMATION_DAYS))
            ->delete();

        $sent = 0;
        $failed = 0;

        NewsletterSubscription::confirmed()->orderBy('id')->each(function (NewsletterSubscription $subscription) use ($today, &$sent, &$failed): void {
            if (! $subscription->isDue($today)) {
                return;
            }

            $jobOffers = $subscription->newOffers($today);

            if ($jobOffers->isNotEmpty()) {
                try {
                    Notification::route('mail', $subscription->email)
                        ->notify((new NewsletterDigest($subscription, $jobOffers))->locale($subscription->locale));
                    $sent++;
                } catch (Throwable $exception) {
                    // the others still get theirs, this one again next time
                    report($exception);
                    $failed++;

                    return;
                }
            }

            $subscription->forceFill(['sent_until' => $today])->save();
        });

        $this->info("Newsletter sent: {$sent}, failed: {$failed}, unconfirmed deleted: {$deleted}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
