@extends('layouts.organizer')


@section('content')
@php
    $money = fn(int $cents): string => '$' . number_format($cents / 100, 2);

    $statusColors = [
        'published' => ['bg' => 'var(--color-success-bg)',    'text' => 'var(--color-success-text)',  'border' => 'var(--color-success-border)'],
        'draft'     => ['bg' => 'var(--color-warning-bg)',    'text' => 'var(--color-warning-text)',  'border' => 'var(--color-warning-border)'],
        'cancelled' => ['bg' => 'var(--color-danger-bg)',     'text' => 'var(--color-danger-text)',   'border' => 'var(--color-danger-border)'],
        'completed' => ['bg' => 'var(--color-accent-soft)',   'text' => 'var(--color-accent-soft-text)', 'border' => 'var(--color-accent-mid)'],
    ];
    $orderStatusColors = [
        'paid'    => ['bg' => 'var(--color-success-bg)',  'text' => 'var(--color-success-text)',  'border' => 'var(--color-success-border)'],
        'free'    => ['bg' => 'var(--color-accent-soft)', 'text' => 'var(--color-accent-soft-text)', 'border' => 'var(--color-accent-mid)'],
        'pending' => ['bg' => 'var(--color-warning-bg)',  'text' => 'var(--color-warning-text)',  'border' => 'var(--color-warning-border)'],
        'failed'  => ['bg' => 'var(--color-danger-bg)',   'text' => 'var(--color-danger-text)',   'border' => 'var(--color-danger-border)'],
    ];

    $fillRate = $totalEvents > 0
        ? min(100, round(($upcomingEvents / max(1, $totalEvents)) * 100))
        : 0;
@endphp

<div class="page-container">

    {{-- ── Welcome banner ─────────────────────────────────────────────── --}}
    <div style="
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-hover) 100%);
        border-radius: 16px;
        padding: 1.75rem 2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
        flex-wrap: wrap;
        position: relative;
        overflow: hidden;
    ">
        {{-- Decorative blobs --}}
        <div aria-hidden="true" style="position:absolute;top:-30px;right:-30px;width:160px;height:160px;background:rgba(255,255,255,0.07);border-radius:50%;"></div>
        <div aria-hidden="true" style="position:absolute;bottom:-20px;right:120px;width:100px;height:100px;background:rgba(255,255,255,0.05);border-radius:50%;"></div>

        <div style="position:relative;">
            <div style="color:#fff;font-size:0.8rem;font-weight:600;margin-bottom:0.3rem;text-transform:uppercase;letter-spacing:0.06em;opacity:0.9;">
                {{ now()->format('l, F j, Y') }}
            </div>
            <h2 style="color:#fff;font-size:1.5rem;font-weight:700;margin:0;line-height:1.2;">
                Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }},
                {{ auth()->user()?->first_name ?? 'there' }}!
            </h2>
            <div style="color:#fff;font-size:0.875rem;margin-top:0.4rem;opacity:0.9;">
                You have <strong style="color:#fff;opacity:1;">{{ $upcomingEvents }}</strong> active {{ Str::plural('event', $upcomingEvents) }} running.
            </div>
        </div>

        <a href="{{ route('events.wizard.step1') }}" style="
            display:inline-flex;align-items:center;gap:0.5rem;
            background:rgba(255,255,255,0.18);
            color:#fff;
            border:1.5px solid rgba(255,255,255,0.35);
            padding:0.6rem 1.25rem;
            border-radius:10px;
            font-size:0.875rem;
            font-weight:600;
            text-decoration:none;
            transition:background 0.18s;
            position:relative;
            white-space:nowrap;
        " onmouseover="this.style.background='rgba(255,255,255,0.28)'"
           onmouseout="this.style.background='rgba(255,255,255,0.18)'">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
            New Event
        </a>
    </div>

    {{-- ── KPI cards ────────────────────────────────────────────────────── --}}
    <div class="kpi-grid-4">

        {{-- Total Events --}}
        <div style="background:var(--color-surface);border:1.5px solid var(--color-border);border-radius:14px;padding:1.5rem;display:flex;flex-direction:column;gap:0.75rem;transition:box-shadow 0.18s;"
             onmouseover="this.style.boxShadow='0 6px 24px rgba(13,148,136,0.1)'"
             onmouseout="this.style.boxShadow='none'">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <p style="font-size:0.78rem;font-weight:600;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.06em;">Total Events</p>
                <div style="width:36px;height:36px;border-radius:10px;background:var(--color-accent-soft);display:flex;align-items:center;justify-content:center;color:var(--color-primary);">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M6 5h12a2 2 0 012 2v13a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
                </div>
            </div>
            <div>
                <p style="font-size:2rem;font-weight:800;color:var(--color-text);line-height:1;">{{ number_format($totalEvents) }}</p>
                <p style="font-size:0.8rem;color:var(--color-muted);margin-top:0.25rem;">All time</p>
            </div>
        </div>

        {{-- Active Events --}}
        <div style="background:var(--color-surface);border:1.5px solid var(--color-border);border-radius:14px;padding:1.5rem;display:flex;flex-direction:column;gap:0.75rem;transition:box-shadow 0.18s;"
             onmouseover="this.style.boxShadow='0 6px 24px rgba(13,148,136,0.1)'"
             onmouseout="this.style.boxShadow='none'">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <p style="font-size:0.78rem;font-weight:600;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.06em;">Upcoming / Active</p>
                <div style="width:36px;height:36px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;color:#059669;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div>
                <p style="font-size:2rem;font-weight:800;color:var(--color-text);line-height:1;">{{ number_format($upcomingEvents) }}</p>
                <p style="font-size:0.8rem;color:var(--color-muted);margin-top:0.25rem;">Draft + published</p>
            </div>
            @if ($totalEvents > 0)
            <div>
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                    <span style="font-size:0.7rem;color:var(--color-muted);">Activity rate</span>
                    <span style="font-size:0.7rem;font-weight:700;color:var(--color-primary);">{{ $fillRate }}%</span>
                </div>
                <div style="background:var(--color-border);border-radius:100px;height:5px;overflow:hidden;">
                    <div style="background:linear-gradient(90deg,var(--color-primary),#14b8a6);width:{{ $fillRate }}%;height:100%;border-radius:100px;"></div>
                </div>
            </div>
            @endif
        </div>

        {{-- Revenue --}}
        <div style="background:var(--color-surface);border:1.5px solid var(--color-border);border-radius:14px;padding:1.5rem;display:flex;flex-direction:column;gap:0.75rem;transition:box-shadow 0.18s;"
             onmouseover="this.style.boxShadow='0 6px 24px rgba(13,148,136,0.1)'"
             onmouseout="this.style.boxShadow='none'">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <p style="font-size:0.78rem;font-weight:600;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.06em;">Total Revenue</p>
                <div style="width:36px;height:36px;border-radius:10px;background:#eff6ff;display:flex;align-items:center;justify-content:center;color:#2563eb;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                </div>
            </div>
            <div>
                <p style="font-size:2rem;font-weight:800;color:var(--color-text);line-height:1;">{{ $money((int) $totalRevenueCents) }}</p>
                <p style="font-size:0.8rem;color:var(--color-muted);margin-top:0.25rem;">Paid + free orders</p>
            </div>
        </div>

        {{-- Orders --}}
        <div style="background:var(--color-surface);border:1.5px solid var(--color-border);border-radius:14px;padding:1.5rem;display:flex;flex-direction:column;gap:0.75rem;transition:box-shadow 0.18s;"
             onmouseover="this.style.boxShadow='0 6px 24px rgba(13,148,136,0.1)'"
             onmouseout="this.style.boxShadow='none'">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <p style="font-size:0.78rem;font-weight:600;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.06em;">Total Orders</p>
                <div style="width:36px;height:36px;border-radius:10px;background:#fef3c7;display:flex;align-items:center;justify-content:center;color:#d97706;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21a4 4 0 00-4-4H7a4 4 0 00-4 4m16 0a4 4 0 00-3-3.87M7 7a4 4 0 118 0 4 4 0 01-8 0z"/></svg>
                </div>
            </div>
            <div>
                <p style="font-size:2rem;font-weight:800;color:var(--color-text);line-height:1;">{{ number_format($orders->count()) }}</p>
                <p style="font-size:0.8rem;color:var(--color-muted);margin-top:0.25rem;">Recent (last 10)</p>
            </div>
        </div>
    </div>

    {{-- ── Quick actions ────────────────────────────────────────────────── --}}
    <div>
        <h3 style="font-size:0.85rem;font-weight:700;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.07em;margin-bottom:1rem;">Quick Actions</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0.75rem;">
            @php $quickActions = [
                ['href' => route('events.wizard.step1'),            'label' => 'Create Event',      'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>',    'color' => 'var(--color-primary)',   'bg' => 'var(--color-accent-soft)'],
                ['href' => route('organizer.events.index'),         'label' => 'My Events',         'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M6 5h12a2 2 0 012 2v13a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>', 'color' => '#2563eb',               'bg' => '#eff6ff'],
                ['href' => route('organizer.analytics'),            'label' => 'Analytics',         'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m5 14V9m5 10V4m5 15v-7"/></svg>',   'color' => '#059669',               'bg' => '#f0fdf4'],
                ['href' => route('organizer.orders.index'),         'label' => 'Orders',            'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>', 'color' => '#d97706', 'bg' => '#fef3c7'],
            ];
            @endphp
            @foreach($quickActions as $qa)
            <a href="{{ $qa['href'] }}" style="
                display:flex;align-items:center;gap:0.75rem;
                background:var(--color-surface);
                border:1.5px solid var(--color-border);
                border-radius:12px;
                padding:1rem 1.1rem;
                text-decoration:none;
                color:var(--color-text);
                font-size:0.875rem;
                font-weight:600;
                transition:all 0.18s;
            " onmouseover="this.style.borderColor='{{ $qa['color'] }}';this.style.background='{{ $qa['bg'] }}';this.style.color='{{ $qa['color'] }}'"
               onmouseout="this.style.borderColor='var(--color-border)';this.style.background='var(--color-surface)';this.style.color='var(--color-text)'">
                <span style="color:{{ $qa['color'] }};">{!! $qa['icon'] !!}</span>
                {{ $qa['label'] }}
            </a>
            @endforeach
        </div>
    </div>

    {{-- ── Two-column: orders + events ──────────────────────────────────── --}}
    <div class="split-grid-2">

        {{-- Recent Orders --}}
        <div style="background:var(--color-surface);border:1.5px solid var(--color-border);border-radius:14px;overflow:hidden;">
            <div style="padding:1.25rem 1.5rem;border-bottom:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;">
                <div>
                    <h3 style="font-size:0.95rem;font-weight:700;color:var(--color-text);margin:0;">Recent Orders</h3>
                    <p style="font-size:0.78rem;color:var(--color-muted);margin:0.2rem 0 0;">Latest 10 orders across your events</p>
                </div>
                <a href="{{ route('organizer.orders.index') }}" style="font-size:0.78rem;font-weight:600;color:var(--color-primary);text-decoration:none;" onmouseover="this.style.color='var(--color-primary-hover)'" onmouseout="this.style.color='var(--color-primary)'">View all →</a>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:var(--color-page);">
                            <th style="padding:0.75rem 1.25rem;text-align:left;font-size:0.72rem;font-weight:600;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.06em;white-space:nowrap;">Order</th>
                            <th style="padding:0.75rem 1rem;text-align:left;font-size:0.72rem;font-weight:600;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.06em;">Total</th>
                            <th style="padding:0.75rem 1.25rem;text-align:left;font-size:0.72rem;font-weight:600;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.06em;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                        @php $osc = $orderStatusColors[$order->status] ?? $orderStatusColors['pending']; @endphp
                        <tr style="border-top:1px solid var(--color-border);transition:background 0.12s;"
                            onmouseover="this.style.background='var(--color-page)'"
                            onmouseout="this.style.background='transparent'">
                            <td style="padding:0.9rem 1.25rem;">
                                <div style="font-size:0.875rem;font-weight:600;color:var(--color-text);">#{{ $order->order_number }}</div>
                                <div style="font-size:0.72rem;color:var(--color-muted);margin-top:2px;">{{ optional($order->created_at)->diffForHumans() }}</div>
                            </td>
                            <td style="padding:0.9rem 1rem;">
                                <span style="font-size:0.875rem;font-weight:700;color:var(--color-text);">{{ $money((int) $order->total_cents) }}</span>
                            </td>
                            <td style="padding:0.9rem 1.25rem;">
                                <span style="display:inline-block;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.7rem;font-weight:600;background:{{ $osc['bg'] }};color:{{ $osc['text'] }};border:1px solid {{ $osc['border'] }};text-transform:capitalize;">
                                    {{ $order->status }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" style="padding:3rem 1.5rem;text-align:center;">
                                <div style="color:var(--color-muted);font-size:0.875rem;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 0.75rem;opacity:0.4;display:block;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    No orders yet
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent Events --}}
        <div style="background:var(--color-surface);border:1.5px solid var(--color-border);border-radius:14px;overflow:hidden;">
            <div style="padding:1.25rem 1.5rem;border-bottom:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;">
                <div>
                    <h3 style="font-size:0.95rem;font-weight:700;color:var(--color-text);margin:0;">Recent Events</h3>
                    <p style="font-size:0.78rem;color:var(--color-muted);margin:0.2rem 0 0;">Your latest 5 events</p>
                </div>
                <a href="{{ route('organizer.events.index') }}" style="font-size:0.78rem;font-weight:600;color:var(--color-primary);text-decoration:none;" onmouseover="this.style.color='var(--color-primary-hover)'" onmouseout="this.style.color='var(--color-primary)'">View all →</a>
            </div>
            <div>
                @forelse ($recentEvents as $event)
                @php $sc = $statusColors[$event->status] ?? $statusColors['draft']; @endphp
                <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;gap:1rem;transition:background 0.12s;"
                     onmouseover="this.style.background='var(--color-page)'"
                     onmouseout="this.style.background='transparent'">
                    <div style="min-width:0;flex:1;">
                        <div style="font-size:0.875rem;font-weight:600;color:var(--color-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            {{ $event->name }}
                        </div>
                        <div style="font-size:0.72rem;color:var(--color-muted);margin-top:2px;">
                            @if ($event->starts_at)
                                {{ $event->starts_at->format('M j, Y') }}
                            @else
                                Updated {{ optional($event->updated_at)->diffForHumans() ?? '—' }}
                            @endif
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:0.75rem;flex-shrink:0;">
                        <span style="display:inline-block;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.7rem;font-weight:600;background:{{ $sc['bg'] }};color:{{ $sc['text'] }};border:1px solid {{ $sc['border'] }};text-transform:capitalize;">
                            {{ $event->status }}
                        </span>
                        <a href="{{ route('organizer.events.edit', $event) }}" style="
                            display:inline-flex;align-items:center;
                            font-size:0.75rem;font-weight:600;
                            color:var(--color-text);
                            text-decoration:none;
                            padding:0.3rem 0.65rem;
                            border:1.5px solid var(--color-border);
                            border-radius:8px;
                            background:var(--color-surface);
                            transition:all 0.15s;
                        " onmouseover="this.style.background='var(--color-page)'"
                           onmouseout="this.style.background='var(--color-surface)'">
                            Event Details
                        </a>
                        <a href="{{ route('organizer.events.design', $event) }}" style="
                            display:inline-flex;align-items:center;
                            font-size:0.75rem;font-weight:600;
                            color:var(--color-primary);
                            text-decoration:none;
                            padding:0.3rem 0.65rem;
                            border:1.5px solid var(--color-accent-mid);
                            border-radius:8px;
                            background:var(--color-accent-soft);
                            transition:all 0.15s;
                        " onmouseover="this.style.background='var(--color-accent-mid)'"
                           onmouseout="this.style.background='var(--color-accent-soft)'">
                            Event Design
                        </a>
                        <a href="{{ route('events.dashboard', $event) }}" style="
                            display:inline-flex;align-items:center;gap:0.3rem;
                            font-size:0.75rem;font-weight:600;
                            color:var(--color-primary);
                            text-decoration:none;
                            padding:0.3rem 0.65rem;
                            border:1.5px solid var(--color-accent-mid);
                            border-radius:8px;
                            background:var(--color-accent-soft);
                            transition:all 0.15s;
                        " onmouseover="this.style.background='var(--color-accent-mid)'"
                           onmouseout="this.style.background='var(--color-accent-soft)'">
                            Manage
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
                @empty
                <div style="padding:3rem 1.5rem;text-align:center;color:var(--color-muted);font-size:0.875rem;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 0.75rem;opacity:0.4;display:block;"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M6 5h12a2 2 0 012 2v13a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
                    No events yet.
                    <a href="{{ route('events.wizard.step1') }}" style="color:var(--color-primary);font-weight:600;text-decoration:none;display:block;margin-top:0.4rem;">Create your first event →</a>
                </div>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
