<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubscriptionCreatedNotification extends Notification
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
        $plan = $this->subscription->plan;

        return [
            'type'            => 'subscription_created',
            'title'           => 'Subscription ' . ucfirst($this->subscription->status ?? 'created'),
            'message'         => ($provider->name ?? 'Provider') . ' subscribed to ' . ($plan->name ?? 'a plan') . ' plan',
            'url'             => url('/admin/subscriptions/' . $this->subscription->id),
            'subscription_id' => $this->subscription->id,
        ];
    }
}