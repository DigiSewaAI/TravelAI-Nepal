<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubscriptionExpiredNotification extends Notification
{
    use Queueable;

    public function __construct(public Subscription $subscription) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $provider = $this->subscription->provider;

        return [
            'type'            => 'subscription_expired',
            'title'           => 'Subscription Expired',
            'message'         => ($provider->name ?? 'Provider') . "'s subscription has expired",
            'url'             => url('/admin/subscriptions/' . $this->subscription->id),
            'subscription_id' => $this->subscription->id,
        ];
    }
}