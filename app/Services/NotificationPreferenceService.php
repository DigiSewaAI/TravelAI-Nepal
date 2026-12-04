<?php

namespace App\Services;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationPreferenceService
{
    /**
     * Check if user should receive a notification for the given category.
     * Defaults to true if no preference row exists.
     */
    public static function shouldNotify(?User $user, string $category, string $channel = 'in_app'): bool
    {
        if (!$user) {
            return false;
        }

        $pref = NotificationPreference::where('user_id', $user->id)
            ->where('category', $category)
            ->first();

        if (!$pref) {
            return true;
        }

        return $channel === 'email' ? $pref->email_enabled : $pref->in_app_enabled;
    }

    /**
     * Get all admin users (role = admin or super_admin).
     * Falls back to empty collection if role column doesn't exist.
     */
    public static function getAdmins(): Collection
    {
        try {
            return User::whereIn('role', ['admin', 'super_admin'])->get();
        } catch (\Throwable $e) {
            \Log::warning('NotificationPreferenceService::getAdmins failed', ['error' => $e->getMessage()]);
            return collect();
        }
    }

    /**
     * Dispatch notification to ALL admins who have the category enabled.
     * Usage: NotificationPreferenceService::notifyAdmins('provider_registered', new XxxNotification($data))
     */
    public static function notifyAdmins(string $category, $notification): int
    {
        $count = 0;
        foreach (self::getAdmins() as $admin) {
            if (self::shouldNotify($admin, $category, 'in_app')) {
                try {
                    $admin->notify($notification);
                    $count++;
                } catch (\Throwable $e) {
                    \Log::warning('notifyAdmins failed', [
                        'category' => $category,
                        'admin_id' => $admin->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }
        return $count;
    }
        /**
     * ONE-LINE admin notification with preference check.
     * Usage: NotificationPreferenceService::alertAdmins('claim', 'New Claim', 'User X submitted', url('/admin/claims'));
     */
    public static function alertAdmins(string $category, string $title, string $message, ?string $url = null): void
    {
        try {
            $url = $url ?: url('/admin/dashboard');
            foreach (self::getAdmins() as $admin) {
                if (self::shouldNotify($admin, $category, 'in_app')) {
                    $admin->notify(new \App\Notifications\AdminAlertNotification(
                        $title,
                        $message,
                        $category,
                        $url
                    ));
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('alertAdmins failed', ['category' => $category, 'error' => $e->getMessage()]);
        }
    }
}