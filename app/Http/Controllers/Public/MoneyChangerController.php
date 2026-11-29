<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MoneyChangerDetail;
use App\Models\ProviderExchangeRate;
use App\Models\Service;

class MoneyChangerController extends Controller
{
    public function show($slug)
    {
        $service = Service::with(['provider'])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->whereHas('category', fn($q) => $q->where('slug', 'money-changer'))
            ->firstOrFail();

        $provider = $service->provider;
        abort_unless($provider, 404, 'Provider not found.');

        $detail = MoneyChangerDetail::where('service_id', $service->id)->first();

        $rates = ProviderExchangeRate::where('provider_id', $provider->id)
            ->where('is_active', true)
            ->orderBy('currency_code')
            ->get();

        $lastUpdated = $rates->max('effective_date') ?? $rates->max('updated_at');

        return view('public.money-changer.show', compact('service', 'provider', 'detail', 'rates', 'lastUpdated'));
    }
}