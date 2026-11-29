@extends('layouts.public')

@section('title', $provider->name . ' — Currency Exchange')
@section('meta_description', 'Live currency exchange rates at ' . $provider->name . ' in ' . ($provider->address ?? 'Nepal') . '. ' . $rates->count() . ' currencies supported.')
@section('og_meta')
<meta property="og:title" content="{{ $provider->name }} — Currency Exchange">
<meta property="og:description" content="Live exchange rates for {{ $rates->count() }} currencies.">
@if($provider->cover_image)
<meta property="og:image" content="{{ Storage::url($provider->cover_image) }}">
@endif
@endsection

@section('content')
<style>
    *, *::before, *::after { box-sizing: border-box; }
    :root { --gold: #d97706; --gold-d: #b45309; --gold-soft: #fef3c7; --emerald: #059669; --emerald-soft: #d1fae5; }

    .mc-hero {
        position: relative;
        height: 340px;
        background: linear-gradient(135deg, #b45309, #d97706);
        background-size: cover;
        background-position: center;
        border-radius: 0 0 30px 30px;
        overflow: hidden;
    }
    .mc-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(0,0,0,0.15) 0%, rgba(0,0,0,0.70) 100%);
        border-radius: 0 0 30px 30px;
    }

    .mc-profile-wrap {
        max-width: 1100px;
        margin: -90px auto 40px;
        padding: 0 24px;
        position: relative;
        z-index: 10;
    }
    .mc-profile-card {
        background: #fff;
        border-radius: 24px;
        padding: 32px;
        box-shadow: 0 20px 50px rgba(0,0,0,0.10);
        display: flex;
        align-items: center;
        gap: 24px;
        flex-wrap: wrap;
        border: 1px solid #f3f4f6;
    }
    .mc-logo {
        width: 120px;
        height: 120px;
        border-radius: 24px;
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        color: var(--gold-d);
        flex-shrink: 0;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(217,119,6,0.25);
    }
    .mc-logo img { width: 100%; height: 100%; object-fit: cover; }

    .mc-info { flex: 1; min-width: 260px; }
    .mc-name { font-size: 32px; font-weight: 900; color: #111; margin: 0 0 8px; letter-spacing: -0.5px; line-height: 1.1; }
    .mc-location { font-size: 14px; color: #6b7280; margin: 0 0 12px; display: flex; align-items: center; gap: 6px; }
    .mc-badges { display: flex; gap: 8px; flex-wrap: wrap; }
    .mc-badge {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 6px 14px; border-radius: 20px;
        font-size: 12px; font-weight: 800; text-transform: uppercase;
    }
    .mc-badge.verified { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .mc-badge.license { background: var(--gold-soft); color: var(--gold-d); border: 1px solid #fde68a; }

    .mc-container { max-width: 1200px; margin: 0 auto; padding: 0 24px 60px; }
    .mc-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 32px; }
    @media (max-width: 992px) { .mc-layout { grid-template-columns: 1fr; gap: 24px; } }

    .mc-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 18px;
        padding: 28px;
        margin-bottom: 20px;
    }
    .mc-card h2 {
        font-size: 20px;
        font-weight: 900;
        color: #111;
        margin: 0 0 8px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .mc-card h2 i { color: var(--gold); }

    .mc-rates-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
    }
    .mc-rates-table thead th {
        text-align: left;
        font-size: 11px;
        font-weight: 800;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 10px 12px;
        border-bottom: 2px solid #f3f4f6;
    }
    .mc-rates-table thead th:nth-child(3),
    .mc-rates-table thead th:nth-child(4) { text-align: right; }
    .mc-rates-table tbody td {
        padding: 14px 12px;
        font-size: 14px;
        border-bottom: 1px solid #f9fafb;
    }
    .mc-rates-table tbody td:nth-child(3),
    .mc-rates-table tbody td:nth-child(4) { text-align: right; font-weight: 800; }
    .mc-rates-table tbody td:nth-child(3) { color: var(--emerald); }
    .mc-rates-table tbody td:nth-child(4) { color: var(--gold); }
    .mc-rates-table tbody tr:hover { background: #fafafa; }
    .mc-rates-table tbody tr:last-child td { border-bottom: none; }

    .mc-currency-flag { font-size: 24px; margin-right: 10px; }
    .mc-currency-code { font-weight: 800; color: #111; }
    .mc-currency-name { font-size: 12px; color: #6b7280; margin-top: 2px; }

    .mc-info-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #f3f4f6;
    }
    .mc-info-row:last-child { border-bottom: none; }
    .mc-info-icon {
        width: 38px; height: 38px;
        border-radius: 10px;
        background: var(--gold-soft);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gold-d);
        flex-shrink: 0;
    }
    .mc-info-label {
        font-size: 10px;
        font-weight: 800;
        color: #9ca3af;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    .mc-info-value {
        font-size: 13px;
        color: #111;
        font-weight: 700;
        word-break: break-word;
        line-height: 1.4;
    }
    .mc-info-value a { color: var(--gold-d); text-decoration: none; }
    .mc-info-value a:hover { text-decoration: underline; }

    .mc-cta-card {
        background: linear-gradient(135deg, #b45309, #d97706);
        color: #fff;
        border: none;
    }
    .mc-cta-card h2 { color: #fff; }
    .mc-cta-card h2 i { color: #fef3c7; }
    .mc-cta-card p { color: #fef3c7; font-size: 13px; line-height: 1.6; margin: 0 0 16px; }
    .mc-cta-btn {
        display: block;
        background: #fff;
        color: var(--gold-d);
        padding: 13px;
        border-radius: 10px;
        text-align: center;
        text-decoration: none;
        font-weight: 800;
        font-size: 14px;
        transition: 0.2s;
    }
    .mc-cta-btn:hover { background: #fef3c7; transform: translateY(-1px); }

    .mc-updated {
        font-size: 11px;
        color: #9ca3af;
        margin-top: 12px;
        text-align: right;
        font-style: italic;
    }

    .mc-empty {
        background: #f8fafc;
        border: 2px dashed #e5e7eb;
        border-radius: 18px;
        padding: 40px 20px;
        text-align: center;
        color: #94a3b8;
    }
    .mc-empty i { font-size: 40px; color: #cbd5e1; margin-bottom: 10px; display: block; }
    .mc-empty p { font-size: 14px; margin: 0; }

    @media (max-width: 640px) {
        .mc-name { font-size: 24px; }
        .mc-hero { height: 240px; }
        .mc-rates-table thead th, .mc-rates-table tbody td { padding: 10px 6px; font-size: 13px; }
        .mc-currency-flag { font-size: 20px; margin-right: 6px; }
    }
</style>

{{-- HERO --}}
<div class="mc-hero" style="background-image: url('{{ $provider->cover_image ? Storage::url($provider->cover_image) : 'https://images.unsplash.com/photo-1580519542036-c47de6196ba5?q=80&w=1600' }}');"></div>

{{-- PROFILE CARD --}}
<div class="mc-profile-wrap">
    <div class="mc-profile-card">
        <div class="mc-logo">
            @if($provider->logo_url)
                <img src="{{ Storage::url($provider->logo_url) }}" alt="{{ $provider->name }}">
            @else
                💱
            @endif
        </div>
        <div class="mc-info">
            <h1 class="mc-name">{{ $provider->name }}</h1>
            <p class="mc-location">
                <i class="fas fa-map-marker-alt" style="color:var(--gold);"></i>
                {{ $provider->address ?? 'Nepal' }}
            </p>
            <div class="mc-badges">
                @if($provider->verification_status === 'verified')
                    <span class="mc-badge verified"><i class="fas fa-shield-alt"></i> Verified Exchange</span>
                @endif
                @if($detail?->license_number)
                    <span class="mc-badge license"><i class="fas fa-id-card"></i> License: {{ $detail->license_number }}</span>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- MAIN --}}
<div class="mc-container">
    <div class="mc-layout">

        {{-- LEFT: Rates --}}
        <div>
            <div class="mc-card">
                <h2><i class="fas fa-chart-line"></i> Live Exchange Rates</h2>
                <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px;">
                    Rates are in Nepalese Rupees (NPR). Buy = we buy foreign currency from you. Sell = we sell foreign currency to you.
                </p>

                @if($rates->isEmpty())
                    <div class="mc-empty">
                        <i class="fas fa-coins"></i>
                        <p>No exchange rates available at the moment. Please contact us directly.</p>
                    </div>
                @else
                    <table class="mc-rates-table">
                        <thead>
                            <tr>
                                <th>Currency</th>
                                <th>We Buy (NPR)</th>
                                <th>We Sell (NPR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rates as $r)
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;">
                                            <span class="mc-currency-flag">{{ $r->flag_emoji ?? '💵' }}</span>
                                            <div>
                                                <div class="mc-currency-code">{{ $r->currency_code }}</div>
                                                <div class="mc-currency-name">{{ $r->currency_name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ number_format($r->buy_rate, 2) }}</td>
                                    <td>{{ number_format($r->sell_rate, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if($lastUpdated)
                        <div class="mc-updated">
                            <i class="fas fa-clock"></i> Last updated: {{ \Carbon\Carbon::parse($lastUpdated)->format('M d, Y') }}
                        </div>
                    @endif
                @endif
            </div>

            @if($detail?->supported_currencies && count($detail->supported_currencies) > 0)
            <div class="mc-card">
                <h2><i class="fas fa-globe"></i> All Supported Currencies</h2>
                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px;">
                    @foreach($detail->supported_currencies as $c)
                        <span style="padding: 6px 14px; border-radius: 20px; background: var(--gold-soft); color: var(--gold-d); font-size: 12px; font-weight: 800;">{{ $c }}</span>
                    @endforeach
                </div>
            </div>
            @endif

            @if($provider->description)
            <div class="mc-card">
                <h2><i class="fas fa-info-circle"></i> About</h2>
                <p style="font-size: 14px; color: #4b5563; line-height: 1.7; margin: 0;">{{ $provider->description }}</p>
            </div>
            @endif
        </div>

        {{-- RIGHT: Contact --}}
        <div>
            <div class="mc-card">
                <h2><i class="fas fa-address-card"></i> Contact</h2>

                @if($provider->contact_phone)
                <div class="mc-info-row">
                    <div class="mc-info-icon"><i class="fas fa-phone"></i></div>
                    <div style="flex:1;">
                        <div class="mc-info-label">Phone</div>
                        <div class="mc-info-value"><a href="tel:{{ $provider->contact_phone }}">{{ $provider->contact_phone }}</a></div>
                    </div>
                </div>
                @endif

                @if($provider->contact_email)
                <div class="mc-info-row">
                    <div class="mc-info-icon"><i class="fas fa-envelope"></i></div>
                    <div style="flex:1;">
                        <div class="mc-info-label">Email</div>
                        <div class="mc-info-value"><a href="mailto:{{ $provider->contact_email }}">{{ $provider->contact_email }}</a></div>
                    </div>
                </div>
                @endif

                @if($provider->website)
                <div class="mc-info-row">
                    <div class="mc-info-icon"><i class="fas fa-globe"></i></div>
                    <div style="flex:1;">
                        <div class="mc-info-label">Website</div>
                        <div class="mc-info-value"><a href="{{ $provider->website }}" target="_blank" rel="noopener">{{ $provider->website }}</a></div>
                    </div>
                </div>
                @endif

                @if($provider->address)
                <div class="mc-info-row">
                    <div class="mc-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div style="flex:1;">
                        <div class="mc-info-label">Address</div>
                        <div class="mc-info-value">{{ $provider->address }}</div>
                    </div>
                </div>
                @endif
            </div>

            <div class="mc-card mc-cta-card">
                <h2><i class="fas fa-headset"></i> Visit Us Today</h2>
                <p>Walk in for the best rates. No appointment needed — we're ready to exchange your currency now.</p>
                @if($provider->contact_phone)
                <a href="tel:{{ $provider->contact_phone }}" class="mc-cta-btn">
                    <i class="fas fa-phone"></i> Call Now
                </a>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection