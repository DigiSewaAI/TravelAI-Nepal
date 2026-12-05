<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\MenuItem;
use App\Models\RestaurantTable;
use App\Models\RestaurantReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RestaurantController extends Controller
{
    public function show($slug)
    {
        $service = Service::with(['provider', 'category'])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $provider = $service->provider;

        $menuItems = MenuItem::where('provider_id', $service->provider_id)
            ->where('is_available', true)
            ->orderBy('category')
            ->get();

        $tables = RestaurantTable::where('provider_id', $service->provider_id)
            ->orderBy('table_number')
            ->get();

        $offers = \App\Models\ProviderOffer::where('provider_id', $service->provider_id)
            ->where('is_active', true)
            ->where('valid_until', '>=', now())
            ->orderBy('valid_until')
            ->get();

        return view('public.restaurant.show', compact('service', 'provider', 'menuItems', 'tables', 'offers'));
    }

    public function reserve(Request $request, $slug)
    {
        $service = Service::with('provider.user')->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'table_id' => 'required|exists:restaurant_tables,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'reservation_date' => 'required|date|after_or_equal:today',
            'reservation_time' => 'required',
            'guests' => 'required|integer|min:1|max:50',
            'special_requests' => 'nullable|string|max:1000',
        ]);

        $validated['provider_id'] = $service->provider_id;
        $validated['status'] = 'pending';

        $reservation = RestaurantReservation::create($validated);

        // 📧 1. Customer Email (no try/catch — यदि error आयो, थाहा होस्)
        if ($reservation->customer_email) {
            Mail::to($reservation->customer_email)
                ->send(new \App\Mail\ReservationCreatedMail($reservation));
        }

        // 📧 2. Provider Email
        $providerEmail = optional($service->provider)->contact_email;
        if ($providerEmail) {
            try {
                Mail::to($providerEmail)
                    ->send(new \App\Mail\ProviderReservationReceivedMail($reservation));
            } catch (\Throwable $e) {
                Log::warning('Provider reservation email failed', [
                    'id' => $reservation->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 🔔 3. Provider Bell Notification
        try {
            $providerUser = optional($service->provider)->user;
            if ($providerUser) {
                $providerUser->notify(new \App\Notifications\NewReservationNotification($reservation));
            }
        } catch (\Throwable $e) {
            Log::warning('Reservation provider notify failed', [
                'id' => $reservation->id,
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('success', 'Your table reservation request has been sent! The restaurant will confirm shortly.');
    }
}