<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\AdPayment;
use App\Services\AdService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdController extends Controller
{
    /**
     * Resolve vertical-specific layout based on provider type.
     */
    private function getProviderLayout($provider): string
    {
        $map = [
            'restaurant'         => 'layouts.provider-restaurant',
            'hotel'              => 'layouts.provider-hotel',
            'resort'             => 'layouts.provider-hotel',
            'lodge'              => 'layouts.provider-hotel',
            'homestay'           => 'layouts.provider-hotel',
            'transport-provider' => 'layouts.provider-transport',
            'shop-owner'         => 'layouts.provider-inventory',
            'rental-provider'    => 'layouts.provider-inventory',
            'wholesale-provider' => 'layouts.provider-inventory',
            'art-craft'          => 'layouts.provider-art-craft',
            'guide'              => 'layouts.provider-individual',
            'porter'             => 'layouts.provider-individual',
            'photographer'       => 'layouts.provider-individual',
            'money-changer'      => 'layouts.provider-money-changer',
            'rescue-service'     => 'layouts.provider-rescue',
        ];
        return $map[$provider?->types->first()?->slug] ?? 'layouts.provider';
    }
    public function __construct(private AdService $adService) {}

    private function getProvider()
    {
        $user = Auth::user();
        $provider = $user->provider ?? \App\Models\Provider::where('user_id', $user->id)->first();
        if (!$provider) abort(403, 'Provider profile not found.');
        return $provider;
    }

    /**
     * My Ads — list of all ads this provider has submitted.
     */
    public function index()
    {
        $provider = $this->getProvider();

        $ads = Ad::where('provider_id', $provider->id)
            ->with('payments')
            ->latest()
            ->paginate(15);

        $stats = [
            'active'   => Ad::where('provider_id', $provider->id)->where('status', 'active')->count(),
            'pending'  => Ad::where('provider_id', $provider->id)->whereIn('status', ['payment_pending', 'pending_review'])->count(),
            'rejected' => Ad::where('provider_id', $provider->id)->where('status', 'rejected')->count(),
            'expired'  => Ad::where('provider_id', $provider->id)->where('status', 'expired')->count(),
        ];

        $provider_layout = $this->getProviderLayout($provider);
return view(($provider_layout === 'layouts.provider') ? 'provider.ads.index' : 'provider.ads.index-premium', compact('ads', 'stats', 'provider_layout'));
    }

    /**
     * Buy Ad form.
     */
    public function create()
    {
        $pricing = Ad::PRICING;
        $provider = Auth::user()->getCurrentProvider();
        $provider_layout = $this->getProviderLayout($provider);
        $isRescue = $provider->types->first()?->slug === 'rescue-service'; // 🆕
        return view(($provider_layout === 'layouts.provider') ? 'provider.ads.create' : 'provider.ads.create-premium', compact('pricing', 'provider_layout', 'isRescue'));
    }

    /**
     * Store new ad + payment proof.
     */
    public function store(Request $request)
    {
        $provider = $this->getProvider();

        $validated = $request->validate([
            'title'              => 'required|string|max:150',
            'description'        => 'nullable|string|max:500',
            'image'              => 'required|image|max:3072', // 3MB
            'video'              => 'nullable|file|mimes:mp4|max:20480', // 🆕 20MB Max
            'link_url'           => 'required|string|max:500',
            'link_target'        => 'in:_blank,_self',
            'cta_text'           => 'nullable|string|max:50',
            'duration_days'      => 'required|integer|in:7,15,30',
            'target_destination' => 'nullable|string|max:100',
            'target_category_id' => 'nullable|integer|exists:service_categories,id',
            'payment_method'     => 'required|string|max:50',
            'payment_reference'  => 'nullable|string|max:100',
            'payment_proof'      => 'required|image|max:3072',
        ]);

        $price = Ad::calculatePrice((int) $validated['duration_days']);
        if ($price === 0) {
            return back()->withErrors(['duration_days' => 'Invalid duration.'])->withInput();
        }

        $imagePath = $request->file('image')->store('ads/images', 'public');
        $proofPath = $request->file('payment_proof')->store('ads/proofs', 'public');

        // 🆕 Video upload (Rescue Only)
        $videoPath = null;
        $adType = 'image';
        if ($request->hasFile('video') && $provider->types->first()?->slug === 'rescue-service') {
            $videoPath = $request->file('video')->store('ads/videos', 'public');
            $adType = 'video';
        }

        $ad = Ad::create([
            'provider_id'         => $provider->id,
            'title'               => $validated['title'],
            'description'         => $validated['description'] ?? null,
            'image_path'          => $imagePath,
            'type'                => $adType,        // 🆕
            'video_path'          => $videoPath,     // 🆕
            'link_url'            => $validated['link_url'],
            'link_target'         => $validated['link_target'] ?? '_blank',
            'cta_text'            => $validated['cta_text'] ?? 'Learn More',
            'duration_days'       => $validated['duration_days'],
            'price_paid'          => $price,
            'payment_status'      => 'pending',
            'payment_proof_path'  => $proofPath,
            'payment_submitted_at' => now(),
            'status'              => 'pending_review',
            'target_destination'  => $validated['target_destination'] ?? null,
            'target_category_id'  => $validated['target_category_id'] ?? null,
            'placement'           => 'dashboard_featured',
        ]);

        AdPayment::create([
            'ad_id'             => $ad->id,
            'provider_id'       => $provider->id,
            'amount'            => $price,
            'currency'          => 'NPR',
            'payment_method'    => $validated['payment_method'],
            'payment_reference' => $validated['payment_reference'] ?? null,
            'proof_path'        => $proofPath,
            'status'            => 'pending',
        ]);

        // 🆕 Notify admins (preference-aware)
        \App\Services\NotificationPreferenceService::alertAdmins(
            'advertisement',
            'New Advertisement Submitted',
            $provider->name . ' submitted "' . $ad->title . '" for review',
            url('/admin/ads/' . $ad->id)
        );

        return redirect()
            ->route('provider.ads.show', $ad)
            ->with('success', __('messages.ads_created_success'));
    }

    /**
     * Ad detail + stats.
     */
    public function show(Ad $ad)
    {
        $provider = $this->getProvider();
        if ($ad->provider_id !== $provider->id) abort(403);

        $ad->load(['payments', 'verifiedBy']);

        $provider_layout = $this->getProviderLayout($provider);
return view(($provider_layout === 'layouts.provider') ? 'provider.ads.show' : 'provider.ads.show-premium', compact('ad', 'provider_layout'));
    }
}