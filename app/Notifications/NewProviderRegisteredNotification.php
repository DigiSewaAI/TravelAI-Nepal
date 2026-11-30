<?php

namespace App\Notifications;

use App\Models\Provider;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewProviderRegisteredNotification extends Notification
{
    use Queueable;

    public function __construct(public Provider $provider) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'provider_registered',
            'title'      => 'New Provider Registered',
            'message'    => $this->provider->name . ' (' . ($this->provider->contact_email ?? 'no email') . ') just registered',
            'url'        => url('/admin/providers/' . $this->provider->id),
            'provider_id' => $this->provider->id,
        ];
    }
}