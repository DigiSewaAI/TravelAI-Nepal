<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Services\Passport\QrSecurityService;

// ✅ Phase 7 – New Public Controllers
use App\Http\Controllers\Public\ServiceController;
use App\Http\Controllers\Public\BookingController as PublicBookingController;

// ✅ Phase 6 – Provider Dashboard Controllers
use App\Http\Controllers\Provider\DashboardController as ProviderDashboardController;
use App\Http\Controllers\Provider\ProfileController as ProviderProfileController;
use App\Http\Controllers\Provider\ServiceController as ProviderServiceController;
use App\Http\Controllers\Provider\BookingController as ProviderBookingController;
use App\Http\Controllers\Provider\ItineraryDayController;
use App\Http\Controllers\Provider\ItineraryItemController;
use App\Http\Controllers\Provider\ItineraryDayMediaController;
use App\Http\Controllers\Provider\ItineraryWaypointSearchController;
use App\Http\Controllers\Public\ProviderController;

// ✅ Phase 8 – Provider Subscription & Verification
use App\Http\Controllers\Provider\SubscriptionController;
use App\Http\Controllers\Provider\VerificationController;

// ✅ Phase 9 – Payment Controllers
use App\Http\Controllers\Provider\PaymentController;
use App\Http\Controllers\WebhookController;

// ✅ Phase 8 – Admin Controllers
use App\Http\Controllers\Admin\ProviderController as AdminProviderController;

// QR Code generation (requires SimpleSoftwareIO\QrCode)
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\Booking;
use App\Http\Controllers\SitemapController;

use App\Http\Controllers\Public\JourneyReplayController as PublicJourneyReplayController;
use App\Http\Controllers\Traveler\ShareController;
use Illuminate\Support\Facades\Response;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ========================
// 1. PUBLIC PAGES
// ========================
Route::get('/features', [PageController::class, 'features'])->name('pages.features');
Route::get('/how-it-works', [PageController::class, 'howItWorks'])->name('pages.how-it-works');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pages.pricing');

Route::get('/contact-sales', [\App\Http\Controllers\PublicPage\ContactSalesController::class, 'show'])
    ->name('public.contact-sales');
    Route::post('/contact-sales', [\App\Http\Controllers\PublicPage\ContactSalesController::class, 'submit'])
    ->name('public.contact-sales.submit')
    ->middleware('throttle:5,60');
// Footer Pages (Company & Legal)
Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/careers', [PageController::class, 'careers'])->name('pages.careers');
Route::get('/press', [PageController::class, 'press'])->name('pages.press');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [PageController::class, 'submitContact'])
    ->name('pages.contact.submit')
    ->middleware('throttle:5,60');
Route::get('/privacy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/gdpr', [PageController::class, 'gdpr'])->name('pages.gdpr');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// ============================================
// Dynamic robots.txt (domain-agnostic)
// ============================================
Route::get('/robots.txt', function () {
    $lines = [
        '# TravelAI Nepal - robots.txt',
        '',
        'User-agent: *',
        'Allow: /',
        '',
        '# ===== Block private / auth areas =====',
        'Disallow: /login',
        'Disallow: /register',
        'Disallow: /logout',
        'Disallow: /password/',
        'Disallow: /admin/',
        'Disallow: /provider/',
        'Disallow: /traveler/',
        'Disallow: /currency/switch',
        'Disallow: /webhook/',
        '',
        '# ===== Old / redirected URLs =====',
        'Disallow: /agencies',
        '',
        '# ===== QR / check-in internal =====',
        'Disallow: /scan/',
        'Disallow: /booking/qr/',
        '',
        '# ===== Booking (user-specific) =====',
        'Disallow: /explore/service/*/book',
        'Disallow: /service/confirmation/',
        '',
        '# ===== API & internal tools =====',
        'Disallow: /api/',
        'Disallow: /telescope/',
        'Disallow: /horizon/',
        'Disallow: /_ignition/',
        'Disallow: /livewire/',
        '',
        '# ===== Storage =====',
        'Disallow: /storage/',
        '',
        '# ===== Search result pages (duplicate content) =====',
        'Disallow: /search',
        'Disallow: /*?q=',
        'Disallow: /*?sort=',
        'Disallow: /*?*filter=',
        'Disallow: /*?page=',
        '',
        '# ===== Tracking params (duplicate content) =====',
        'Disallow: /*?utm_',
        'Disallow: /*?ref=',
        'Disallow: /*?fbclid=',
        '',
        '# ===== Sitemap =====',
        'Sitemap: ' . url('/sitemap.xml'),
    ];

    return Response::make(implode("\n", $lines), 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
});

// =============================================
// 2. PUBLIC MARKETPLACE (Phase 7)
// =============================================
Route::prefix('explore')->name('public.')->group(function () {
    Route::get('/', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/category/{slug}', [ServiceController::class, 'category'])->name('services.category');
    Route::get('/service/{slug}', [ServiceController::class, 'show'])->name('services.show');
    Route::get('/service/{slug}/book', [PublicBookingController::class, 'create'])->name('services.book');

    // PROVIDER-ITINERARY-09B-04: Public booking throttle (10/min per IP)
    Route::post('/service/{slug}/book', [PublicBookingController::class, 'store'])
        ->middleware('throttle:booking-public');
});

// =============================================
// 🆕 RESTAURANT PUBLIC PAGE & RESERVATION
// =============================================
Route::get('/restaurant/{slug}', [\App\Http\Controllers\Public\RestaurantController::class, 'show'])->name('public.restaurant.show');
Route::post('/restaurant/{slug}/reserve', [\App\Http\Controllers\Public\RestaurantController::class, 'reserve'])->name('public.restaurant.reserve');

// 🆕 Hotel Public Page
Route::get('/hotel/{slug}', [\App\Http\Controllers\Public\HotelController::class, 'show'])->name('public.hotel.show');
Route::post('/hotel/{slug}/book', [\App\Http\Controllers\Public\HotelController::class, 'book'])->name('public.hotel.book');

Route::get('/transport/{slug}', [\App\Http\Controllers\Public\TransportController::class, 'show'])->name('public.transport.show');
Route::post('/transport/{slug}/book', [\App\Http\Controllers\Public\TransportController::class, 'book'])->name('public.transport.book');
Route::post('/transport/bookings/{bookingId}/payment-proof', [\App\Http\Controllers\Public\TransportController::class, 'uploadPublicProof'])->name('public.transport.payment-proof');

// ArtCraft public routes
Route::get('/artcraft/{slug}', [\App\Http\Controllers\Public\ArtCraftController::class, 'show'])->name('public.artcraft.show');
Route::get('/artcraft/{slug}/artwork/{artworkId}', [\App\Http\Controllers\Public\ArtCraftController::class, 'artworkDetail'])->name('public.artcraft.artwork-detail');
Route::post('/artcraft/{slug}/artwork/{artworkId}/enquire', [\App\Http\Controllers\Public\ArtCraftController::class, 'enquireReservation'])->name('public.artcraft.enquire');
Route::get('/artcraft/{slug}/custom', [\App\Http\Controllers\Public\ArtCraftController::class, 'customCommissionForm'])->name('public.artcraft.custom');
Route::post('/artcraft/{slug}/custom', [\App\Http\Controllers\Public\ArtCraftController::class, 'submitCustomCommission'])->name('public.artcraft.custom.submit');

// 🆕 Customer quote response (signed — 30 day valid, no login)
Route::get('/artcraft/quote/respond/{order}', [\App\Http\Controllers\Public\ArtCraftController::class, 'showQuoteRespond'])->name('public.artcraft.quote.respond')->middleware('signed');
Route::post('/artcraft/quote/respond/{order}', [\App\Http\Controllers\Public\ArtCraftController::class, 'handleQuoteResponse'])->name('public.artcraft.quote.respond.submit')->middleware('signed');

// 🆕 Public order status (signed — 90 day valid)
Route::get('/artcraft/order/{order}/status', [\App\Http\Controllers\Public\ArtCraftController::class, 'publicStatus'])->name('public.artcraft.order.status')->middleware('signed');

// 🆕 Individual (Guide) Public Page
Route::get('/guide/{slug}', [\App\Http\Controllers\Public\IndividualController::class, 'show'])->name('public.individual.show');
Route::post('/guide/{slug}/book', [\App\Http\Controllers\Public\IndividualController::class, 'book'])->name('public.individual.book');

// 🆕 MoneyChanger Public Page
Route::get('/money-changer/{slug}', [\App\Http\Controllers\Public\MoneyChangerController::class, 'show'])->name('public.money-changer.show');
Route::post('/restaurant/{slug}/reserve', [\App\Http\Controllers\Public\RestaurantController::class, 'reserve'])->name('public.restaurant.reserve');

// =============================================
// PRODUCT CATALOG (Path 3B — B1)
// =============================================
Route::get('/shop',      [App\Http\Controllers\Public\ProductController::class, 'shop'])->name('public.shop.index');
Route::get('/rental',    [App\Http\Controllers\Public\ProductController::class, 'rental'])->name('public.rental.index');
Route::get('/wholesale', [App\Http\Controllers\Public\ProductController::class, 'wholesale'])->name('public.wholesale.index');

// =============================================
// WHOLESALE RFQ (Path 3B — B6, auth required)
// =============================================
Route::middleware(['auth'])->prefix('wholesale')->name('wholesale.')->group(function () {
    Route::get('/rfqs', [App\Http\Controllers\WholesaleRfqController::class, 'index'])->name('rfq.index');
    Route::get('/rfq/create/{product}', [App\Http\Controllers\WholesaleRfqController::class, 'create'])->name('rfq.create');
    Route::post('/rfq/create/{product}', [App\Http\Controllers\WholesaleRfqController::class, 'store'])->name('rfq.store');
    Route::get('/rfq/{rfq}', [App\Http\Controllers\WholesaleRfqController::class, 'show'])->name('rfq.show');
    Route::post('/rfq/{rfq}/message', [App\Http\Controllers\WholesaleRfqController::class, 'sendMessage'])->name('rfq.message');
    Route::post('/rfq/{rfq}/accept', [App\Http\Controllers\WholesaleRfqController::class, 'accept'])->name('rfq.accept');
    Route::post('/rfq/{rfq}/reject', [App\Http\Controllers\WholesaleRfqController::class, 'reject'])->name('rfq.reject');
});
Route::get('/product/{slug}', [App\Http\Controllers\Public\ProductController::class, 'show'])->name('public.products.show');


// =============================================
// CART (Path 3B — B2)
// =============================================
Route::get('/cart', [App\Http\Controllers\CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product}', [App\Http\Controllers\CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/{cart}', [App\Http\Controllers\CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{cart}', [App\Http\Controllers\CartController::class, 'remove'])->name('cart.remove');

// =============================================
// CHECKOUT + ORDERS (Path 3B — B3)
// =============================================
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', [App\Http\Controllers\CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [App\Http\Controllers\CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders', [App\Http\Controllers\OrdersController::class, 'index'])->name('orders.index');
    Route::get('/my-bookings', [\App\Http\Controllers\Traveler\UnifiedBookingController::class, 'index'])->name('traveler.my-bookings');
    Route::get('/orders/{order}', [App\Http\Controllers\OrdersController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/notify-payment', [App\Http\Controllers\OrdersController::class, 'notifyPayment'])->name('orders.notifyPayment');
    // PATH-3C C2: Buyer requests rental return
    Route::post('/orders/{order}/items/{item}/return', [App\Http\Controllers\OrdersController::class, 'requestReturn'])->name('orders.items.return');
});
// Service booking confirmation
Route::get('/service/confirmation/{booking}', [PublicBookingController::class, 'confirmation'])
    ->name('public.booking.confirmation');

// =============================================
// 2.5. PROVIDER DIRECTORY (Phase 12) – बाहिर
// =============================================
Route::get('/providers', [ProviderController::class, 'index'])->name('public.providers.index');
Route::get('/providers/{provider:slug}', [ProviderController::class, 'show'])->name('public.providers.show');



// =======================================
// 3. AUTH ROUTES (User Guard)
// =======================================
Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])->middleware('throttle:auth');
Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class, 'register'])->middleware('throttle:auth');

// =======================================
// 6. PROVIDER DASHBOARD ROUTES
// =======================================
Route::middleware(['auth', 'provider.active'])->prefix('provider')->name('provider.')->group(function () {
        // Ads — Provider side
    Route::prefix('ads')->name('ads.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Provider\AdController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Provider\AdController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Provider\AdController::class, 'store'])->name('store');
        Route::get('/{ad}', [\App\Http\Controllers\Provider\AdController::class, 'show'])->name('show');
    });
        Route::get('/dashboard', [ProviderDashboardController::class, 'index'])->name('dashboard');

    // 🆕 Restaurant vertical dashboard routes
    Route::get('/restaurant/dashboard', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'index'])->name('restaurant.dashboard');
    Route::patch('/restaurant/orders/{order}/status', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'updateOrderStatus'])->name('restaurant.orders.status');
    Route::post('/restaurant/tables', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'storeTable'])->name('restaurant.tables.store');
    Route::put('/restaurant/tables/{table}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'updateTable'])->name('restaurant.tables.update');
    Route::delete('/restaurant/tables/{table}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'destroyTable'])->name('restaurant.tables.destroy');
    Route::patch('/restaurant/tables/{table}/status', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'updateTableStatus'])->name('restaurant.tables.status');
        // Restaurant CRUD Routes
    Route::post('/restaurant/menu-items', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'storeMenuItem'])->name('restaurant.menu.store');
    Route::delete('/restaurant/menu-items/{menuItem}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'destroyMenuItem'])->name('restaurant.menu.destroy');
    Route::post('/restaurant/orders', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'storeOrder'])->name('restaurant.orders.store');
        Route::put('/restaurant/menu-items/{menuItem}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'updateMenuItem'])->name('restaurant.menu.update');
    Route::delete('/restaurant/orders/{order}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'destroyOrder'])->name('restaurant.orders.destroy');
        // Restaurant Sidebar Unlocks
    Route::get('/restaurant/orders', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'ordersPage'])->name('restaurant.orders.list');
    Route::get('/restaurant/orders/{order}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'showOrder'])->name('restaurant.orders.show');
    Route::get('/restaurant/orders/{order}/receipt-pdf', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'downloadReceipt'])->name('restaurant.orders.receipt-pdf');
    Route::get('/restaurant/menu', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'menuPage'])->name('restaurant.menu.list');
    Route::get('/restaurant/tables', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'tablesPage'])->name('restaurant.tables.list');
        // Restaurant Reports & Offers
    Route::get('/restaurant/reports', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'reportsPage'])->name('restaurant.reports.list');
Route::post('/restaurant/ai/menu-intelligence', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'aiMenuIntelligence'])->name('restaurant.ai.menu');
Route::post('/restaurant/ai/demand-forecast', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'aiDemandForecast'])->name('restaurant.ai.forecast');
    Route::get('/restaurant/offers', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'offersPage'])->name('restaurant.offers.list');
        Route::get('/restaurant/reservations', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'reservationsPage'])->name('restaurant.reservations');
Route::patch('/restaurant/reservations/{id}/status', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'updateReservationStatus'])->name('restaurant.reservations.status');
Route::get('/restaurant/reservations/{id}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'showReservation'])->name('restaurant.reservations.show');

        Route::post('/restaurant/offers', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'storeOffer'])->name('restaurant.offers.store');
    Route::put('/restaurant/offers/{offer}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'updateOffer'])->name('restaurant.offers.update');
    Route::delete('/restaurant/offers/{offer}', [\App\Http\Controllers\Provider\RestaurantDashboardController::class, 'deleteOffer'])->name('restaurant.offers.destroy');

        // 🆕 Money Changer vertical dashboard route
    Route::get('/money-changer/dashboard', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'index'])->name('money-changer.dashboard');
        // Money Changer CRUD Routes
    Route::post('/money-changer/rates', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'storeRate'])->name('money-changer.rates.store');
    Route::put('/money-changer/rates/{rate}', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'updateRate'])->name('money-changer.rates.update');
    Route::delete('/money-changer/rates/{rate}', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'destroyRate'])->name('money-changer.rates.destroy');
    Route::post('/money-changer/transactions', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'storeTransaction'])->name('money-changer.transactions.store');
    Route::delete('/money-changer/transactions/{transaction}', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'destroyTransaction'])->name('money-changer.transactions.destroy');
        Route::get('/money-changer/rates', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'ratesPage'])->name('money-changer.rates');
    Route::get('/money-changer/transactions', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'transactionsPage'])->name('money-changer.transactions');
    Route::get('/money-changer/customers', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'customersPage'])->name('money-changer.customers');
    Route::get('/money-changer/reports', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'reportsPage'])->name('money-changer.reports');
Route::post('/money-changer/ai/daily-summary', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'aiDailySummary'])->name('money-changer.ai.daily');
Route::post('/money-changer/ai/insights', [\App\Http\Controllers\Provider\MoneyChangerDashboardController::class, 'aiInsights'])->name('money-changer.ai.insights');
        // 🆕 Inventory vertical dashboard routes (shop/rental/wholesale)
    Route::get('/inventory/dashboard', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'index'])->name('inventory.dashboard');
Route::post('/inventory/ai/stock-forecast', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'aiStockForecast'])->name('inventory.ai.stock');
Route::post('/inventory/ai/reorder-assistant', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'aiReorderAssistant'])->name('inventory.ai.reorder');
    Route::get('/my-purchases', [\App\Http\Controllers\Provider\PurchaseController::class, 'index'])->name('my-purchases');

    Route::patch('/inventory/products/{product}/stock', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'updateStock'])->name('inventory.products.stock');
        // Inventory CRUD Routes
    Route::post('/inventory/products', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'storeProduct'])->name('inventory.products.store');
    Route::put('/inventory/products/{product}', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'updateProduct'])->name('inventory.products.update');
    Route::delete('/inventory/products/{product}', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'destroyProduct'])->name('inventory.products.destroy');
        // Inventory Sidebar Unlocks
    Route::get('/inventory/products', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'productsPage'])->name('inventory.products');
    Route::get('/inventory/orders', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'ordersPage'])->name('inventory.orders');
    Route::get('/inventory/orders/{order}', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'showOrder'])
    ->name('inventory.orders.show');
    Route::patch('/inventory/orders/{order}/status', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'updateOrderStatus'])
    ->name('inventory.orders.updateStatus');

Route::patch('/inventory/orders/{order}/verify-payment', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'verifyPayment'])
    ->name('inventory.orders.verifyPayment');

Route::patch('/inventory/orders/{order}/items/{item}/confirm-return', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'confirmReturn'])
    ->name('inventory.orders.items.confirm-return');
        Route::get('/inventory/inventory', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'inventoryPage'])->name('inventory.inventory');
    Route::get('/inventory/suppliers', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'suppliersPage'])->name('inventory.suppliers');
    Route::get('/inventory/reports', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'reportsPage'])->name('inventory.reports');
    Route::get('/inventory/offers', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'offersPage'])->name('inventory.offers');
        Route::post('/inventory/offers', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'storeOffer'])->name('inventory.offers.store');
    Route::put('/inventory/offers/{offer}', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'updateOffer'])->name('inventory.offers.update');
    Route::delete('/inventory/offers/{offer}', [\App\Http\Controllers\Provider\InventoryDashboardController::class, 'deleteOffer'])->name('inventory.offers.destroy');

        // 🆕 Hotel vertical dashboard routes
    Route::get('/hotel/dashboard', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'index'])->name('hotel.dashboard');
    Route::post('/hotel/rooms', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'storeRoom'])->name('hotel.rooms.store');
    Route::put('/hotel/rooms/{room}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'updateRoom'])->name('hotel.rooms.update');
    Route::delete('/hotel/rooms/{room}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'destroyRoom'])->name('hotel.rooms.destroy');
    Route::post('/hotel/housekeeping', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'storeTask'])->name('hotel.housekeeping.store');
    Route::patch('/hotel/housekeeping/{task}/status', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'updateTaskStatus'])->name('hotel.housekeeping.status');
    Route::delete('/hotel/housekeeping/{task}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'destroyTask'])->name('hotel.housekeeping.destroy');
    Route::patch('/hotel/rooms/{room}/status', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'updateRoomStatus'])->name('hotel.rooms.status');
    Route::patch('/hotel/bookings/{booking}/action', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'checkInOut'])->name('hotel.bookings.action');
Route::patch('/hotel/bookings/{booking}/confirm', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'confirmBooking'])->name('hotel.bookings.confirm');
Route::get('/hotel/bookings/{booking}/invoice', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'downloadInvoice'])->name('hotel.bookings.invoice');
Route::get('/hotel/bookings/{booking}/qr', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'qrCode'])->name('hotel.bookings.qr');
Route::patch('/hotel/bookings/{booking}/verify-payment', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'verifyPayment'])->name('hotel.bookings.verify-payment');
        // Hotel CRUD Routes
    Route::post('/hotel/bookings', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'storeBooking'])->name('hotel.bookings.store');
    Route::delete('/hotel/bookings/{booking}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'destroyBooking'])->name('hotel.bookings.destroy');
        // Hotel Sidebar Unlocks (Read-Only Views)
    Route::get('/hotel/bookings', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'bookingsPage'])->name('hotel.bookings');
    Route::get('/hotel/bookings/{booking}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'showBooking'])->name('hotel.bookings.show');
    Route::post('/hotel/bookings/{booking}/folio', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'addFolioCharge'])->name('hotel.bookings.folio.add');
    Route::delete('/hotel/bookings/{booking}/folio/{charge}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'removeFolioCharge'])->name('hotel.bookings.folio.remove');
    Route::get('/hotel/rooms', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'roomsPage'])->name('hotel.rooms');
    Route::get('/hotel/guests', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'guestsPage'])->name('hotel.guests');
    Route::get('/hotel/housekeeping', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'housekeepingPage'])->name('hotel.housekeeping');
        Route::get('/hotel/reports', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'reportsPage'])->name('hotel.reports');
Route::get('/hotel/price-history', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'priceHistoryPage'])->name('hotel.price-history');
    Route::get('/hotel/offers', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'offersPage'])->name('hotel.offers');
        Route::post('/hotel/offers', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'storeOffer'])->name('hotel.offers.store');
    Route::put('/hotel/offers/{offer}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'updateOffer'])->name('hotel.offers.update');
    Route::delete('/hotel/offers/{offer}', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'deleteOffer'])->name('hotel.offers.destroy');
Route::post('/hotel/ai/occupancy-forecast', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'aiOccupancyForecast'])->name('hotel.ai.occupancy');
Route::post('/hotel/ai/pricing-suggestions', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'aiPricingSuggestions'])->name('hotel.ai.pricing');
Route::post('/hotel/ai/apply-pricing', [\App\Http\Controllers\Provider\HotelDashboardController::class, 'applyPricing'])->name('hotel.ai.apply-pricing');
        // 🆕 Transport vertical dashboard routes
    Route::get('/transport/dashboard', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'index'])->name('transport.dashboard');
    Route::patch('/transport/vehicles/{vehicle}/status', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'updateVehicleStatus'])->name('transport.vehicles.status');
    Route::patch('/transport/bookings/{booking}/status', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'updateBookingStatus'])->name('transport.bookings.status');
    Route::patch('/transport/bookings/{booking}/verify-payment', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'verifyPayment'])->name('transport.bookings.verify-payment');
    Route::patch('/transport/bookings/{booking}/verify-payment-proof', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'verifyPaymentProof'])->name('transport.bookings.verify-payment-proof');
    Route::get('/transport/bookings/{booking}/receipt', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'downloadReceipt'])->name('transport.bookings.receipt');
    Route::get('/transport/cancellations', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'cancellationsPage'])->name('transport.cancellations');
    Route::patch('/transport/cancellations/{cancellation}/approve', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'approveCancellation'])->name('transport.cancellations.approve');
    Route::patch('/transport/cancellations/{cancellation}/reject', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'rejectCancellation'])->name('transport.cancellations.reject');
    Route::patch('/transport/cancellations/{cancellation}/refund', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'markRefunded'])->name('transport.cancellations.refund');
    Route::patch('/transport/bookings/{booking}/reject-payment-proof', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'rejectPaymentProof'])->name('transport.bookings.reject-payment-proof');
        // Transport CRUD Routes
    Route::post('/transport/vehicles', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'storeVehicle'])->name('transport.vehicles.store');
    Route::put('/transport/vehicles/{vehicle}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'updateVehicle'])->name('transport.vehicles.update');
    Route::delete('/transport/vehicles/{vehicle}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'destroyVehicle'])->name('transport.vehicles.destroy');
    Route::post('/transport/bookings', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'storeBooking'])->name('transport.bookings.store');
    Route::get('/transport/bookings', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'bookingsIndex'])->name('transport.bookings.index');
    Route::get('/transport/bookings/{booking}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'showBooking'])->name('transport.bookings.show');
    Route::delete('/transport/bookings/{booking}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'destroyBooking'])->name('transport.bookings.destroy');
            // Transport Sidebar Unlocks (Read-Only Views)
    Route::get('/transport/vehicles', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'vehiclesPage'])->name('transport.vehicles');
    Route::get('/transport/routes', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'routesPage'])->name('transport.routes');
    Route::post('/transport/routes', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'storeRoute'])->name('transport.routes.store');
    Route::put('/transport/routes/{route}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'updateRoute'])->name('transport.routes.update');
    Route::delete('/transport/routes/{route}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'destroyRoute'])->name('transport.routes.destroy');
    Route::get('/transport/trips', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'tripsPage'])->name('transport.trips');
    Route::post('/transport/trips', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'storeTrip'])->name('transport.trips.store');
    Route::put('/transport/trips/{trip}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'updateTrip'])->name('transport.trips.update');
    Route::delete('/transport/trips/{trip}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'destroyTrip'])->name('transport.trips.destroy');
    Route::get('/transport/drivers', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'driversPage'])->name('transport.drivers');
        Route::get('/transport/reports', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'reportsPage'])->name('transport.reports');
Route::post('/transport/ai/vehicle-assignment', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'aiVehicleAssignment'])->name('transport.ai.vehicle');
Route::post('/transport/ai/cost-estimator', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'aiCostEstimator'])->name('transport.ai.cost');
    Route::get('/transport/offers', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'offersPage'])->name('transport.offers');
        Route::post('/transport/offers', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'storeOffer'])->name('transport.offers.store');
    Route::put('/transport/offers/{offer}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'updateOffer'])->name('transport.offers.update');
    Route::delete('/transport/offers/{offer}', [\App\Http\Controllers\Provider\TransportDashboardController::class, 'deleteOffer'])->name('transport.offers.destroy');

        // 🆕 Individual Services vertical dashboard routes
    Route::get('/individual/dashboard', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'index'])->name('individual.dashboard');
    Route::patch('/individual/bookings/{booking}/status', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'updateBookingStatus'])->name('individual.bookings.status');
    Route::patch('/individual/bookings/{booking}/confirm', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'confirmBooking'])->name('individual.bookings.confirm');
    Route::patch('/individual/bookings/{booking}/complete', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'completeBooking'])->name('individual.bookings.complete');
        // Individual CRUD Routes
    Route::post('/individual/assignments', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'storeAssignment'])->name('individual.assignments.store');
    Route::put('/individual/assignments/{assignment}', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'updateAssignment'])->name('individual.assignments.update');
    Route::delete('/individual/assignments/{booking}', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'destroyAssignment'])->name('individual.assignments.destroy');
        // Individual Sidebar Unlocks
    Route::get('/individual/bookings', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'bookingsPage'])->name('individual.bookings.list');
    Route::get('/individual/bookings/{booking}', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'showBooking'])->name('individual.bookings.show');
Route::post('/individual/ai/guide-matching', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'aiGuideMatching'])->name('individual.ai.matching');
Route::post('/individual/ai/profile-builder', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'aiProfileBuilder'])->name('individual.ai.profile');
    Route::get('/individual/calendar', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'calendarPage'])->name('individual.calendar');
    Route::get('/individual/earnings', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'earningsPage'])->name('individual.earnings');
    Route::get('/individual/reviews', [\App\Http\Controllers\Provider\IndividualDashboardController::class, 'reviewsPage'])->name('individual.reviews');
        // 🆕 Art/Craft vertical dashboard routes
    Route::get('/art-craft/dashboard', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'index'])->name('art-craft.dashboard');
    Route::patch('/art-craft/artworks/{artwork}/status', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'updateArtworkStatus'])->name('art-craft.artworks.status');
    Route::patch('/art-craft/orders/{order}/status', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'updateOrderStatus'])->name('art-craft.orders.status');
        // Art/Craft Sidebar Unlocks
    Route::get('/art-craft/gallery', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'galleryPage'])->name('art-craft.gallery');
    Route::get('/art-craft/custom-orders', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'ordersPage'])->name('art-craft.orders');
    Route::get('/art-craft/custom-orders/{order}', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'showOrder'])->name('art-craft.orders.show');
    Route::post('/art-craft/custom-orders/{order}/quote', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'sendQuote'])->name('art-craft.orders.quote');
    Route::get('/art-craft/custom-orders/{order}/reference-image', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'referenceImage'])->name('art-craft.orders.reference-image');
    Route::post('/art-craft/custom-orders/{order}/confirm-availability', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'confirmAvailability'])->name('art-craft.orders.confirm-availability');
        // Art/Craft CRUD Routes
    Route::post('/art-craft/artworks', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'storeArtwork'])->name('art-craft.artworks.store');
    Route::put('/art-craft/artworks/{artwork}', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'updateArtwork'])->name('art-craft.artworks.update');
    Route::delete('/art-craft/artworks/{artwork}', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'destroyArtwork'])->name('art-craft.artworks.destroy');
    Route::post('/art-craft/orders', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'storeCustomOrder'])->name('art-craft.orders.store');
    Route::delete('/art-craft/orders/{order}', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'destroyOrder'])->name('art-craft.orders.destroy');
        Route::get('/art-craft/artists', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'artistsPage'])->name('art-craft.artists');
    Route::get('/art-craft/sales', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'salesPage'])->name('art-craft.sales');
Route::post('/art-craft/ai/description', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'aiProductDescription'])->name('art-craft.ai.description');
Route::post('/art-craft/ai/pricing', [\App\Http\Controllers\Provider\ArtCraftDashboardController::class, 'aiPricingAssistant'])->name('art-craft.ai.pricing');

    // 🆕 Provider notifications (in-app bell)
    Route::get('/notifications', [\App\Http\Controllers\Provider\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Provider\NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\Provider\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    // 🆕 Show individual notification (for broadcast announcements)
    Route::get('/notifications/{id}', [\App\Http\Controllers\Provider\NotificationController::class, 'show'])->name('notifications.show');

    // REALTIME-INCONSISTENCY-01: AJAX endpoint for live alert counts
    Route::get('/alerts/live-counts', [ProviderDashboardController::class, 'getLiveAlertCounts'])->name('alerts.live-counts');
    // SOS Alerts (Phase 2 — provider notifications)
    Route::prefix('sos-alerts')->name('sos-alerts.')->group(function () {
Route::get('/active-count', [\App\Http\Controllers\Provider\SosAlertController::class, 'activeCountJson'])->name('active-count');
        Route::get('/', [\App\Http\Controllers\Provider\SosAlertController::class, 'index'])->name('index');
        Route::get('/{sos}', [\App\Http\Controllers\Provider\SosAlertController::class, 'show'])->name('show');
        Route::patch('/{sos}/resolve', [\App\Http\Controllers\Provider\SosAlertController::class, 'resolve'])->name('resolve');
            Route::post('/{sos}/acknowledge', [\App\Http\Controllers\Provider\SosAlertController::class, 'acknowledge'])->name('acknowledge');
    Route::post('/{sos}/respond', [\App\Http\Controllers\Provider\SosAlertController::class, 'respond'])->name('respond');
    Route::post('/{sos}/false-alarm', [\App\Http\Controllers\Provider\SosAlertController::class, 'markFalseAlarm'])->name('false-alarm');
    });
        // ── Rescue Provider Dashboard (Phase 3) ──
    Route::prefix('rescue')->name('rescue.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'index'])->name('dashboard');
        Route::get('/notifications/{id}', [\App\Http\Controllers\Provider\NotificationController::class, 'showRescue'])->name('notifications.show');
        Route::get('/sos', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'sosQueue'])->name('sos');
        Route::get('/missions', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'missions'])->name('missions');
                Route::post('/sos/{sos}/accept', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'acceptSos'])->name('sos.accept');
        Route::post('/sos/{sos}/confirm', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'confirmDispatch'])->name('sos.confirm');
                Route::patch('/missions/{mission}/status', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'updateMissionStatus'])->name('missions.status');
        Route::get('/gps', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'gps'])->name('gps');
        Route::get('/audit', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'audit'])->name('audit');
        Route::get('/fleet', [\App\Http\Controllers\Provider\RescueFleetController::class, 'index'])->name('fleet');
        Route::post('/fleet', [\App\Http\Controllers\Provider\RescueFleetController::class, 'store'])->name('fleet.store');
        Route::put('/fleet/{fleet}', [\App\Http\Controllers\Provider\RescueFleetController::class, 'update'])->name('fleet.update');
        Route::delete('/fleet/{fleet}', [\App\Http\Controllers\Provider\RescueFleetController::class, 'destroy'])->name('fleet.destroy');
        Route::get('/staff', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'staff'])->name('staff');
                Route::get('/coverage', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'coverage'])->name('coverage');
        Route::post('/coverage', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'updateCoverage'])->name('coverage.update');
        Route::get('/documents', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'documents'])->name('documents');
        Route::get('/pricing', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'pricing'])->name('pricing');
        Route::post('/pricing', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'updatePricing'])->name('pricing.update');
        Route::get('/insurance', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'insurance'])->name('insurance');
        Route::get('/revenue', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'revenue'])->name('revenue');
        Route::get('/reports', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'reports'])->name('reports');
        Route::get('/security', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'security'])->name('security');
        Route::post('/toggle-availability', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'toggleAvailability'])->name('toggle-availability');
                Route::post('/staff', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'storeStaff'])->name('staff.store');
                        Route::put('/staff/{index}', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'updateStaff'])->name('staff.update');
        Route::delete('/staff/{index}', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'destroyStaff'])->name('staff.destroy');
        Route::post('/insurance', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'storeInsurance'])->name('insurance.store');
                Route::put('/insurance/{index}', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'updateInsurance'])->name('insurance.update');
        Route::delete('/insurance/{index}', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'destroyInsurance'])->name('insurance.destroy');
        Route::post('/documents', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'storeDocument'])->name('documents.store');
                Route::put('/documents/{index}', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'updateDocument'])->name('documents.update');
        Route::delete('/documents/{index}', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'destroyDocument'])->name('documents.destroy');
                Route::get('/documents/{index}/download', [\App\Http\Controllers\Provider\RescueDashboardController::class, 'downloadDocument'])->name('documents.download');
    });
    Route::get('/profile', [ProviderProfileController::class, 'show'])->name('profile');
    Route::get('/profile/edit', [ProviderProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProviderProfileController::class, 'update'])->name('profile.update');

    Route::resource('services', ProviderServiceController::class);

    // PATH-3A: Products (shop, rental, wholesale)
    Route::resource('products', \App\Http\Controllers\Provider\ProductController::class)
        ->except(['show']);

    // PATH-3B B4: Provider order management
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [App\Http\Controllers\Provider\OrderController::class, 'index'])->name('index');
        Route::get('/{order}', [App\Http\Controllers\Provider\OrderController::class, 'show'])->name('show');
        Route::patch('/{order}/status', [App\Http\Controllers\Provider\OrderController::class, 'updateStatus'])->name('updateStatus');
        Route::patch('/{order}/verify-payment', [App\Http\Controllers\Provider\OrderController::class, 'verifyPayment'])->name('verifyPayment');
        // PATH-3C C2: Provider confirms rental return
        Route::patch('/{order}/items/{item}/confirm-return', [App\Http\Controllers\Provider\OrderController::class, 'confirmReturn'])->name('items.confirm-return');
    });

    // PATH-3B B6: Provider wholesale RFQ
    Route::prefix('wholesale-rfq')->name('wholesale-rfq.')->group(function () {
        Route::get('/', [App\Http\Controllers\Provider\WholesaleRfqController::class, 'index'])->name('index');
        Route::get('/{rfq}', [App\Http\Controllers\Provider\WholesaleRfqController::class, 'show'])->name('show');
        Route::patch('/{rfq}/quote', [App\Http\Controllers\Provider\WholesaleRfqController::class, 'quote'])->name('quote');
        Route::post('/{rfq}/message', [App\Http\Controllers\Provider\WholesaleRfqController::class, 'sendMessage'])->name('message');
    });
    // ─── PROVIDER-ITINERARY-05: Service Itinerary Editor ───
    // SL2: explicit routes only (no Route::resource)
    // SL7: day + item reorder separate endpoints
    // Route order trap: /reorder must come before /{id} routes
   Route::prefix('services/{service}/itinerary')
    ->name('services.itinerary.')
    ->group(function () {
        Route::get('/', [ItineraryDayController::class, 'index'])->name('index');
                    // PHASE X-01: AI-assisted itinerary draft
            Route::post('ai-draft', [\App\Http\Controllers\Provider\AiItineraryDraftController::class, 'draft'])
                ->middleware('throttle:ai')
                ->name('ai-draft');

            Route::post('ai-draft/apply', [\App\Http\Controllers\Provider\AiItineraryDraftController::class, 'apply'])
                ->name('ai-draft.apply');

        // Days — reorder BEFORE parameterized routes
        Route::post('/days/reorder', [ItineraryDayController::class, 'reorder'])->name('days.reorder');
        Route::post('/days', [ItineraryDayController::class, 'store'])->name('days.store');
        Route::put('/days/{day}', [ItineraryDayController::class, 'update'])->name('days.update');
        Route::delete('/days/{day}', [ItineraryDayController::class, 'destroy'])->name('days.destroy');

        // Items — reorder BEFORE parameterized routes
        Route::post('/items/reorder', [ItineraryItemController::class, 'reorder'])->name('items.reorder');
        Route::post('/days/{day}/items', [ItineraryItemController::class, 'store'])->name('items.store');
        Route::put('/items/{item}', [ItineraryItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItineraryItemController::class, 'destroy'])->name('items.destroy');

        // Media
        Route::post('/days/{day}/media', [ItineraryDayMediaController::class, 'store'])->name('media.store');
        Route::delete('/media/{media}', [ItineraryDayMediaController::class, 'destroy'])->name('media.destroy');

        // PROVIDER-ITINERARY-07: Lifecycle actions
        Route::get('/preview', [ItineraryDayController::class, 'preview'])->name('preview');
        Route::post('/publish', [ItineraryDayController::class, 'publish'])->name('publish');
        Route::post('/unpublish', [ItineraryDayController::class, 'unpublish'])->name('unpublish');

        // PROVIDER-ITINERARY-08: Waypoint search for day picker
        Route::get('/waypoints/search', [ItineraryWaypointSearchController::class, 'search'])->name('waypoints.search');
    });

// PROVIDER-ITINERARY-09B-02: Departures (sibling group — itinerary भित्र nested होइन)
Route::prefix('services/{service}/itinerary/departures')
    ->name('services.departures.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Provider\DepartureController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Provider\DepartureController::class, 'store'])->name('store');
        Route::put('/{departure}', [\App\Http\Controllers\Provider\DepartureController::class, 'update'])->name('update');
        Route::post('/{departure}/cancel', [\App\Http\Controllers\Provider\DepartureController::class, 'cancel'])->name('cancel');
        Route::delete('/{departure}', [\App\Http\Controllers\Provider\DepartureController::class, 'destroy'])->name('destroy');
    });

    Route::get('/bookings', [ProviderBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [ProviderBookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/status', [ProviderBookingController::class, 'updateStatus'])->name('bookings.updateStatus');
    Route::get('/bookings/{booking}/invoice', [ProviderBookingController::class, 'downloadInvoice'])->name('bookings.invoice');
        Route::post('/bookings/{booking}/email-invoice', [ProviderBookingController::class, 'emailInvoice'])->name('bookings.emailInvoice');
    // Subscriptions (Phase 8)
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::post('/subscriptions/upgrade', [SubscriptionController::class, 'upgrade'])->name('subscriptions.upgrade');
    Route::post('/subscriptions/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');

    // Reviews (Phase 2 — Provider Panel)
    Route::get('/reviews', [\App\Http\Controllers\Provider\ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/reviews/{review}', [\App\Http\Controllers\Provider\ReviewController::class, 'show'])->name('reviews.show');
    Route::post('/reviews/{review}/respond', [\App\Http\Controllers\Provider\ReviewController::class, 'respond'])->name('reviews.respond');

    // Verification (Phase 8)
    Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
    Route::post('/verification', [VerificationController::class, 'store'])->name('verification.store');
    Route::delete('/verification/{document}', [VerificationController::class, 'destroy'])->name('verification.destroy');

    // Payment routes (Phase 9)
    Route::get('/payments', [PaymentController::class, 'history'])->name('payments.index');
    Route::get('/payments/{id}', [PaymentController::class, 'showPayment'])->name('payments.detail');
    Route::get('/payments/subscription/{subscription}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/subscription/{subscription}', [PaymentController::class, 'createPayment'])->name('payments.create');
    Route::get('/payments/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');

    // PHASE 7E.1 — Provider Payment Methods Settings
    Route::prefix('settings/payment-methods')
        ->name('settings.payment-methods.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\Provider\PaymentMethodController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Provider\PaymentMethodController::class, 'store'])->name('store');
            Route::put('/{id}', [\App\Http\Controllers\Provider\PaymentMethodController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Provider\PaymentMethodController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle', [\App\Http\Controllers\Provider\PaymentMethodController::class, 'toggle'])->name('toggle');
            Route::post('/{id}/set-primary', [\App\Http\Controllers\Provider\PaymentMethodController::class, 'setPrimary'])->name('set-primary');
        });

    // Payment model — payment-methods group बाहिर (path फरक छ: payment-model, payment-methods होइन)
    Route::patch('/settings/payment-model', [\App\Http\Controllers\Provider\PaymentMethodController::class, 'updatePaymentModel'])->name('settings.payment-model.update');

    // Analytics (Phase 11)
    Route::middleware('feature:full_analytics')->group(function () {
    Route::get('/analytics', [App\Http\Controllers\Provider\AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/export', [App\Http\Controllers\Provider\AnalyticsController::class, 'export'])->name('analytics.export');
});

    // Checkins
    Route::get('/checkins', [App\Http\Controllers\Provider\CheckinController::class, 'index'])->name('checkins.index');
    Route::get('/checkins/{scan}', [App\Http\Controllers\Provider\CheckinController::class, 'show'])->name('checkins.show');

    // Invoices
    Route::get('/invoices', [App\Http\Controllers\Provider\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [App\Http\Controllers\Provider\InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/download', [App\Http\Controllers\Provider\InvoiceController::class, 'download'])->name('invoices.download');

    // Staff
    Route::resource('staff', \App\Http\Controllers\Provider\StaffController::class)->except(['show']);
    Route::resource('suppliers', \App\Http\Controllers\Provider\SupplierController::class)->except(['show']);

    // AI Quotation
    Route::get('/quotation/create', [App\Http\Controllers\Provider\QuotationController::class, 'create'])->name('quotation.create');
    Route::post('/quotation/generate', [App\Http\Controllers\Provider\QuotationController::class, 'generate'])->name('quotation.generate');

    // Quotation Requests
Route::prefix('quotation-requests')->name('quotation-requests.')->group(function () {
    Route::get('/', [App\Http\Controllers\Provider\QuotationRequestController::class, 'index'])->name('index');
    Route::get('/{quotationRequest}', [App\Http\Controllers\Provider\QuotationRequestController::class, 'show'])->name('show');
    Route::post('/{quotationRequest}/generate', [App\Http\Controllers\Provider\QuotationRequestController::class, 'generateQuotation'])->name('generate');
    Route::post('/{quotationRequest}/send-email', [App\Http\Controllers\Provider\QuotationRequestController::class, 'sendQuotationEmail'])->name('send-email');

    // ✅ NEW ROUTES
    Route::get('/{quotationRequest}/edit', [App\Http\Controllers\Provider\QuotationRequestController::class, 'edit'])->name('edit');
    Route::put('/{quotationRequest}', [App\Http\Controllers\Provider\QuotationRequestController::class, 'update'])->name('update');
    Route::get('/{quotationRequest}/preview', [App\Http\Controllers\Provider\QuotationRequestController::class, 'preview'])->name('preview');
    Route::post('/{quotationRequest}/send', [App\Http\Controllers\Provider\QuotationRequestController::class, 'send'])->name('send');
});
});
// Provider profile page (old, but keep for now)
Route::get('/provider/{slug}', [ServiceController::class, 'providerProfile'])->name('public.provider.profile');
// =======================================
// 4. TRAVELER ROUTES (Phase 10 + Passport)
// =======================================
    Route::middleware(['auth'])->prefix('traveler')->name('traveler.')->group(function () {
        Route::get('/dashboard-v2', [\App\Http\Controllers\Traveler\DashboardV2Controller::class, 'index'])
            ->name('dashboard-v2')
            ->middleware('feature.flag:traveler_dashboard_v2');


        // Dashboard — 🆕 Redirect to V2 (user decision, legacy kept for zero regression)
        Route::get('/dashboard', function () {
            return redirect()->route('traveler.dashboard-v2');
        })->name('dashboard');
        // 🆕 Traveler notifications (in-app bell)
        Route::get('/notifications', [\App\Http\Controllers\Traveler\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\Traveler\NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
        Route::post('/notifications/read-all', [\App\Http\Controllers\Traveler\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        // 🆕 Show individual notification (for broadcast announcements)
        Route::get('/notifications/{id}', [\App\Http\Controllers\Traveler\NotificationController::class, 'show'])->name('notifications.show');
        // Ads — Traveler tracking
        Route::post('/ads/{ad}/impression', [\App\Http\Controllers\Traveler\AdController::class, 'impression'])->name('ads.impression');
        Route::get('/ads/{ad}/click', [\App\Http\Controllers\Traveler\AdController::class, 'click'])->name('ads.click');

        // Digital Trek Passport
        Route::get('/passport', [App\Http\Controllers\Traveler\PassportController::class, 'index'])->name('passport');
        Route::post('/passport/toggle', [App\Http\Controllers\Traveler\PassportController::class, 'toggleShare'])->name('passport.toggle');

        // Bookings — Index (MUST be before /bookings/{booking})
        Route::get('/bookings', [App\Http\Controllers\Traveler\BookingController::class, 'index'])->name('bookings.index');

        // Reviews — Index + Create + Store (Booking + Order)
        Route::get('/reviews', [\App\Http\Controllers\Traveler\ReviewController::class, 'index'])->name('reviews.index');
        // Booking-based reviews
        Route::get('/reviews/create/{booking}', [\App\Http\Controllers\Traveler\ReviewController::class, 'create'])->name('reviews.create');
        Route::post('/reviews/store/{booking}', [\App\Http\Controllers\Traveler\ReviewController::class, 'store'])->name('reviews.store');
        // 🆕 Order-based reviews (Restaurant, ArtCraft, Rental, Shop, Wholesale)
        Route::get('/reviews/create-order/{order}', [\App\Http\Controllers\Traveler\ReviewController::class, 'createOrder'])->name('reviews.create-order');
        Route::post('/reviews/store-order/{order}', [\App\Http\Controllers\Traveler\ReviewController::class, 'storeOrder'])->name('reviews.store-order');
        // 🆕 Edit / Update / Delete (24h window, pending only)
        Route::get('/reviews/{review}/edit', [\App\Http\Controllers\Traveler\ReviewController::class, 'edit'])->name('reviews.edit');
        Route::put('/reviews/{review}', [\App\Http\Controllers\Traveler\ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('/reviews/{review}', [\App\Http\Controllers\Traveler\ReviewController::class, 'destroy'])->name('reviews.destroy');

        // Bookings — Show + Invoice + Notify
        Route::get('/bookings/{booking}', [App\Http\Controllers\Traveler\BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/invoice', [App\Http\Controllers\Traveler\BookingController::class, 'downloadInvoice'])->name('bookings.invoice');
    Route::post('/bookings/{booking}/payment-notice', [App\Http\Controllers\Traveler\BookingController::class, 'notifyPayment'])->name('bookings.notifyPayment');

    // Cinematic Replay
    Route::get('/cinematic-replay', [App\Http\Controllers\Traveler\CinematicReplayController::class, 'index'])->name('cinematic-replay');

    // Media Upload (✅ यो सही छ)
Route::post('/checkpoint/upload', [App\Http\Controllers\Traveler\MediaUploadController::class, 'upload'])
    ->name('checkpoint.upload');
    // Delete Memory (✅ यो सही छ)
    Route::delete('/memory/delete', [App\Http\Controllers\Traveler\MediaUploadController::class, 'delete'])->name('memory.delete');

    // Journey Replay
    Route::get('/journey-replay', [App\Http\Controllers\Traveler\JourneyReplayController::class, 'index'])->name('journey-replay');

Route::post('/alert/{alert}/read', [App\Http\Controllers\Traveler\AlertController::class, 'markAsRead'])->name('alert.read');
    // =============================================
    // SHARE MANAGEMENT (Phase 13)
    // =============================================
    Route::post('/share/toggle/{booking}', [ShareController::class, 'toggleVisibility'])
        ->name('share.toggle');
    Route::post('/share/revoke/{booking}', [ShareController::class, 'revoke'])
        ->name('share.revoke');
    Route::post('/share/regenerate/{booking}', [ShareController::class, 'regenerateToken'])
        ->name('share.regenerate');
});

// =======================================
// 5. PUBLIC PASSPORT (Phase 6) – No auth required
// =======================================
Route::get('/passport/{publicId}', [App\Http\Controllers\Public\PassportController::class, 'show'])
    ->name('public.passport.show');

    // =============================================
// 10. PUBLIC JOURNEY REPLAY (Phase 13)
// =============================================
Route::get('/journey/replay/{token}', [PublicJourneyReplayController::class, 'show'])
    ->name('public.journey.replay');

Route::get('/journey/media/{token}/{filename}', [PublicJourneyReplayController::class, 'serveMedia'])
    ->name('public.journey.media');

Route::get('/journey/cinematic/{token}', [PublicJourneyReplayController::class, 'cinematic'])
    ->name('public.journey.cinematic');

// =======================================
// 7. ADMIN ROUTES (Super Admin)
// =======================================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        // Admin Notifications
            Route::get('/notifications', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/settings', [\App\Http\Controllers\Admin\NotificationSettingsController::class, 'index'])->name('notifications.settings');
        Route::post('/notifications/settings', [\App\Http\Controllers\Admin\NotificationSettingsController::class, 'update'])->name('notifications.settings.update');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Admin\NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\Admin\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

    // Manual Claim Tool (Phase 5C)
    Route::prefix('claims')->name('claims.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ClaimController::class, 'index'])->name('index');
        Route::get('/{type}/{id}', [\App\Http\Controllers\Admin\ClaimController::class, 'show'])->name('show');
        Route::post('/{type}/{id}/approve', [\App\Http\Controllers\Admin\ClaimController::class, 'approve'])->name('approve');
    });

    // Ads — Admin moderation
    Route::prefix('ads')->name('ads.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdController::class, 'index'])->name('index');
        Route::get('/{ad}', [\App\Http\Controllers\Admin\AdController::class, 'show'])->name('show');
        Route::post('/{ad}/approve', [\App\Http\Controllers\Admin\AdController::class, 'approve'])->name('approve');
        Route::post('/{ad}/reject', [\App\Http\Controllers\Admin\AdController::class, 'reject'])->name('reject');
        Route::patch('/{ad}/toggle', [\App\Http\Controllers\Admin\AdController::class, 'toggle'])->name('toggle');
        Route::delete('/{ad}', [\App\Http\Controllers\Admin\AdController::class, 'destroy'])->name('destroy');
        Route::get('/{ad}/analytics', [\App\Http\Controllers\Admin\AdController::class, 'analytics'])->name('analytics');
    });

    // Providers
    Route::get('/providers', [AdminProviderController::class, 'index'])->name('providers.index');
    Route::get('/providers/{provider}', [AdminProviderController::class, 'show'])->name('providers.show');
    Route::patch('/providers/{provider}/verify', [AdminProviderController::class, 'verify'])->name('providers.verify');
    Route::patch('/providers/{provider}/toggle', [AdminProviderController::class, 'toggleActive'])->name('providers.toggle');
    Route::patch('/providers/{provider}/code', [AdminProviderController::class, 'updateCode'])->name('providers.update-code');
    Route::delete('/providers/{provider}', [AdminProviderController::class, 'destroy'])->name('providers.destroy');

    // Users
    Route::resource('users', App\Http\Controllers\Admin\UserController::class)->except(['show']);
    Route::get('/users/{user}', [App\Http\Controllers\Admin\UserController::class, 'show'])->name('users.show');

    // Services
    Route::get('/services', [App\Http\Controllers\Admin\ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/{service}', [App\Http\Controllers\Admin\ServiceController::class, 'show'])->name('services.show');
    Route::post('/services/{service}/toggle', [App\Http\Controllers\Admin\ServiceController::class, 'toggleStatus'])->name('services.toggle');
    Route::delete('/services/{service}', [App\Http\Controllers\Admin\ServiceController::class, 'destroy'])->name('services.destroy');

    // Bookings
    Route::get('/bookings', [App\Http\Controllers\Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [App\Http\Controllers\Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/status', [App\Http\Controllers\Admin\BookingController::class, 'updateStatus'])->name('bookings.updateStatus');
    Route::delete('/bookings/{booking}', [App\Http\Controllers\Admin\BookingController::class, 'destroy'])->name('bookings.destroy');

    // Subscriptions
    Route::get('/subscriptions', [App\Http\Controllers\Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/{subscription}', [App\Http\Controllers\Admin\SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('/subscriptions/{subscription}/status', [App\Http\Controllers\Admin\SubscriptionController::class, 'updateStatus'])->name('subscriptions.updateStatus');
    Route::delete('/subscriptions/{subscription}', [App\Http\Controllers\Admin\SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

        // Plan Management (Admin)
    Route::get('/plans', [\App\Http\Controllers\Admin\PlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/{plan}/edit', [\App\Http\Controllers\Admin\PlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [\App\Http\Controllers\Admin\PlanController::class, 'update'])->name('plans.update');
      // Admin Broadcast / Announcements
    Route::get('/broadcast', [\App\Http\Controllers\Admin\BroadcastController::class, 'index'])->name('broadcast.index');
    Route::post('/broadcast', [\App\Http\Controllers\Admin\BroadcastController::class, 'send'])->name('broadcast.send');
        // CMS Pages
    Route::get('/pages', [\App\Http\Controllers\Admin\PageController::class, 'index'])->name('pages.index');
    Route::get('/pages/{page}/edit', [\App\Http\Controllers\Admin\PageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [\App\Http\Controllers\Admin\PageController::class, 'update'])->name('pages.update');

    // System Logs
    Route::get('/logs', [\App\Http\Controllers\Admin\LogController::class, 'index'])->name('logs.index');
    Route::post('/logs/clear', [\App\Http\Controllers\Admin\LogController::class, 'clear'])->name('logs.clear');  
    // Payments
        // PHASE 7D — Admin verify queue (must come BEFORE {payment} wildcard)
    Route::get('/payments/verify', [App\Http\Controllers\Admin\PaymentController::class, 'verifyQueue'])->name('payments.verify');
    Route::post('/payments/{payment}/approve', [App\Http\Controllers\Admin\PaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [App\Http\Controllers\Admin\PaymentController::class, 'reject'])->name('payments.reject');
    Route::get('/payments/{payment}/receipt', [App\Http\Controllers\Admin\PaymentController::class, 'serveReceipt'])->name('payments.receipt');
    Route::post('/payments/{payment}/mark-refunded', [App\Http\Controllers\Admin\PaymentController::class, 'markRefunded'])->name('payments.mark-refunded');
    // Platform payment methods (subscription payments)
    Route::resource('platform-payment-methods', App\Http\Controllers\Admin\PlatformPaymentMethodController::class)
        ->except(['show']);
    Route::post('/platform-payment-methods/{platformPaymentMethod}/toggle',
        [App\Http\Controllers\Admin\PlatformPaymentMethodController::class, 'toggle'])
        ->name('platform-payment-methods.toggle');

    Route::get('/payments', [App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [App\Http\Controllers\Admin\PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/refund', [App\Http\Controllers\Admin\PaymentController::class, 'refund'])->name('payments.refund');
    Route::delete('/payments/{payment}', [App\Http\Controllers\Admin\PaymentController::class, 'destroy'])->name('payments.destroy');

    // Reports
    Route::get('/reports', [App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/bookings', [App\Http\Controllers\Admin\ReportController::class, 'bookings'])->name('reports.bookings');
    Route::get('/reports/payments', [App\Http\Controllers\Admin\ReportController::class, 'payments'])->name('reports.payments');
    Route::get('/reports/providers', [App\Http\Controllers\Admin\ReportController::class, 'providers'])->name('reports.providers');

    // Settings
    Route::get('/settings', [App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');

    // Reviews (Phase 10)
    Route::get('/reviews', [App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/reviews/{review}', [App\Http\Controllers\Admin\ReviewController::class, 'show'])->name('reviews.show');
    Route::post('/reviews/{review}/approve', [App\Http\Controllers\Admin\ReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('/reviews/{review}/reject', [App\Http\Controllers\Admin\ReviewController::class, 'reject'])->name('reviews.reject');
    Route::delete('/reviews/{review}', [App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

    // Analytics (Phase 11)
    Route::get('/analytics', [App\Http\Controllers\Admin\AnalyticsController::class, 'index'])->name('analytics.index');

    // Admin Invoices
    Route::get('/invoices', [App\Http\Controllers\Admin\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [App\Http\Controllers\Admin\InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/download', [App\Http\Controllers\Admin\InvoiceController::class, 'download'])->name('invoices.download');
    Route::post('/invoices/{invoice}/status', [App\Http\Controllers\Admin\InvoiceController::class, 'updateStatus'])->name('invoices.update-status');

    // =======================================
    // ADMIN – Route Management (Phase 5)
    // =======================================
    Route::resource('routes', \App\Http\Controllers\Admin\RouteController::class);
    Route::resource('waypoints', \App\Http\Controllers\Admin\WaypointController::class);
    Route::resource('segments', \App\Http\Controllers\Admin\SegmentController::class);
    Route::resource('route-costs', \App\Http\Controllers\Admin\RouteCostController::class);

    // ═══════════════════════════════════════════
    // ADMIN RESCUE COMMAND CENTER (Phase 3)
    // ═══════════════════════════════════════════
    Route::prefix('rescue')->name('rescue.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\RescueCommandCenterController::class, 'index'])->name('index');
        Route::get('/sos/{sos}', [\App\Http\Controllers\Admin\RescueCommandCenterController::class, 'showSos'])->name('sos.show');
        Route::post('/sos/{sos}/dispatch', [\App\Http\Controllers\Admin\RescueCommandCenterController::class, 'manualDispatch'])->name('sos.dispatch');
        Route::get('/missions', [\App\Http\Controllers\Admin\RescueCommandCenterController::class, 'missions'])->name('missions');
        Route::get('/providers', [\App\Http\Controllers\Admin\RescueCommandCenterController::class, 'providers'])->name('providers');
        Route::get('/history', [\App\Http\Controllers\Admin\RescueCommandCenterController::class, 'history'])->name('history');
    });
        // ═══════════════════════════════════════════
    // ADMIN RESCUE DOCUMENTS VERIFICATION
    // ═══════════════════════════════════════════
    Route::prefix('rescue/documents')->name('rescue.documents.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\RescueDocumentsController::class, 'index'])->name('index');
        Route::get('/{providerId}/{index}/download', [\App\Http\Controllers\Admin\RescueDocumentsController::class, 'download'])->name('download');
        Route::post('/{providerId}/{index}/verify', [\App\Http\Controllers\Admin\RescueDocumentsController::class, 'verify'])->name('verify');
        Route::post('/{providerId}/{index}/reject', [\App\Http\Controllers\Admin\RescueDocumentsController::class, 'reject'])->name('reject');
    });
});

// =======================================
// 8. WEBHOOK ROUTES
// =======================================
// Stripe webhook route removed (Phase 7A — Stripe decommission)

// Redirect old agencies URL to new providers page
Route::get('/agencies', function () {
    return redirect()->route('public.providers.index', 301);
});

// =======================================
// 9. QR CODE & CHECK-IN ROUTES
// =======================================
// QR Code image generation
Route::get('/booking/qr/{booking}', function ($id) {
    $booking = Booking::findOrFail($id);
    $qrSecurityService = app(QrSecurityService::class);
    $secureUrl = $qrSecurityService->generateSecureQrUrl($booking);
    return response(QrCode::size(300)->generate($secureUrl))
           ->header('Content-Type', 'image/svg+xml');
})->name('booking.qr');


// QR Check-in Routes
Route::get('/scan/{booking}', [CheckinController::class, 'show'])->name('scan.checkin');
Route::post('/scan/{booking}', [CheckinController::class, 'checkin']);

// =======================================
// CURRENCY SWITCH (Multi-Currency Display)
// =======================================
Route::get('/currency/switch', function (Illuminate\Http\Request $request) {
    $currency = $request->input('currency', 'USD');
    $allowed = ['USD', 'NPR'];

    if (in_array($currency, $allowed)) {
        session(['display_currency' => $currency]);
    }

    return redirect()->back();
})->name('currency.switch');

// =======================================
// LANGUAGE SWITCH (Multi-Language Display)
// =======================================
Route::get('/lang/{locale}', function ($locale) {
    $allowed = ['en', 'hi', 'zh', 'np', 'ru'];
    if (in_array($locale, $allowed)) {
        session(['locale' => $locale]);
        Log::info('🔍 [Language Switch] Set session locale', ['locale' => $locale]);
    }
    return redirect()->back();
})->name('lang.switch');

// =======================================
// TIMEZONE SYNC (Guest + Auth)
// =======================================
Route::post('/api/set-timezone', function (\Illuminate\Http\Request $request) {
    $request->validate(['timezone' => 'required|string|timezone']);
    session(['guest_timezone' => $request->timezone]);
    return response()->json(['success' => true]);
})->name('set.guest.timezone');

// ✅ Planner Route – web middleware को session पाउँछ
Route::post('/api/planner/generate', [App\Http\Controllers\Api\PlannerController::class, 'generate'])->middleware('throttle:ai');

Route::get('/test-lang', function () {
    app()->setLocale('hi');
    return __('cost.daily_food_budget');
});

Route::post('/waitlist', [App\Http\Controllers\WaitlistController::class, 'store'])->name('waitlist.store');

// Public safety
Route::get('/travel-safety', [App\Http\Controllers\SafetyController::class, 'index'])->name('safety.index');
Route::get('/travel-safety/destination/{slug}', [App\Http\Controllers\SafetyController::class, 'destination'])->name('safety.destination');
Route::get('/travel-safety/incident/{id}', [App\Http\Controllers\SafetyController::class, 'incident'])->name('safety.incident');

// Traveler dashboard safety (auth required) — same controller, different layout
Route::middleware('auth')->prefix('traveler/safety')->name('traveler.safety.')->group(function () {
    Route::get('/', [App\Http\Controllers\SafetyController::class, 'index'])->name('index');
    Route::get('/destination/{slug}', [App\Http\Controllers\SafetyController::class, 'destination'])->name('destination');
    Route::get('/incident/{id}', [App\Http\Controllers\SafetyController::class, 'incident'])->name('incident');
});

// Safety Search API (AJAX)
Route::get('/safety/search', [App\Http\Controllers\SafetyController::class, 'searchDestination'])
    ->name('safety.search');

// API
Route::get('/api/safety/markers', [App\Http\Controllers\SafetyController::class, 'markers'])->middleware('throttle:api')->name('api.safety.markers');

// Admin safety (add to admin group)
Route::prefix('admin/safety')->name('admin.safety.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\SafetyController::class, 'dashboard'])->name('dashboard');
    Route::get('/incidents', [App\Http\Controllers\Admin\SafetyController::class, 'incidents'])->name('incidents');
    Route::post('/incident/{id}/verify', [App\Http\Controllers\Admin\SafetyController::class, 'verify'])->name('verify');
    Route::post('/incident/{id}/override', [App\Http\Controllers\Admin\SafetyController::class, 'override'])->name('override');
    Route::post('/incident/{primary}/merge', [App\Http\Controllers\Admin\SafetyController::class, 'merge'])->name('merge');
    Route::get('/sources', [App\Http\Controllers\Admin\SafetyController::class, 'sources'])->name('sources');
    Route::post('/sources', [App\Http\Controllers\Admin\SafetyController::class, 'storeSource'])->name('sources.store');
    Route::post('/sources/{id}/toggle', [App\Http\Controllers\Admin\SafetyController::class, 'toggleSource'])->name('sources.toggle');
    Route::get('/audit', [App\Http\Controllers\Admin\SafetyController::class, 'audit'])->name('audit');
});
// ═══════════════════════════════════════════════════════
// PHASE 4.2C — RESTAURANT CLAIM ROUTES
// Registered always; feature flag enforced via middleware
// (allows flag toggle without route cache rebuild)
// ═══════════════════════════════════════════════════════
Route::middleware(['auth', 'feature.flag:claim.restaurant_enabled'])
    ->prefix('traveler/restaurant')
    ->name('traveler.restaurant.')
    ->group(function () {
        Route::get('/claim', [\App\Http\Controllers\Traveler\RestaurantClaimController::class, 'showForm'])
            ->name('claim.form');
        Route::post('/claim/initiate', [\App\Http\Controllers\Traveler\RestaurantClaimController::class, 'initiate'])
            ->name('claim.initiate');
        Route::get('/claim/verify/{token}', [\App\Http\Controllers\Traveler\RestaurantClaimController::class, 'showVerify'])
            ->name('claim.verify.form');
        Route::post('/claim/verify/{token}', [\App\Http\Controllers\Traveler\RestaurantClaimController::class, 'verify'])
            ->name('claim.verify');
        Route::get('/claim/show/{order}', [\App\Http\Controllers\Traveler\RestaurantClaimController::class, 'show'])
            ->name('claim.show');
    });
// ═══════════════════════════════════════════════════════
// PHASE 4.2D — ADMIN RESTAURANT REISSUE
// ═══════════════════════════════════════════════════════
Route::middleware(['auth', 'admin'])->prefix('admin/restaurant/orders')->name('admin.restaurant.orders.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\RestaurantAdminController::class, 'index'])
        ->name('index');
    Route::get('/{order}/reissue', [\App\Http\Controllers\Admin\RestaurantAdminController::class, 'showReissue'])
        ->name('reissue.form');
    Route::post('/{order}/reissue', [\App\Http\Controllers\Admin\RestaurantAdminController::class, 'reissue'])
        ->name('reissue');
});
// ═══════════════════════════════════════════════════════
// PHASE 4.3 — TRANSPORT CLAIM ROUTES
// ═══════════════════════════════════════════════════════
Route::middleware(['auth', 'feature.flag:claim.transport_enabled'])
    ->prefix('traveler/transport')
    ->name('traveler.transport.')
    ->group(function () {
        Route::get('/claim', [\App\Http\Controllers\Traveler\TransportClaimController::class, 'showForm'])->name('claim.form');
        Route::post('/claim/initiate', [\App\Http\Controllers\Traveler\TransportClaimController::class, 'initiate'])->name('claim.initiate');
        Route::get('/claim/verify/{token}', [\App\Http\Controllers\Traveler\TransportClaimController::class, 'showVerify'])->name('claim.verify.form');
        Route::post('/claim/verify/{token}', [\App\Http\Controllers\Traveler\TransportClaimController::class, 'verify'])->name('claim.verify');
        Route::get('/claim/show/{booking}', [\App\Http\Controllers\Traveler\TransportClaimController::class, 'show'])->name('claim.show');
    });

// Traveler transport bookings — separate group (कोई feature flag नै)
Route::middleware(['auth'])
    ->prefix('traveler/transport/bookings')
    ->name('traveler.transport.bookings.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Traveler\TransportBookingController::class, 'index'])->name('index');
        Route::get('/{id}', [\App\Http\Controllers\Traveler\TransportBookingController::class, 'show'])->name('show');
        Route::post('/{id}/payment-proof', [\App\Http\Controllers\Traveler\TransportBookingController::class, 'uploadProof'])->name('payment-proof');
        Route::get('/{id}/receipt', [\App\Http\Controllers\Traveler\TransportBookingController::class, 'downloadReceipt'])->name('receipt');
        Route::get('/{id}/cancel', [\App\Http\Controllers\Traveler\TransportBookingController::class, 'showCancelForm'])->name('cancel-request');
        Route::post('/{id}/cancel', [\App\Http\Controllers\Traveler\TransportBookingController::class, 'requestCancel'])->name('cancel-request.store');
    });
// ═══ PHASE 4.4 — HOTEL CLAIM ROUTES ═══
Route::middleware(['auth', 'feature.flag:claim.hotel_enabled'])
    ->prefix('traveler/hotel')->name('traveler.hotel.')
    ->group(function () {
        Route::get('/claim', [\App\Http\Controllers\Traveler\HotelClaimController::class, 'showForm'])->name('claim.form');
        Route::post('/claim/initiate', [\App\Http\Controllers\Traveler\HotelClaimController::class, 'initiate'])->name('claim.initiate');
        Route::get('/claim/verify/{token}', [\App\Http\Controllers\Traveler\HotelClaimController::class, 'showVerify'])->name('claim.verify.form');
        Route::post('/claim/verify/{token}', [\App\Http\Controllers\Traveler\HotelClaimController::class, 'verify'])->name('claim.verify');
        Route::get('/claim/show/{booking}', [\App\Http\Controllers\Traveler\HotelClaimController::class, 'show'])->name('claim.show');
    });
// ═══ PHASE 4.5 — ARTCRAFT CLAIM ROUTES ═══
Route::middleware(['auth', 'feature.flag:claim.artcraft_enabled'])
    ->prefix('traveler/artcraft')->name('traveler.artcraft.')
    ->group(function () {
        Route::get('/claim', [\App\Http\Controllers\Traveler\ArtCraftClaimController::class, 'showForm'])->name('claim.form');
        Route::post('/claim/initiate', [\App\Http\Controllers\Traveler\ArtCraftClaimController::class, 'initiate'])->name('claim.initiate');
        Route::get('/claim/verify/{token}', [\App\Http\Controllers\Traveler\ArtCraftClaimController::class, 'showVerify'])->name('claim.verify.form');
        Route::post('/claim/verify/{token}', [\App\Http\Controllers\Traveler\ArtCraftClaimController::class, 'verify'])->name('claim.verify');
        Route::get('/claim/show/{order}', [\App\Http\Controllers\Traveler\ArtCraftClaimController::class, 'show'])->name('claim.show');
    });

// ═══════════════════════════════════════════════════════
// PHASE 5 — MONEYCHANGER CLAIM ROUTES
// ═══════════════════════════════════════════════════════
Route::middleware(['auth'])
    ->prefix('traveler/moneychanger')
    ->name('traveler.moneychanger.claim.')
    ->group(function () {
        Route::get('/claim', [\App\Http\Controllers\Traveler\MoneyChangerClaimController::class, 'showForm'])->name('form');
        Route::post('/claim/initiate', [\App\Http\Controllers\Traveler\MoneyChangerClaimController::class, 'initiate'])->name('initiate');
        Route::get('/claim/verify/{token}', [\App\Http\Controllers\Traveler\MoneyChangerClaimController::class, 'showVerify'])->name('verify.form');
        Route::post('/claim/verify/{token}', [\App\Http\Controllers\Traveler\MoneyChangerClaimController::class, 'verify'])->name('verify');
        Route::get('/claim/show/{tx}', [\App\Http\Controllers\Traveler\MoneyChangerClaimController::class, 'show'])->name('show');
    });

// ═══════════════════════════════════════════════════════
// PHASE 5 — INDIVIDUAL CLAIM ROUTES
// ═══════════════════════════════════════════════════════
Route::middleware(['auth'])
    ->prefix('traveler/individual')
    ->name('traveler.individual.claim.')
    ->group(function () {
        Route::get('/claim', [\App\Http\Controllers\Traveler\IndividualClaimController::class, 'showForm'])->name('form');
        Route::post('/claim/initiate', [\App\Http\Controllers\Traveler\IndividualClaimController::class, 'initiate'])->name('initiate');
        Route::get('/claim/verify/{token}', [\App\Http\Controllers\Traveler\IndividualClaimController::class, 'showVerify'])->name('verify.form');
        Route::post('/claim/verify/{token}', [\App\Http\Controllers\Traveler\IndividualClaimController::class, 'verify'])->name('verify');
        Route::get('/claim/show/{booking}', [\App\Http\Controllers\Traveler\IndividualClaimController::class, 'show'])->name('show');
    });