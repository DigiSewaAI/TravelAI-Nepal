<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    protected $fillable = ['user_id', 'category', 'in_app_enabled', 'email_enabled'];

    protected $casts = [
        'in_app_enabled' => 'boolean',
        'email_enabled' => 'boolean',
    ];

    /** Master list of notification categories — all wired in Chunk 2 */
    public const CATEGORIES = [
        'provider'              => 'New Provider Registration',
        'subscription'          => 'Subscription Created / Updated',
        'subscription_expiring' => 'Subscription Expiring (7 days before)',
        'subscription_expired'  => 'Subscription Expired',
        'claim'                 => 'Manual Claim Submitted',
        'advertisement'         => 'Advertisement Submitted',
        'verification'          => 'Verification Document Submitted',
        'sos_pending'           => 'SOS Alert Pending > 30 min',
        'review'                => 'New Review Submitted',
        'payment'               => 'Large / Manual Payment',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Returns ['provider_registered' => ['in_app' => true, 'email' => false], ...] */
    public static function getForUser(int $userId): array
    {
        $map = [];
        foreach (self::where('user_id', $userId)->get() as $p) {
            $map[$p->category] = [
                'in_app' => (bool) $p->in_app_enabled,
                'email'  => (bool) $p->email_enabled,
            ];
        }
        return $map;
    }
}