<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionExpiringNotification;
use App\Notifications\SubscriptionExpiredNotification;
use App\Services\NotificationPreferenceService;
use Illuminate\Console\Command;

class CheckSubscriptionExpiry extends Command
{
    protected $signature = 'subscriptions:check-expiry';
    protected $description = 'Notify providers (and admins) about expiring/expired subscriptions';

    public function handle(): int
    {
        $expiringCount = 0;
        $expiredCount = 0;

        // 7-day reminder — only if not already sent
        $expiring = Subscription::where('status', 'active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [now(), now()->addDays(7)])
            ->whereNull('expiry_reminder_sent_at')
            ->with('provider.user', 'plan')
            ->get();

        foreach ($expiring as $sub) {
            $daysLeft = (int) now()->diffInDays($sub->end_date, false);
            $providerUser = $sub->provider->user ?? null;

            // Notify provider
            if ($providerUser) {
                try {
                    $providerUser->notify(new SubscriptionExpiringNotification($sub, $daysLeft));
                } catch (\Throwable $e) {
                    \Log::warning('Provider expiring notify failed', ['sub_id' => $sub->id, 'error' => $e->getMessage()]);
                }
            }

            // Notify admins (respect preferences)
            NotificationPreferenceService::alertAdmins(
                'subscription_expiring',
                'Subscription Expiring in ' . $daysLeft . ' days',
                ($sub->provider->name ?? 'Provider') . ' — ends ' . $sub->end_date->format('M d, Y'),
                url('/admin/subscriptions/' . $sub->id)
            );

            $sub->expiry_reminder_sent_at = now();
            $sub->save();
            $expiringCount++;
        }

        // Expired — mark as expired + notify
        $expired = Subscription::where('status', 'active')
            ->whereNotNull('end_date')
            ->where('end_date', '<', now())
            ->with('provider.user', 'plan')
            ->get();

        foreach ($expired as $sub) {
            $sub->status = 'expired';
            $sub->save();

            $providerUser = $sub->provider->user ?? null;
            if ($providerUser) {
                try {
                    $providerUser->notify(new SubscriptionExpiredNotification($sub));
                } catch (\Throwable $e) {
                    \Log::warning('Provider expired notify failed', ['sub_id' => $sub->id, 'error' => $e->getMessage()]);
                }
            }

            NotificationPreferenceService::alertAdmins(
                'subscription_expired',
                'Subscription Expired',
                ($sub->provider->name ?? 'Provider') . ' — expired ' . $sub->end_date->format('M d, Y'),
                url('/admin/subscriptions/' . $sub->id)
            );

            $expiredCount++;
        }

        $this->info("Expiring notifications: {$expiringCount} | Expired: {$expiredCount}");
        return Command::SUCCESS;
    }
}