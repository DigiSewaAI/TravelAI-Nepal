@extends('layouts.admin')

@section('title', 'Notification Settings')

@section('content')
<div style="max-width:900px;margin:0 auto;padding:20px;">

    <div style="margin-bottom:20px;">
        <h1 style="font-size:24px;font-weight:900;color:#111;margin:0 0 6px;">Notification Preferences</h1>
        <p style="font-size:14px;color:#6b7280;margin:0;">Choose which admin notifications you want to receive. Changes apply to your account only.</p>
    </div>

    @if(session('success'))
        <div style="background:#d1fae5;color:#065f46;padding:14px 18px;border-radius:10px;margin-bottom:16px;font-weight:700;border:1px solid #6ee7b7;">
            ✓ {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.notifications.settings.update') }}">
        @csrf

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
            <table style="width:100%;border-collapse:collapse;">
                <thead style="background:#f9fafb;">
                    <tr>
                        <th style="text-align:left;padding:14px 18px;font-size:11px;font-weight:800;color:#6b7280;text-transform:uppercase;">Notification</th>
                        <th style="text-align:center;padding:14px 18px;font-size:11px;font-weight:800;color:#6b7280;text-transform:uppercase;width:120px;">In-App Bell</th>
                        <th style="text-align:center;padding:14px 18px;font-size:11px;font-weight:800;color:#6b7280;text-transform:uppercase;width:120px;">Email</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $key => $label)
                        @php
                            $pref = $preferences[$key] ?? ['in_app' => true, 'email' => true];
                        @endphp
                        <tr style="border-top:1px solid #f3f4f6;">
                            <td style="padding:14px 18px;">
                                <div style="font-size:14px;font-weight:700;color:#111;">{{ $label }}</div>
                                <div style="font-size:11px;color:#9ca3af;margin-top:2px;">category: <code style="background:#f3f4f6;padding:1px 6px;border-radius:4px;">{{ $key }}</code></div>
                            </td>
                            <td style="text-align:center;padding:14px 18px;">
                                <input type="checkbox" name="prefs[{{ $key }}][in_app]" value="1"
                                       {{ $pref['in_app'] ? 'checked' : '' }}
                                       style="width:20px;height:20px;cursor:pointer;">
                            </td>
                            <td style="text-align:center;padding:14px 18px;">
                                <input type="checkbox" name="prefs[{{ $key }}][email]" value="1"
                                       {{ $pref['email'] ? 'checked' : '' }}
                                       style="width:20px;height:20px;cursor:pointer;">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:20px;display:flex;gap:12px;justify-content:flex-end;">
            <a href="{{ route('admin.notifications.index') }}"
               style="padding:11px 22px;background:#fff;border:1px solid #e5e7eb;border-radius:10px;color:#374151;text-decoration:none;font-weight:700;font-size:13px;">
                Cancel
            </a>
            <button type="submit"
                    style="padding:11px 24px;background:#059669;color:#fff;border:none;border-radius:10px;font-weight:800;font-size:13px;cursor:pointer;">
                Save Preferences
            </button>
        </div>
    </form>

</div>
@endsection