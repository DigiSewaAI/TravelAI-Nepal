<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;
use App\Models\Provider;
use App\Models\TrekDetail;
use App\Models\TourDetail;
use App\Models\HotelDetail;
use App\Models\ActivityDetail;
use App\Models\ExperienceDetail;
use App\Models\TransportDetail;
use App\Models\RestaurantDetail;
use App\Models\MoneyChangerDetail;
use App\Models\ArtCraftDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ServiceController extends Controller
{
    private function getProviderLayout($provider): string
    {
        if (!$provider) return 'layouts.provider';
        $slug = $provider->types->first()?->slug;
        $map = [
            'restaurant' => 'layouts.provider-restaurant',
            'hotel' => 'layouts.provider-hotel',
            'resort' => 'layouts.provider-hotel',
            'lodge' => 'layouts.provider-hotel',
            'homestay' => 'layouts.provider-hotel',
            'transport-provider' => 'layouts.provider-transport',
            'shop-owner' => 'layouts.provider-inventory',
            'rental-provider' => 'layouts.provider-inventory',
            'wholesale-provider' => 'layouts.provider-inventory',
            'art-craft' => 'layouts.provider-art-craft',
            'guide' => 'layouts.provider-individual',
            'porter' => 'layouts.provider-individual',
            'photographer' => 'layouts.provider-individual',
            'money-changer' => 'layouts.provider-money-changer',
            'rescue-service'     => 'layouts.provider-rescue',
        ];
        return $map[$slug] ?? 'layouts.provider';
    }

    use AuthorizesRequests;

        /**
     * Check if provider has reached their plan limit for given category.
     * Returns redirect if limit exceeded, null if OK.
     */
    private function checkPlanLimit($provider, string $limitKey, string $modelClass, string $countType)
    {
        // Get limit from accessor (e.g., 'max_treks' → $provider->max_treks)
        $limit = $provider->{$limitKey} ?? -1;

        // -1 = unlimited
        if ($limit < 0) {
            return null;
        }

        // Map countType to category slugs (support both legacy 'trek' and 'trekking')
        $categorySlugMap = [
            'treks'  => ['trek', 'trekking'],
            'hotels' => ['hotel', 'resort', 'lodge', 'homestay'],
        ];
        $slugs = $categorySlugMap[$countType] ?? [$countType];

        // Count provider's existing services in this category
        $currentCount = $provider->services()
            ->whereHas('category', function ($q) use ($slugs) {
                $q->whereIn('slug', $slugs);
            })
            ->count();

        // Exceeded?
        if ($currentCount >= $limit) {
            return back()->withErrors([
                'plan_limit' => "You have reached your plan limit of {$limit} {$countType}. Please upgrade your plan to add more.",
            ])->withInput();
        }

        return null;
    }

    public function index()
    {
        $provider_layout = $this->getProviderLayout(Auth::user()->getCurrentProvider());

        $provider = Auth::user()->getCurrentProvider();
        $services = $provider
            ? $provider->services()->withCount('itineraryDays')->get()
            : collect();
        return view('provider.services.index', compact('services', 'provider_layout'));
    }

    public function create()
    {
        $provider_layout = $this->getProviderLayout(Auth::user()->getCurrentProvider());

        $provider = Auth::user()->getCurrentProvider();
        $providerType = $provider?->types()->first();

        // DYNAMIC-UI: Product Provider (Wholesale, Shop, Rental) लाई Service बनाउन नदिने
        $productSlugs = ['shop-owner', 'rental-provider', 'wholesale-provider'];
        if ($providerType && in_array($providerType->slug, $productSlugs)) {
            return redirect()->route('provider.products.create')
                ->with('info', 'Please create a Product instead of a Service.');
        }
    // 🆕 Individual Provider (Guide, Porter, Photographer) → Individual dashboard प्रयोग गर्ने
    $individualSlugs = ['guide', 'porter', 'photographer'];
    if ($providerType && in_array($providerType->slug, $individualSlugs)) {
        return redirect()->route('provider.individual.dashboard')
            ->with('info', 'Individual providers manage bookings via their Individual dashboard, not Services.');
    }
        // 🆕 Rescue Provider → Rescue dashboard प्रयोग गर्ने (Service बनाउँदैनन्)
    if ($providerType && $providerType->slug === 'rescue-service') {
        return redirect()->route('provider.rescue.dashboard')
            ->with('info', 'Rescue providers manage operations via their Rescue dashboard, not Services.');
    }
        // Product Category (shop, rental, wholesale) लाई Service को फर्मबाट हटाउने
        $productCategorySlugs = ['shop', 'rental', 'wholesale'];

        if ($providerType && $providerType->serviceCategories->isNotEmpty()) {
            $allowedCategories = $providerType->serviceCategories->reject(function ($cat) use ($productCategorySlugs) {
                return in_array($cat->slug, $productCategorySlugs);
            });
        } else {
            $allowedCategories = ServiceCategory::whereNotIn('slug', $productCategorySlugs)->get();
        }

        // 🆕 FIX: Always include trek category (production uses 'trek', some installs use 'trekking')
        $trekCat = ServiceCategory::whereIn('slug', ['trek', 'trekking'])->first();
        if ($trekCat && !$allowedCategories->contains('id', $trekCat->id)) {
            $allowedCategories->push($trekCat);
        }

        $categories = $allowedCategories;

        $locations = Location::whereNotNull('city')->where('city', '!=', '')->orderBy('city')->get(['id', 'city']);
        return view('provider.services.create', compact('categories', 'allowedCategories', 'providerType', 'locations', 'provider_layout'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Service::class);

        $provider = Auth::user()->getCurrentProvider();

        if (!$provider) {
            abort(403, 'No provider found.');
        }

        // Pricing limits — check category-based
        $categoryId = $request->input('service_category_id');
        $category = $categoryId ? \App\Models\ServiceCategory::find($categoryId) : null;
        if ($category) {
            if (in_array($category->slug, ['trek', 'trekking'], true)) {
                if ($redirect = $this->checkPlanLimit($provider, 'max_treks', \App\Models\Service::class, 'treks')) {
                    return $redirect;
                }
            } elseif (in_array($category->slug, ['hotel', 'resort', 'lodge', 'homestay'])) {
                if ($redirect = $this->checkPlanLimit($provider, 'max_hotels', \App\Models\Service::class, 'hotels')) {
                    return $redirect;
                }
            }
        }

        // DYNAMIC-UI: Product Provider ले सिधै URL बाट पनि Service बनाउन नपाउने
        $providerTypeSlug = $provider->types()->first()?->slug;
        if (in_array($providerTypeSlug, ['shop-owner', 'rental-provider', 'wholesale-provider'])) {
            abort(403, 'Product providers cannot create services.');
        }
                // 🆕 Individual Provider (Guide, Porter, Photographer) — Service बनाउन नपाउने
        if (in_array($providerTypeSlug, ['guide', 'porter', 'photographer'])) {
            abort(403, 'Individual providers cannot create services. Use your Individual dashboard.');
        }
                // 🆕 Rescue Provider — Service बनाउन नपाउने
        if ($providerTypeSlug === 'rescue-service') {
            abort(403, 'Rescue providers cannot create services. Use your Rescue dashboard.');
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'service_category_id' => 'required|exists:service_categories,id',
            'price'               => 'nullable|numeric|min:0',
            'currency'            => 'required|in:USD,NPR',
            'description'         => 'nullable|string',
            'cover_image'         => 'nullable|image|max:2048',
            'status'              => 'nullable|in:active,inactive',
        ]);

        $providerType = $provider->types()->first();
        $allowedCategories = $providerType ? $providerType->serviceCategories : collect();
        $productCategorySlugs = ['shop', 'rental', 'wholesale'];

        if ($allowedCategories->isNotEmpty()) {
            $allowedIds = $allowedCategories->reject(function($cat) use ($productCategorySlugs) {
                return in_array($cat->slug, $productCategorySlugs);
            })->pluck('id')->all();

            if (!in_array((int) $validated['service_category_id'], $allowedIds, true)) {
                abort(403, __('messages.category_not_allowed'));
            }
        }

        $quickMax = $provider->max_listings;
        if ($quickMax !== -1 && $quickMax !== null) {
            $quickCount = Service::where('provider_id', $provider->id)
                ->where('status', 'active')
                ->count();

            if ($quickCount >= $quickMax) {
                return $this->limitReachedResponse($quickMax);
            }
        }

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('services', 'public');
            $validated['cover_image'] = $path;
        }

        $category = ServiceCategory::find($validated['service_category_id']);
        $slug     = $category ? $category->slug : '';
        $detailData = $this->validateDetailFields($request, $slug);

        $validated['provider_id'] = $provider->id;
        $validated['slug']        = Str::slug($validated['name']) . '-' . Str::random(6);
        $validated['status']      = $validated['status'] ?? 'active';

        $uploadedFile = $validated['cover_image'] ?? null;
        $limitReached = false;
        $effectiveMax = 0;

        try {
            DB::transaction(function () use ($provider, $validated, $slug, $detailData, &$limitReached, &$effectiveMax) {
                $lockedProvider = Provider::where('id', $provider->id)
                    ->lockForUpdate()
                    ->first();

                $max = $lockedProvider->max_listings;

                if ($max === -1 || $max === null) {
                    $max = PHP_INT_MAX;
                }

                $effectiveMax = $max;

                $activeCount = Service::where('provider_id', $lockedProvider->id)
                    ->where('status', 'active')
                    ->count();

                if ($activeCount >= $max) {
                    $limitReached = true;
                    return;
                }

                $service = Service::create($validated);
                $this->upsertDetailRecord($service, $slug, $detailData);
            });
        } catch (\Throwable $e) {
            if ($uploadedFile) {
                \Storage::disk('public')->delete($uploadedFile);
            }

            Log::error('Service creation failed', [
                'provider_id' => $provider->id,
                'error_class' => get_class($e),
            ]);

            return back()
                ->withErrors(['error' => 'Could not create service. Please try again.'])
                ->withInput();
        }

        if ($limitReached) {
            if ($uploadedFile) {
                \Storage::disk('public')->delete($uploadedFile);
            }

            return $this->limitReachedResponse($effectiveMax);
        }

        return redirect()
            ->route('provider.services.index')
            ->with('success', 'Service created successfully.');
    }

    private function validateDetailFields(Request $request, string $slug): array
    {
        return match ($slug) {
            'trek' => $request->validate([
                'duration_days' => 'required|integer|min:1',
                'difficulty'    => 'required|in:easy,moderate,hard',
                'max_pax'       => 'nullable|integer|min:1',
                'max_altitude'  => 'nullable|integer|min:0',
                'season'        => 'nullable|string|max:100',
            ]),
            'tour' => $request->validate([
                'duration_days' => 'required|integer|min:1',
                'max_pax'       => 'nullable|integer|min:1',
            ]),
            'hotel', 'resort', 'lodge', 'homestay' => $request->validate([
                'room_count'     => 'nullable|integer|min:0',
                'star_rating'    => 'nullable|integer|between:1,5',
                'amenities'      => 'nullable|string',
                'check_in_time'  => 'nullable|date_format:H:i',
                'check_out_time' => 'nullable|date_format:H:i',
            ]),
            'activity', 'experience' => $request->validate([
                'max_pax' => 'nullable|integer|min:1',
            ]),
            'transport' => $request->validate([
                'transport_type'    => 'required|in:bus,jeep,car,van,flight,heli',
                'from_location_id'  => 'required|exists:locations,id',
                'to_location_id'    => 'required|exists:locations,id',
                'departure_time'    => 'nullable|date_format:H:i,H:i:s',
                'duration_hours'    => 'required|numeric|min:0.25',
                'price_per_person'  => 'nullable|numeric|min:0',
                'price_per_vehicle' => 'nullable|numeric|min:0',
                'total_seats'       => 'required|integer|min:1',
                'private_shared'    => 'required|in:private,shared',
                'booking_type'      => 'nullable|in:instant,on-request',
                'ac_available'      => 'nullable|boolean',
                'driver_included'   => 'nullable|boolean',
                'fuel_included'     => 'nullable|boolean',
                'cancellation_policy' => 'nullable|string',
                'description'       => 'nullable|string',
            ]),

            // 🆕 Restaurant
            'restaurant' => $request->validate([
                'cuisine_type'     => 'nullable|string|max:100',
                'seating_capacity' => 'nullable|integer|min:0',
                'opening_hours'    => 'nullable|string|max:100',
                'menu_url'         => 'nullable|url|max:255',
            ]),

            // 🆕 Money Changer
            'money-changer' => $request->validate([
                'license_number'           => 'nullable|string|max:100',
                'exchange_rate_margin'     => 'nullable|numeric|min:0|max:100',
                'supported_currencies_str' => 'nullable|string|max:500',
            ]),

            // 🆕 Art / Craft
            'art-craft' => $request->validate([
                'craft_type'  => 'nullable|string|max:100',
                'materials'   => 'nullable|string|max:255',
                'artist_name' => 'nullable|string|max:100',
                'dimensions'  => 'nullable|string|max:100',
                'is_handmade' => 'nullable|boolean',
            ]),

            default => [],
        };
    }

    private function upsertDetailRecord(Service $service, string $slug, array $data): void
    {
        if (in_array($slug, ['hotel', 'resort', 'lodge', 'homestay'], true) && isset($data['amenities']) && is_string($data['amenities'])) {
            $data['amenities'] = array_values(array_filter(
                array_map('trim', explode(',', $data['amenities']))
            ));
        }

        if ($slug === 'transport') {
            $data['ac_available']    = !empty($data['ac_available']);
            $data['driver_included'] = !empty($data['driver_included']);
            $data['fuel_included']   = !empty($data['fuel_included']);
            if (isset($data['duration_hours'])) {
                $data['duration_minutes'] = (int) round($data['duration_hours'] * 60);
                unset($data['duration_hours']);
            }
        }

        // 🆕 Money Changer: supported_currencies_str (string) → supported_currencies (array)
        if ($slug === 'money-changer') {
            if (!empty($data['supported_currencies_str'])) {
                $data['supported_currencies'] = array_values(array_filter(
                    array_map('trim', explode(',', $data['supported_currencies_str']))
                ));
            }
            unset($data['supported_currencies_str']);
        }

        // 🆕 Art/Craft: is_handmade checkbox → boolean
        if ($slug === 'art-craft') {
            $data['is_handmade'] = !empty($data['is_handmade']);
        }

        match ($slug) {
            'trek'           => TrekDetail::updateOrCreate(['service_id' => $service->id], $data),
            'tour'           => TourDetail::updateOrCreate(['service_id' => $service->id], $data),
            'hotel', 'resort', 'lodge', 'homestay' => HotelDetail::updateOrCreate(['service_id' => $service->id], $data),
            'activity'       => ActivityDetail::updateOrCreate(['service_id' => $service->id], $data),
            'experience'     => ExperienceDetail::updateOrCreate(['service_id' => $service->id], $data),
            'transport'      => TransportDetail::updateOrCreate(['service_id' => $service->id], $data),
            'restaurant'     => RestaurantDetail::updateOrCreate(['service_id' => $service->id], $data),
            'money-changer'  => MoneyChangerDetail::updateOrCreate(['service_id' => $service->id], $data),
            'art-craft'      => ArtCraftDetail::updateOrCreate(['service_id' => $service->id], $data),
            default          => null,
        };
    }

    protected function limitReachedResponse(int $maxServices)
    {
        return back()
            ->withErrors([
                'limit' => "You have reached the maximum limit of {$maxServices} services for your current plan. Please <a href='" . route('provider.subscriptions.index') . "' class='text-blue-600 underline font-semibold hover:text-blue-800'>upgrade to the Professional or Business plan</a> to add more services."
            ])
            ->with('error', "Service limit reached! Max {$maxServices} services allowed.")
            ->withInput();
    }

    public function edit(Service $service)
    {
        $provider_layout = $this->getProviderLayout(Auth::user()->getCurrentProvider());

        $this->authorize('update', $service);

        $provider = Auth::user()->getCurrentProvider();
        $providerType = $provider?->types()->first();
        $productCategorySlugs = ['shop', 'rental', 'wholesale'];

        if ($providerType && $providerType->serviceCategories->isNotEmpty()) {
            $allowedCategories = $providerType->serviceCategories->reject(function ($cat) use ($productCategorySlugs) {
                return in_array($cat->slug, $productCategorySlugs);
            });
        } else {
            $allowedCategories = ServiceCategory::whereNotIn('slug', $productCategorySlugs)->get();
        }

        // 🆕 FIX: Always include trek category (production uses 'trek', some installs use 'trekking')
        $trekCat = ServiceCategory::whereIn('slug', ['trek', 'trekking'])->first();
        if ($trekCat && !$allowedCategories->contains('id', $trekCat->id)) {
            $allowedCategories->push($trekCat);
        }

        $categories = $allowedCategories;

        $allowedIds = $allowedCategories->pluck('id')->all();
        $isLegacy = !in_array((int) $service->service_category_id, $allowedIds, true);
        $currentCategory = ServiceCategory::find($service->service_category_id);

        $locations = Location::whereNotNull('city')->where('city', '!=', '')->orderBy('city')->get(['id', 'city']);

        return view('provider.services.edit', compact(
            'service', 'categories', 'allowedCategories', 'providerType',
            'isLegacy', 'currentCategory', 'locations', 'provider_layout'));
    }

    public function update(Request $request, Service $service)
    {
        $this->authorize('update', $service);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'service_category_id' => 'required|exists:service_categories,id',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'required|in:USD,NPR',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:2048',
            'status' => 'nullable|in:active,inactive',
        ]);

        $provider = Auth::user()->getCurrentProvider();
        $providerType = $provider?->types()->first();
        $productCategorySlugs = ['shop', 'rental', 'wholesale'];

        if ($providerType && $providerType->serviceCategories->isNotEmpty()) {
            $allowedIds = $providerType->serviceCategories->reject(function($cat) use ($productCategorySlugs) {
                return in_array($cat->slug, $productCategorySlugs);
            })->pluck('id')->all();

            // 🆕 FIX: Allow trek category (production 'trek', some installs 'trekking') as migration target
            $trekCat = ServiceCategory::whereIn('slug', ['trek', 'trekking'])->first();
            if ($trekCat && !in_array($trekCat->id, $allowedIds, true)) {
                $allowedIds[] = $trekCat->id;
            }

            $submittedId = (int) $validated['service_category_id'];

            if (!in_array($submittedId, $allowedIds, true)) {
                $isLegacyUnchanged = (int) $service->service_category_id === $submittedId;
                if (!$isLegacyUnchanged) {
                    abort(403, __('messages.category_not_allowed'));
                }
            }
        }

        $category   = ServiceCategory::find($validated['service_category_id']);
        $slug       = $category ? $category->slug : '';
        $detailData = $this->validateDetailFields($request, $slug);

        if ($request->hasFile('cover_image')) {
            if ($service->cover_image) {
                \Storage::disk('public')->delete($service->cover_image);
            }
            $path = $request->file('cover_image')->store('services', 'public');
            $validated['cover_image'] = $path;
        }

        $service->update($validated);
        $this->upsertDetailRecord($service, $slug, $detailData);

        return redirect()->route('provider.services.index')->with('success', 'Service updated successfully.');
    }

    public function destroy(Service $service)
    {
        $this->authorize('delete', $service);

        if ($service->cover_image) {
            \Storage::disk('public')->delete($service->cover_image);
        }

        $service->delete();

        return redirect()->route('provider.services.index')->with('success', 'Service deleted successfully.');
    }
}