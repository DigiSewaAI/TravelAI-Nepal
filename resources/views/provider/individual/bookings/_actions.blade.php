@php
    $timeline = [
        'pending'   => ['Pending',    '#fef4e2', '#b45309'],
        'confirmed' => ['Confirmed',  '#dbeafe', '#1d4ed8'],
        'completed' => ['Completed',  '#d1fae5', '#065f46'],
        'cancelled' => ['Cancelled',  '#fee2e2', '#b91c1c'],
    ];
    $steps = ['pending', 'confirmed', 'completed'];
    $currentIdx = array_search($booking->status, $steps);
    if ($currentIdx === false) { $currentIdx = -1; }
    $isCancelled = $booking->status === 'cancelled';
    [$sLabel, $sBg, $sFg] = $timeline[$booking->status] ?? ['Unknown', '#f3f4f6', '#6b7280'];
@endphp

{{-- Status Timeline --}}
<div style="background:var(--card,#fff);border:1px solid var(--line,#e7eaf3);border-radius:18px;padding:22px;margin-bottom:18px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h3 style="font-size:14px;font-weight:800;color:var(--text,#111827);margin:0;">Booking Status</h3>
        <span style="padding:5px 12px;border-radius:8px;background:{{ $sBg }};color:{{ $sFg }};font-size:11px;font-weight:800;text-transform:uppercase;">{{ $sLabel }}</span>
    </div>

    @if(!$isCancelled)
    <div style="display:flex;gap:0;overflow-x:auto;padding-bottom:6px;">
        @foreach($steps as $idx => $step)
        @php
            $isDone = $idx <= $currentIdx;
            $isCurrent = $idx === $currentIdx;
            $bg = $isDone ? '#6366f1' : '#e5e7eb';
            $fg = $isDone ? '#fff' : '#9ca3af';
        @endphp
        <div style="flex:1;min-width:110px;text-align:center;position:relative;">
            <div style="width:34px;height:34px;border-radius:50%;background:{{ $bg }};color:{{ $fg }};display:inline-flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;{{ $isCurrent ? 'box-shadow:0 0 0 4px rgba(99,102,241,.2);' : '' }}">
                {{ $idx + 1 }}
            </div>
            <div style="font-size:11px;font-weight:{{ $isCurrent ? '800' : '600' }};color:{{ $isCurrent ? '#6366f1' : ($isDone ? '#374151' : '#9ca3af') }};margin-top:6px;text-transform:capitalize;">{{ $step }}</div>
            @if($idx < count($steps) - 1)
            <div style="position:absolute;top:17px;left:calc(50% + 22px);right:calc(-50% + 22px);height:2px;background:{{ $idx < $currentIdx ? '#6366f1' : '#e5e7eb' }};"></div>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    {{-- Timestamps --}}
    <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:14px;padding-top:14px;border-top:1px solid #f3f4f6;">
        @if($booking->created_at)
            <div style="font-size:11px;color:#6b7280;"><strong>Created:</strong> {{ $booking->created_at->format('M d, Y H:i') }}</div>
        @endif
        @if($booking->confirmed_at)
            <div style="font-size:11px;color:#1d4ed8;"><strong>Confirmed:</strong> {{ $booking->confirmed_at->format('M d, Y H:i') }}</div>
        @endif
        @if($booking->completed_at)
            <div style="font-size:11px;color:#065f46;"><strong>Completed:</strong> {{ $booking->completed_at->format('M d, Y H:i') }}</div>
        @endif
        @if($booking->cancelled_at)
            <div style="font-size:11px;color:#b91c1c;"><strong>Cancelled:</strong> {{ $booking->cancelled_at->format('M d, Y H:i') }}</div>
        @endif
    </div>
</div>

{{-- Action Buttons --}}
@if(in_array($booking->status, ['pending', 'confirmed']))
<div style="background:var(--card,#fff);border:1px solid var(--line,#e7eaf3);border-radius:18px;padding:22px;margin-bottom:18px;">
    <h3 style="font-size:14px;font-weight:800;color:var(--text,#111827);margin:0 0 14px;">Actions</h3>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        @if($booking->status === 'pending')
            <form method="POST" action="{{ route('provider.individual.bookings.confirm', $booking) }}" style="margin:0;">
                @csrf @method('PATCH')
                <button type="submit" style="padding:11px 22px;background:#6366f1;color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:800;cursor:pointer;font-family:inherit;">
                    ✓ Confirm Booking
                </button>
            </form>
        @elseif($booking->status === 'confirmed')
            <form method="POST" action="{{ route('provider.individual.bookings.complete', $booking) }}" style="margin:0;">
                @csrf @method('PATCH')
                <button type="submit" style="padding:11px 22px;background:#059669;color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:800;cursor:pointer;font-family:inherit;">
                    ✓ Mark Complete
                </button>
            </form>
        @endif
    </div>
</div>
@endif