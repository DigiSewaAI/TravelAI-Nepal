<?php

namespace App\Console\Commands;

use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BackfillServiceListings extends Command
{
    protected $signature = 'services:backfill';
    protected $description = 'Create missing Service listings for all active providers';

    private array $slugMap = [
        'trekking-agency'    => 'trekking',
        'tour-agency'        => 'tour',
        'activity-provider'  => 'activity',
        'local-experience'   => 'experience',
        'rental-provider'    => 'rental',
        'shop-owner'         => 'shop',
        'transport-provider' => 'transport',
        'wholesale-provider' => 'wholesale',
        'hotel'              => 'hotel',
        'restaurant'         => 'restaurant',
        'guide'              => 'guide',
        'art-craft'          => 'art-craft',
        'money-changer'      => 'money-changer',
    ];

    public function handle()
    {
        $this->info('Creating missing Service listings...');
        $created = 0; $skipped = 0; $noCat = 0;

        foreach (Provider::where('is_active', true)->get() as $provider) {
            if ($provider->types->isEmpty()) continue;

            foreach ($provider->types as $type) {
                $categorySlug = $this->slugMap[$type->slug] ?? null;
                if (!$categorySlug) { $noCat++; continue; }

                $category = ServiceCategory::where('slug', $categorySlug)->first();
                if (!$category) { $noCat++; continue; }

                if ($provider->services()->where('service_category_id', $category->id)->exists()) {
                    $skipped++;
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

                $this->line("✅ {$provider->name} → {$categorySlug}");
                $created++;
            }
        }

        $this->newLine();
        $this->info("Created: {$created} | Skipped: {$skipped} | No category: {$noCat}");
    }
}