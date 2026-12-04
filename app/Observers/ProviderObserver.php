<?php

namespace App\Observers;

use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProviderObserver
{
    /**
     * ProviderType.slug → ServiceCategory.slug mapping
     * (केही slugs फरक छन्, केही same)
     */
    private array $slugMap = [
        'trekking-agency'    => 'trekking',
        'tour-agency'        => 'tour',
        'activity-provider'  => 'activity',
        'local-experience'   => 'experience',
        'rental-provider'    => 'rental',
        'shop-owner'         => 'shop',
        'transport-provider' => 'transport',
        'wholesale-provider' => 'wholesale',
        // Same slugs — direct match
        'hotel'              => 'hotel',
        'restaurant'         => 'restaurant',
        'guide'              => 'guide',
        'art-craft'          => 'art-craft',
        'money-changer'      => 'money-changer',
        // 'photographer', 'porter', 'rescue-service' → कुनै service category छैन
    ];

    public function created(Provider $provider): void
    {
        foreach ($provider->types as $type) {
            $categorySlug = $this->slugMap[$type->slug] ?? null;

            if (!$categorySlug) {
                continue; // Skip — यो vertical Explore मा देखिँदैन
            }

            $category = ServiceCategory::where('slug', $categorySlug)->first();

            if (!$category) {
                Log::warning("ProviderObserver: No ServiceCategory for slug '{$categorySlug}' (mapped from '{$type->slug}', provider {$provider->id})");
                continue;
            }

            if ($provider->services()->where('service_category_id', $category->id)->exists()) {
                continue;
            }

            Service::create([
                'provider_id'         => $provider->id,
                'service_category_id' => $category->id,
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