<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubscriptionExpiringNotification extends Notification
{
    use Queueable;

    public function __construct(public Subscription $subscription, public int $daysLeft) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $provider = $this->subscription->provider;
        $endsAt = $this->subscription->ends_at ?? $this->subscription->current_period_end ?? null;

        return [
            'type'            => 'subscription_expiring',
            'title'           => 'Subscription Expiring in ' . $this->daysLeft . ' day' . ($this->daysLeft !== 1 ? 's' : ''),
            'message'         => ($provider->name ?? 'Provider') . "'s subscription ends on " . ($endsAt ? \Carbon\Carbon::parse($endsAt)->format('M d, Y') : 'soon'),
            'url'             => url('/admin/subscriptions/' . $this->subscription->id),
            'subscription_id' => $this->subscription->id,
            'days_left'       => $this->daysLeft,
        ];
    }
}