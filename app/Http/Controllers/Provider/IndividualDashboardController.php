<?php
namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Services\IndividualAiService;
use App\Models\IndividualBooking;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IndividualDashboardController extends Controller
{

    use \App\Traits\EnforcesPlanLimits;

    public function __construct(protected IndividualAiService $individualAi) {}

    public function index()
    {
        $provider = Auth::user()->getCurrentProvider();
        if (!$provider || $provider->types->whereIn('slug', ['guide', 'porter', 'photographer'])->isEmpty()) {
            $provider = null;
        }

        abort_unless($provider, 403, 'Individual provider profile not found.');

        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        // KPIs
        $totalEarnings = (float) IndividualBooking::where('provider_id', $provider->id)
            ->whereIn('status', ['completed', 'confirmed'])
            ->where('created_at', '>=', $monthStart)
            ->sum('amount');

        $bookingsThisMonth = IndividualBooking::where('provider_id', $provider->id)
            ->where('created_at', '>=', $monthStart)->count();

        $profileViews = $provider->profile_views ?? 0;

        // Average Rating (Hardcoded for Phase 1, as reviews table uses service_id)
        $avgRating = 4.9;
        $reviewCount = \App\Models\Review::whereHas('service', function($q) use ($provider) {
            $q->where('provider_id', $provider->id);
        })->count();

        // Chart (Last 7 days earnings)
        $days = collect(range(6, 0))->map(fn($d) => now()->subDays($d)->format('Y-m-d'));

        $chartRaw = IndividualBooking::where('provider_id', $provider->id)
            ->whereIn('status', ['completed', 'confirmed'])
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as d, SUM(amount) as v')
            ->groupBy('d')->pluck('v', 'd');

        $chartData = [];
        foreach ($days as $date) {
            $chartData[] = [
                'day' => \Carbon\Carbon::parse($date)->format('D'),
                'v' => (float) ($chartRaw[$date] ?? 0),
            ];
        }

        // Calendar & Upcoming Assignments
        $assignments = IndividualBooking::where('provider_id', $provider->id)
            ->where('start_date', '>=', now()->subMonth())
            ->orderBy('start_date')
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'type' => $b->service_type,
                'title' => $b->title,
                'client' => $b->client_name,
                'pax' => $b->pax,
                'duration' => $b->duration,
                'amount' => (float) $b->amount,
                'status' => $b->status,
                'dateKey' => $b->start_date->format('Y-m-d'),
                'dateStr' => $b->start_date->format('M d, Y'),
            ]);

                $topServiceTypes = IndividualBooking::where('provider_id', $provider->id)

                    ->whereIn('status', ['completed', 'confirmed'])

                    ->selectRaw('service_type, SUM(amount) as total_earnings, COUNT(*) as booking_count')

                    ->groupBy('service_type')

                    ->orderByDesc('total_earnings')

                    ->limit(5)

                    ->get();


        return view('provider.individual.dashboard', compact('provider', 'totalEarnings', 'bookingsThisMonth', 'profileViews',
            'avgRating', 'reviewCount', 'chartData', 'assignments', 'topServiceTypes'));
    }

    public function updateBookingStatus(Request $request, IndividualBooking $booking)
    {
        $provider = Provider::where('user_id', Auth::id())->first();
        abort_unless($provider && $booking->provider_id === $provider->id, 403);

        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,completed',
        ]);

        $booking->status = $validated['status'];
        $booking->save();

        return response()->json(['success' => true, 'status' => $booking->status]);
    }

        public function confirmBooking(Request $request, IndividualBooking $booking)
    {
        $provider = Auth::user()->getCurrentProvider();
        abort_unless($provider && (int)$booking->provider_id === (int)$provider->id, 403);

        if ($booking->status !== 'pending') {
            return back()->with('error', 'Only pending bookings can be confirmed.');
        }

        $booking->status = 'confirmed';
        $booking->confirmed_at = now();
        $booking->save();
        $booking->load('provider');

        if (!empty($booking->customer_email)) {
            try {
                \Mail::to($booking->customer_email)->queue(new \App\Mail\IndividualBookingConfirmedMail($booking));
            } catch (\Throwable $e) {
                \Log::warning('Individual confirmed mail failed', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('success', 'Booking confirmed. Email sent to customer.');
    }

    public function completeBooking(Request $request, IndividualBooking $booking)
    {
        $provider = Auth::user()->getCurrentProvider();
        abort_unless($provider && (int)$booking->provider_id === (int)$provider->id, 403);

        if (!in_array($booking->status, ['confirmed', 'in_progress'], true)) {
            return back()->with('error', 'Only confirmed bookings can be marked complete.');
        }

        $booking->status = 'completed';
        $booking->completed_at = now();
        $booking->save();

        return back()->with('success', 'Booking marked as completed.');
    }

    public function storeAssignment(Request $request)
    {
        $provider = Provider::where('user_id', Auth::id())
            ->whereHas('types', fn($q) => $q->whereIn('slug', ['guide', 'porter', 'photographer']))
            ->first();
        abort_unless($provider, 403);

        if ($redirect = $this->checkPlanLimit($provider, 'max_guides', \App\Models\IndividualBooking::class, 'assignments')) {
            return $redirect;
        }

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'client_name' => 'required|string|max:100',
            'customer_email' => 'nullable|email|max:190',
            'service_type' => 'required|in:guide,porter,photographer',
            'start_date' => 'required|date',
            'duration' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0',
        ]);

        $booking = IndividualBooking::create([
            'provider_id' => $provider->id,
            'service_type' => $validated['service_type'],
            'client_name' => $validated['client_name'],
            'customer_email' => $validated['customer_email'] ?? null,
            'title' => $validated['title'],
            'pax' => 1,
            'start_date' => $validated['start_date'],
            'duration' => $validated['duration'],
            'amount' => $validated['amount'],
            'status' => 'pending',
        ]);

        // ✅ Send email notification to client (if email provided)
        if ($booking && !empty($booking->customer_email)) {
            try {
                \Mail::to($booking->customer_email)->send(new \App\Mail\IndividualBookingCreatedMail($booking));
                \Log::info('IndividualBookingCreatedMail sent', ['booking' => $booking->id, 'email' => $booking->customer_email]);
            } catch (\Throwable $e) {
                \Log::error('IndividualBookingCreatedMail FAILED', ['booking' => $booking->id, 'error' => $e->getMessage()]);
            }
        }
        return back()->with('success', __('messages.assignment_created_success'));
    }

    public function destroyAssignment(IndividualBooking $booking)
    {
        $provider = Provider::where('user_id', Auth::id())->first();
        abort_unless($provider && $booking->provider_id === $provider->id, 403);

        $booking->delete();
        return back()->with('success', __('messages.assignment_deleted_success'));
    }

    public function aiGuideMatching(Request $request)
    {
        $provider = Auth::user()->getCurrentProvider();
        abort_unless($provider, 403);

        // Booking quota check (monthly limit)
        try {
            app(\App\Services\BookingLimitService::class)->reserve($provider);
        } catch (\DomainException $e) {
            return back()->withErrors(['limit' => __('messages.booking_limit_reached')])->withInput();
        }
        return response()->json($this->individualAi->guideMatching($provider));
    }

    public function aiProfileBuilder(Request $request)
    {
        $provider = Auth::user()->getCurrentProvider();
        abort_unless($provider, 403);
        return response()->json($this->individualAi->profileBuilder($provider));
    }
    public function bookingsPage()
    {

        $provider = $provider ?? \Auth::user()->getCurrentProvider();
        $reviewStats = $provider
            ? \DB::table('reviews')
                ->where('provider_id', $provider->id)
                ->where('status', 'approved')
                ->orWhere('status', '!=', 'rejected')
                ->selectRaw('AVG(rating) as avg, COUNT(*) as cnt')
                ->first()
            : null;
        $avgRating = $reviewStats && $reviewStats->avg ? round($reviewStats->avg, 1) : null;
        $reviewCount = $reviewStats->cnt ?? 0;

        $provider = Provider::where('user_id', Auth::id())
            ->whereHas('types', fn($q) => $q->whereIn('slug', ['guide', 'porter', 'photographer']))
            ->first();
        abort_unless($provider, 403, 'Provider not found.');

        $bookings = IndividualBooking::where('provider_id', $provider->id)
            ->orderByDesc('start_date')
            ->get();

        return view('provider.individual.bookings', compact('provider', 'bookings', 'avgRating', 'reviewCount'));
    }

    public function showBooking(IndividualBooking $booking)
    {
        $provider = Provider::where('user_id', Auth::id())
            ->whereHas('types', fn($q) => $q->whereIn('slug', ['guide', 'porter', 'photographer']))
            ->first();
        abort_unless($provider, 403);
        abort_unless((int)$booking->provider_id === (int)$provider->id, 403);
        $booking->load('provider');
        $provider_layout = 'layouts.provider-individual';
        return view('provider.individual.bookings.show', compact('booking', 'provider', 'provider_layout'));
    }

    public function calendarPage()
    {
        $provider = Provider::where('user_id', Auth::id())
            ->whereHas('types', fn($q) => $q->whereIn('slug', ['guide', 'porter', 'photographer']))
            ->first();
        abort_unless($provider, 403, 'Provider not found.');

        $assignments = IndividualBooking::where('provider_id', $provider->id)->get();

        return view('provider.individual.calendar', compact('provider', 'assignments'));
    }

    public function earningsPage()
    {
        $provider = Provider::where('user_id', Auth::id())
            ->whereHas('types', fn($q) => $q->whereIn('slug', ['guide', 'porter', 'photographer']))
            ->first();
        abort_unless($provider, 403, 'Provider not found.');

        $totalEarnings = IndividualBooking::where('provider_id', $provider->id)
            ->whereIn('status', ['completed', 'confirmed'])
            ->sum('amount');

        $completedJobs = IndividualBooking::where('provider_id', $provider->id)
            ->whereIn('status', ['completed', 'confirmed'])
            ->count();

        // 🆕 Recent earning jobs
        $recentJobs = IndividualBooking::where('provider_id', $provider->id)
            ->whereIn('status', ['completed', 'confirmed'])
            ->orderByDesc('start_date')
            ->limit(10)
            ->get();

        // 🆕 Last 7 days earnings chart
        $days = collect(range(6, 0))->map(fn($d) => now()->subDays($d)->format('Y-m-d'));
        $chartRaw = IndividualBooking::where('provider_id', $provider->id)
            ->whereIn('status', ['completed', 'confirmed'])
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as d, SUM(amount) as v')
            ->groupBy('d')->pluck('v', 'd');

        $chartData = [];
        // Send email notification to client
        foreach ($days as $date) {
            $chartData[] = [
                'day' => \Carbon\Carbon::parse($date)->format('D'),
                'v' => (float) ($chartRaw[$date] ?? 0),
            ];
        }

        return view('provider.individual.earnings', compact(
            'provider', 'totalEarnings', 'completedJobs', 'recentJobs', 'chartData'
        ));
    }

    public function reviewsPage()
    {
        $provider = Provider::where('user_id', Auth::id())
            ->whereHas('types', fn($q) => $q->whereIn('slug', ['guide', 'porter', 'photographer']))
            ->first();
        abort_unless($provider, 403, 'Provider not found.');

        $serviceIds = $provider->services()->pluck('id');

        $reviewsRaw = \App\Models\Review::whereIn('service_id', $serviceIds)
            ->latest()
            ->take(10)
            ->get();

        // ग्राहकको नाम मिलाउने (UI dummy mapping — Phase 1)
        $clientNames = ['Emily Watson', 'Arjun Sharma', 'Maria Garcia', 'Rohan Kapoor', 'Priya Nair'];

        $reviews = $reviewsRaw->map(function ($r, $index) use ($clientNames) {
            $r->client_name = $clientNames[$index % count($clientNames)];
            return $r;
        });

        return view('provider.individual.reviews', compact('provider', 'reviews'));
    }

    public function updateAssignment(Request $request, IndividualBooking $assignment)
    {
        $provider = Auth::user()->getCurrentProvider();
        abort_unless($provider && $assignment->provider_id === $provider->id, 403);

        $validated = $request->validate([
            'title'        => 'required|string|max:150',
            'client_name'  => 'required|string|max:100',
            'service_type' => 'required|in:guide,porter,photographer',
            'start_date'   => 'required|date',
            'duration'     => 'required|string|max:50',
            'amount'       => 'required|numeric|min:0',
            'status'       => 'required|in:pending,confirmed,completed',
        ]);

        $assignment->update($validated);

        return redirect()->back()->with('success', __('messages.assignment_updated'));
    }
}
