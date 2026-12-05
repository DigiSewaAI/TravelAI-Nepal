<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $admins = DB::table('users')
            ->whereIn('role', ['admin', 'super_admin'])
            ->pluck('id');

        // Critical categories — email ON by default
        $criticalEmail = ['sos_pending', 'payment', 'verification', 'subscription_expired', 'subscription_expiring'];

        $allCategories = ['provider', 'subscription', 'subscription_expiring', 'subscription_expired',
                          'claim', 'advertisement', 'verification', 'sos_pending', 'review', 'payment'];

        foreach ($admins as $adminId) {
            foreach ($allCategories as $category) {
                // Skip if already exists (preserve user's saved preferences)
                $exists = DB::table('notification_preferences')
                    ->where('user_id', $adminId)
                    ->where('category', $category)
                    ->exists();

                if (!$exists) {
                    DB::table('notification_preferences')->insert([
                        'user_id'        => $adminId,
                        'category'       => $category,
                        'in_app_enabled' => true,
                        'email_enabled'  => in_array($category, $criticalEmail, true),
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Data-only migration — no rollback needed
    }
};