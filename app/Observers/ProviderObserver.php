<?php

namespace App\Observers;

use App\Models\Provider;
use App\Models\Service;
use Illuminate\Support\Str;

class ProviderObserver
{
    /**
     * जब नयाँ Provider register हुन्छ, Explore मा देखिने "listing" आफैं बनाऊ।
     * (Restaurant, Hotel, Trekking, Tour, Transport, Guide, Art Craft, Money Changer, etc.)
     */
    public function created(Provider $provider): void
    {
        // Explore मा देखिने categories (Shop/Rental/Wholesale बाहेक — ती products छन्)
        $exploreCategories = [
            'trekking', 'tour', 'hotel', 'lodge', 'resort', 'homestay',
            'restaurant', 'transport', 'guide', 'individual',
            'art-craft', 'money-changer',
        ];

        foreach ($provider->types as $type) {
            if (!in_array($type->slug, $exploreCategories)) {
                continue;
            }

            // Duplicate बाट बचाउन
            if ($provider->services()->where('service_category_id', $type->id)->exists()) {
                continue;
            }

            Service::create([
                'provider_id'         => $provider->id,
                'service_category_id' => $type->id,
                'name'                => $provider->name,
                'slug'                => Str::slug($provider->name) . '-' . Str::random(6),
                'description'         => $provider->description ?? ('Explore services offered by ' . $provider->name . '.'),
                'price'               => 0,
                'currency'            => 'NPR',
                'status'              => 'active',
            ]);
        }
    }
}