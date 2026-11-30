<!DOCTYPE html>
<html lang="en">
<head>
    <!-- ========== FAVICON ========== -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico?v=3') }}">
    <link rel="icon" type="image/png" sizes="128x128" href="{{ asset('favicon-128x128.png?v=3') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon-64x64.png?v=3') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png?v=3') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png?v=3') }}">
    <meta name="theme-color" content="#2563eb">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel | TravelAI Nepal')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <style>
        body { font-family: 'Inter', sans-serif; background: #f9fafb; }
        .sidebar-link { transition: all 0.2s ease; }
        .sidebar-link:hover { background: #f3f4f6; }
        .sidebar-link.active { background: #eff6ff; color: #2563eb; }
        .stat-card { transition: all 0.2s ease; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .admin-footer { border-top: 1px solid #e5e7eb; background: white; padding: 0.75rem 1.5rem; }
    </style>

<!-- ADMIN MOBILE SIDEBAR FIX -->
<style id="admin-mobile-sidebar-fix">
    /* Mobile: Sidebar slides in from left */
    @media (max-width: 1023px) {
        #adminSidebar {
            position: fixed !important;
            top: 0;
            left: 0;
            bottom: 0;
            height: 100vh !important;
            z-index: 50 !important;
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
            width: 16rem !important; /* Same as w-64 */
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
        }
        #adminSidebar.open {
            transform: translateX(0) !important;
        }
        /* Ensure main content takes full width on mobile */
        .flex-1.flex.flex-col.overflow-hidden {
            width: 100vw !important;
        }
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('adminSidebarOverlay');
        const hamburger = document.getElementById('adminHamburger');

        if (hamburger && sidebar && overlay) {
            hamburger.addEventListener('click', function() {
                sidebar.classList.add('open');
                overlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden'; // Prevent background scroll
            });

            overlay.addEventListener('click', function() {
                sidebar.classList.remove('open');
                overlay.classList.add('hidden');
                document.body.style.overflow = '';
            });
        }
    });
</script>

<!-- ADMIN HEADER CLEAN FIX -->
<style id="admin-header-clean-fix">
@media (max-width: 1023px) {
    /* 1. Hide duplicate logo in header (Sidebar has one) */
    header .flex.items-center.space-x-3 > img[alt="TravelAI Nepal"] {
        display: none !important;
    }

    /* 2. Reduce header padding for more room */
    header {
        padding: 10px 12px !important;
    }

    /* 3. Make the "Dashboard" title smaller */
    header h1 {
        font-size: 15px !important;
        font-weight: 700 !important;
        margin-left: 4px !important;
        max-width: 140px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    /* 4. Add proper spacing between right-side items */
    header .flex.items-center.gap-3 {
        gap: 8px !important;
        margin-left: auto !important;
    }

    /* 5. Make admin name smaller (keep the icon) */
    header .flex.items-center.gap-3 > span {
        font-size: 12px !important;
        max-width: 90px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    /* 6. Notification bell icon - slightly smaller */
    header #adminNotifToggle {
        padding: 6px !important;
    }
    header #adminNotifToggle i {
        font-size: 16px !important;
    }

    /* 7. Ensure left section doesn't push too hard */
    header .flex.items-center.space-x-3 {
        gap: 4px !important;
        min-width: 0 !important;
        flex: 1 !important;
        overflow: hidden !important;
    }
}
</style>

<!-- ADMIN 3 ISSUES FIX -->
<style id="admin-3-issues-fix">
@media (max-width: 1023px) {
    /* 1. Shrink Sidebar Width */
    #adminSidebar {
        width: 220px !important; /* Reduced from 256px (w-64) */
    }
    #adminSidebar .sidebar-link {
        font-size: 13px !important;
        padding: 8px 10px !important;
    }

    /* 2. Notification Panel - Center on screen (No left cut-off) */
    #adminNotifPanel {
        position: fixed !important;
        top: 65px !important;
        left: 50% !important;
        right: auto !important;
        transform: translateX(-50%) !important;
        width: 90vw !important;
        max-width: 340px !important;
        z-index: 99999 !important;
        box-sizing: border-box !important;
    }
}
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const profileToggle = document.getElementById('adminProfileToggle');
        const profilePanel = document.getElementById('adminProfilePanel');
        const profileWrapper = document.getElementById('adminProfileWrapper');

        if (profileToggle && profilePanel) {
            profileToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                profilePanel.classList.toggle('hidden');
                // Close notification if open
                const notifPanel = document.getElementById('adminNotifPanel');
                if (notifPanel) notifPanel.classList.add('hidden');
            });

            document.addEventListener('click', function(e) {
                if (!profileWrapper.contains(e.target)) {
                    profilePanel.classList.add('hidden');
                }
            });
        }
    });
</script>
</head>
<body>
    <div id="adminSidebarOverlay" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>
    <div class="flex h-screen">
        <!-- ===== SIDEBAR ===== -->
        <div id="adminSidebar" class="w-64 bg-white border-r shadow-sm p-4 flex flex-col overflow-y-auto">
            <!-- 🔥 LOGO (Text + Icon → Image + Text) -->
            <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-2 mb-6">
                <img src="{{ asset('images/logo.png') }}"
                     alt="TravelAI Nepal"
                     class="h-10 w-auto">
                <span class="font-bold text-gray-800 text-lg">TravelAI Admin</span>
            </a>

            <!-- Navigation -->
            <nav class="flex-1 space-y-1">
                @if(Route::has('admin.dashboard'))
                <a href="{{ route('admin.dashboard') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="fas fa-chart-line w-5"></i>
                    <span>Dashboard</span>
                </a>
                @endif

                @if(Route::has('admin.providers.index'))
                <a href="{{ route('admin.providers.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.providers.*') ? 'active' : '' }}">
                    <i class="fas fa-building w-5"></i>
                    <span>Providers</span>
                </a>

                @if(Route::has('admin.claims.index'))
                <a href="{{ route('admin.claims.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.claims.*') ? 'active' : '' }}">
                    <i class="fas fa-user-check w-5 text-indigo-500"></i>
                    <span class="flex-1">Manual Claims</span>
                </a>
                @endif
                                <!-- Ads Moderation -->
                <a href="{{ route('admin.ads.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                    <i class="fas fa-bullhorn text-amber-500 w-5 text-center"></i>
                    <span class="flex-1">{{ __('messages.ads_admin_menu') }}</span>
                </a>
                @endif

                @if(Route::has('admin.users.index'))
                <a href="{{ route('admin.users.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="fas fa-users w-5"></i>
                    <span>Users</span>
                </a>
                @endif

                <!-- ===== SAFETY SECTION (Phase 6) ===== -->
@if(Route::has('admin.safety.dashboard'))
<div class="border-t border-gray-200 my-2 pt-2">
    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1">Safety</p>

    <a href="{{ route('admin.safety.dashboard') }}"
       class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.safety.*') ? 'active' : '' }}">
        <i class="fas fa-shield-alt w-5"></i>
        <span>Safety Dashboard</span>
    </a>

    <a href="{{ route('admin.safety.incidents') }}"
       class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.safety.incidents') ? 'active' : '' }}">
        <i class="fas fa-exclamation-triangle w-5"></i>
        <span>Incidents</span>
    </a>

    <a href="{{ route('admin.safety.sources') }}"
       class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.safety.sources') ? 'active' : '' }}">
        <i class="fas fa-rss w-5"></i>
        <span>Sources</span>
    </a>

    <a href="{{ route('admin.safety.audit') }}"
       class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.safety.audit') ? 'active' : '' }}">
        <i class="fas fa-history w-5"></i>
        <span>Audit Log</span>
    </a>
                {{-- 🚨 Rescue Section (Collapsible) --}}
        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9;">
            <a href="#" class="sidebar-link flex items-center justify-between px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100"
               onclick="toggleRescueMenu(event); return false;">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-truck-medical w-5 text-red-500"></i>
                    <span>Rescue Command Center</span>
                </div>
                <i class="fas fa-chevron-down" id="rescueChevron" style="font-size:10px; transition: transform 0.3s ease; color:#94a3b8;"></i>
            </a>

            <div id="rescueSubMenu" style="display: none; padding-left: 28px; margin-top: 2px; border-left: 2px solid #e2e8f0; margin-left: 22px;">
                <a href="{{ route('admin.rescue.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.rescue.index') ? 'active' : '' }}"
                   style="display:block; padding:6px 12px; font-size:12.5px; color:#64748b; text-decoration:none; border-radius:6px;">Overview</a>
                <a href="{{ route('admin.rescue.documents.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.rescue.documents.*') ? 'active' : '' }}"
                   style="display:block; padding:6px 12px; font-size:12.5px; color:#64748b; text-decoration:none; border-radius:6px;">Document Verification</a>
                <a href="{{ route('admin.rescue.missions') }}"
                   class="sidebar-link {{ request()->routeIs('admin.rescue.missions') ? 'active' : '' }}"
                   style="display:block; padding:6px 12px; font-size:12.5px; color:#64748b; text-decoration:none; border-radius:6px;">Active Missions</a>
                <a href="{{ route('admin.rescue.providers') }}"
                   class="sidebar-link {{ request()->routeIs('admin.rescue.providers') ? 'active' : '' }}"
                   style="display:block; padding:6px 12px; font-size:12.5px; color:#64748b; text-decoration:none; border-radius:6px;">Rescue Providers</a>
                <a href="{{ route('admin.rescue.history') }}"
                   class="sidebar-link {{ request()->routeIs('admin.rescue.history') ? 'active' : '' }}"
                   style="display:block; padding:6px 12px; font-size:12.5px; color:#64748b; text-decoration:none; border-radius:6px;">Dispatch History</a>
            </div>
        </div>
</div>
@endif

                @if(Route::has('admin.services.index'))
                <a href="{{ route('admin.services.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.services.*') ? 'active' : '' }}">
                    <i class="fas fa-list w-5"></i>
                    <span>Services</span>
                </a>
                @endif

                @if(Route::has('admin.bookings.index'))
                <a href="{{ route('admin.bookings.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                    <i class="fas fa-calendar-check w-5"></i>
                    <span>Bookings</span>
                </a>
                @endif

                @if(Route::has('admin.reviews.index'))
                <a href="{{ route('admin.reviews.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                    <i class="fas fa-star w-5"></i>
                    <span>Reviews</span>
                </a>
                @endif

                @if(Route::has('admin.subscriptions.index'))
                <a href="{{ route('admin.subscriptions.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">
                    <i class="fas fa-crown w-5"></i>
                    <span>Subscriptions</span>
                </a>
                @endif

                @if(Route::has('admin.plans.index'))
                <a href="{{ route('admin.plans.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}">
                    <i class="fas fa-layer-group w-5"></i>
                    <span>Plans</span>
                </a>
                @endif
                  @if(Route::has('admin.broadcast.index'))
                  <a href="{{ route('admin.broadcast.index') }}"
                     class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.broadcast.*') ? 'active' : '' }}">
                      <i class="fas fa-bullhorn w-5"></i>
                      <span>Announcements</span>
                  </a>
                  @endif

                  @if(Route::has('admin.notifications.settings'))
                  <a href="{{ route('admin.notifications.settings') }}"
                     class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.notifications.settings*') ? 'active' : '' }}">
                      <i class="fas fa-cog w-5"></i>
                      <span>Notification Settings</span>
                  </a>
                  @endif
                                    @if(Route::has('admin.pages.index'))
                  <a href="{{ route('admin.pages.index') }}"
                     class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
                      <i class="fas fa-file-alt w-5"></i>
                      <span>Content Pages</span>
                  </a>
                  @endif

                  @if(Route::has('admin.logs.index'))
                  <a href="{{ route('admin.logs.index') }}"
                     class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}">
                      <i class="fas fa-terminal w-5"></i>
                      <span>System Logs</span>
                  </a>
                  @endif
                  
                                @if(Route::has('admin.payments.index'))
                <a href="{{ route('admin.payments.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.payments.index') || request()->routeIs('admin.payments.show') ? 'active' : '' }}">
                    <i class="fas fa-credit-card w-5"></i>
                    <span>Payments</span>
                </a>
                @endif

                @if(Route::has('admin.payments.verify'))
                <a href="{{ route('admin.payments.verify') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.payments.verify') ? 'active' : '' }}">
                    <i class="fas fa-shield-alt w-5"></i>
                    <span>Verify Payments</span>
                    @php $pendingCount = \App\Models\Payment::where('status', 'pending_verification')->count(); @endphp
                    @if($pendingCount > 0)
                        <span class="ml-auto text-xs bg-orange-500 text-white rounded-full px-2 py-0.5">{{ $pendingCount }}</span>
                    @endif
                </a>
                @endif

                @if(Route::has('admin.platform-payment-methods.index'))
                <a href="{{ route('admin.platform-payment-methods.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.platform-payment-methods.*') ? 'active' : '' }}">
                    <i class="fas fa-university w-5"></i>
                    <span>Platform Payment Methods</span>
                </a>
                @endif

    @if(Route::has('admin.invoices.index'))
    <a href="{{ route('admin.invoices.index') }}"
       class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.invoices.*') ? 'active' : '' }}">
        <i class="fas fa-file-invoice w-5"></i>
        <span>Invoices</span>
    </a>
    @endif

    <!-- Route Management Section -->
<a href="{{ route('admin.routes.index') }}" class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.routes.*') ? 'active' : '' }}">
    <i class="fas fa-route w-5"></i>
    <span>Routes</span>
</a>
<a href="{{ route('admin.waypoints.index') }}" class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.waypoints.*') ? 'active' : '' }}">
    <i class="fas fa-map-pin w-5"></i>
    <span>Waypoints</span>
</a>
<a href="{{ route('admin.segments.index') }}" class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.segments.*') ? 'active' : '' }}">
    <i class="fas fa-link w-5"></i>
    <span>Segments</span>
</a>
<a href="{{ route('admin.route-costs.index') }}" class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.route-costs.*') ? 'active' : '' }}">
    <i class="fas fa-dollar-sign w-5"></i>
    <span>Route Costs</span>
</a>


                @if(Route::has('admin.reports.index'))
                <a href="{{ route('admin.reports.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                    <i class="fas fa-file-alt w-5"></i>
                    <span>Reports</span>
                </a>
                @endif

                @if(Route::has('admin.settings.index'))
                <a href="{{ route('admin.settings.index') }}"
                   class="sidebar-link flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <i class="fas fa-cog w-5"></i>
                    <span>Settings</span>
                </a>
                @endif
            </nav>

            <!-- Logout -->
            <form method="POST" action="{{ route('logout') }}" class="mt-auto">
                @csrf
                <button type="submit" class="flex items-center space-x-2 w-full px-3 py-2 text-left text-red-600 hover:bg-red-50 rounded-lg">
                    <i class="fas fa-sign-out-alt w-5"></i>
                    <span>Logout</span>
                </button>
            </form>
        </div>

        <!-- ===== MAIN CONTENT ===== -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header (Logo + Admin Name) -->
            <header class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm">
        <div class="flex items-center space-x-3">
        <button type="button" id="adminHamburger" class="lg:hidden text-gray-600 hover:text-gray-900 mr-2" aria-label="Open menu">
            <i class="fas fa-bars text-xl"></i>
        </button>
        <img src="{{ asset('images/logo.png') }}"
             alt="TravelAI Nepal"
             class="h-8 w-auto">
        <h1 class="text-xl font-semibold text-gray-800">@yield('header', 'Admin Panel')</h1>
    </div>
    <div class="flex items-center gap-3">
        {{-- Admin Notification Bell --}}
        <div class="relative" id="adminNotifWrapper">
            <button type="button" id="adminNotifToggle" class="relative text-gray-700 hover:text-blue-600 p-2 cursor-pointer">
                <i class="fas fa-bell text-lg"></i>
                <span id="adminNotifBadge" class="hidden absolute top-0 right-0 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold text-white bg-red-500 rounded-full">0</span>
            </button>
            <div id="adminNotifPanel" class="hidden absolute right-0 mt-2 w-80 bg-white border border-gray-200 rounded-lg shadow-lg z-50 max-h-96 overflow-y-auto">
                <div class="px-4 py-3 border-b flex justify-between items-center">
                    <h3 class="font-semibold text-gray-800">Admin Alerts</h3>
                    <a href="#" id="adminNotifMarkAll" class="text-xs text-blue-600 hover:underline">Mark all read</a>
                </div>
                <div id="adminNotifList">
                    <p class="p-4 text-sm text-gray-500 text-center">No alerts</p>
                </div>
            </div>
        </div>
        <div class="relative" id="adminProfileWrapper">
            <button type="button" id="adminProfileToggle" class="flex items-center gap-2 text-sm text-gray-600 focus:outline-none">
                <i class="fas fa-user-circle text-lg"></i>
                <span class="hidden sm:inline">{{ Auth::user()->name ?? 'Admin' }}</span>
                <i class="fas fa-chevron-down text-xs text-gray-400"></i>
            </button>
            <div id="adminProfilePanel" class="hidden absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-lg shadow-lg z-50">
                <div class="px-4 py-3 border-b">
                    <p class="text-sm font-semibold text-gray-800 truncate">{{ Auth::user()->name ?? 'Admin' }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ Auth::user()->email ?? '' }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

            <!-- Main Content -->
            <main class="flex-1 overflow-y-auto p-6">
                @if(session('success'))
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-3 mb-4 rounded">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-3 mb-4 rounded">{{ session('error') }}</div>
                @endif
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="border-t border-gray-200 bg-white px-6 py-3 flex justify-between items-center text-xs text-gray-500">
                <span>© {{ date('Y') }} TravelAI Nepal · All rights reserved.</span>
                <span>TravelAI OS v1.0</span>
            </footer>
        </div>
    </div>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const wrapper = document.getElementById('adminNotifWrapper');
    const toggle = document.getElementById('adminNotifToggle');
    const panel = document.getElementById('adminNotifPanel');
    const badge = document.getElementById('adminNotifBadge');
    const list = document.getElementById('adminNotifList');
    const markAll = document.getElementById('adminNotifMarkAll');

    if (!wrapper) return;

    async function fetchAlerts() {
        try {
            const res = await fetch('{{ route('admin.notifications.index') }}', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();

            if (data.unread_count > 0) {
                badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }

            if (data.notifications.length === 0) {
                list.innerHTML = '<p class="p-4 text-sm text-gray-500 text-center">No alerts</p>';
            } else {
                list.innerHTML = data.notifications.map(n => `
                    <a href="${n.url}" data-id="${n.id}" class="admin-notif-item block px-4 py-3 border-b hover:bg-gray-50 ${n.read ? 'bg-white' : 'bg-blue-50'}">
                        <p class="text-xs font-semibold text-gray-800">${n.title}</p>
                        <p class="text-sm text-gray-600 mt-0.5">${n.message}</p>
                        <p class="text-xs text-gray-400 mt-1">${n.created_at}</p>
                    </a>
                `).join('');

                list.querySelectorAll('.admin-notif-item').forEach(item => {
                    item.addEventListener('click', async function() {
                        await fetch(`{{ url('admin/notifications') }}/${this.dataset.id}/read`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                        });
                    });
                });
            }
        } catch (e) {
            console.error('Admin notif fetch error:', e);
        }
    }

    toggle.addEventListener('click', function(e) {
        e.stopPropagation();
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) fetchAlerts();
    });

    document.addEventListener('click', function(e) {
        if (!wrapper.contains(e.target)) panel.classList.add('hidden');
    });

    markAll.addEventListener('click', async function(e) {
        e.preventDefault();
        await fetch('{{ route('admin.notifications.mark-all-read') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        });
        fetchAlerts();
    });

    fetchAlerts();
    setInterval(fetchAlerts, 30000);
});
</script>

    @stack('scripts')


<script>
    function toggleRescueMenu(event) {
        if (event) event.preventDefault();
        var submenu = document.getElementById('rescueSubMenu');
        var chevron = document.getElementById('rescueChevron');
        if (!submenu || !chevron) return;

        if (submenu.style.display === 'none' || submenu.style.display === '') {
            submenu.style.display = 'block';
            chevron.style.transform = 'rotate(180deg)';
        } else {
            submenu.style.display = 'none';
            chevron.style.transform = 'rotate(0deg)';
        }
    }

    // Auto-expand submenu if current page is any rescue page
    document.addEventListener('DOMContentLoaded', function () {
        if (window.location.pathname.indexOf('/admin/rescue') !== -1) {
            var submenu = document.getElementById('rescueSubMenu');
            var chevron = document.getElementById('rescueChevron');
            if (submenu) submenu.style.display = 'block';
            if (chevron) chevron.style.transform = 'rotate(180deg)';
        }
    });
</script>
</body>
</html>