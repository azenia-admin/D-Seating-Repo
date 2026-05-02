@extends('layouts.organizer')

@section('title', 'All Orders')
@section('page_title', 'All Orders')
@section('page_subtitle', 'Orders across all your events.')

@section('content')
    @php
        $money = function (int $cents): string {
            return '$' . number_format($cents / 100, 2);
        };

        $statusOptions = [
            ''                    => 'All Statuses',
            'draft'               => 'Draft',
            'pending_payment'     => 'Pending Payment',
            'paid'                => 'Paid',
            'free'                => 'Free',
            'expired'             => 'Expired',
            'cancelled'           => 'Cancelled',
            'refunded'            => 'Refunded',
            'partially_refunded'  => 'Partially Refunded',
        ];

        $statusColors = [
            'paid'                => ['bg' => '#f0fdf4', 'text' => '#065f46', 'border' => '#bbf7d0'],
            'free'                => ['bg' => '#f0fdf4', 'text' => '#065f46', 'border' => '#bbf7d0'],
            'pending_payment'     => ['bg' => '#fffbeb', 'text' => '#92400e', 'border' => '#fde68a'],
            'draft'               => ['bg' => '#f8fafc', 'text' => '#475569', 'border' => '#e2e8f0'],
            'expired'             => ['bg' => '#f8fafc', 'text' => '#475569', 'border' => '#e2e8f0'],
            'cancelled'           => ['bg' => '#fef2f2', 'text' => '#991b1b', 'border' => '#fecaca'],
            'refunded'            => ['bg' => '#fef2f2', 'text' => '#991b1b', 'border' => '#fecaca'],
            'partially_refunded'  => ['bg' => '#fff7ed', 'text' => '#9a3412', 'border' => '#fed7aa'],
        ];
    @endphp

    <div class="page-container-tight">

        {{-- Filters --}}
        <div style="background:var(--color-surface);border:1px solid var(--color-border);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
            <form method="GET" action="{{ route('organizer.orders.index') }}" style="display:grid;grid-template-columns:1fr 1fr auto;gap:1rem;align-items:end;">
                <div>
                    <label style="display:block;font-size:0.8125rem;font-weight:600;color:var(--color-text);margin-bottom:0.375rem;" for="q">Search</label>
                    <input
                        class="input"
                        id="q"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        placeholder="Order number or QR code…"
                        style="width:100%;"
                    />
                </div>
                <div>
                    <label style="display:block;font-size:0.8125rem;font-weight:600;color:var(--color-text);margin-bottom:0.375rem;" for="status">Status</label>
                    <select class="select" id="status" name="status" style="width:100%;">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;gap:0.5rem;">
                    <button type="submit" class="btn-solid" style="white-space:nowrap;">Apply Filters</button>
                    <a href="{{ route('organizer.orders.index') }}" class="btn-ghost" style="white-space:nowrap;">Reset</a>
                </div>
            </form>
        </div>

        {{-- Table --}}
        <div style="background:var(--color-surface);border:1px solid var(--color-border);border-radius:12px;overflow:hidden;">
            <div style="padding:1.25rem 1.5rem;border-bottom:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;">
                <div>
                    <h3 style="font-size:1rem;font-weight:700;color:var(--color-text);margin:0;">Orders</h3>
                    <p style="font-size:0.8125rem;color:var(--color-muted);margin:0.2rem 0 0;">Latest orders across all events — sorted newest first.</p>
                </div>
                <span style="font-size:0.8125rem;color:var(--color-muted);">{{ $orders->total() }} total</span>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:var(--color-accent-soft);">
                            <th style="padding:0.75rem 1.25rem;text-align:left;font-size:0.75rem;font-weight:700;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.05em;white-space:nowrap;">Order</th>
                            <th style="padding:0.75rem 1.25rem;text-align:left;font-size:0.75rem;font-weight:700;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.05em;">Event</th>
                            <th style="padding:0.75rem 1.25rem;text-align:left;font-size:0.75rem;font-weight:700;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.05em;">Buyer</th>
                            <th style="padding:0.75rem 1.25rem;text-align:right;font-size:0.75rem;font-weight:700;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.05em;">Total</th>
                            <th style="padding:0.75rem 1.25rem;text-align:left;font-size:0.75rem;font-weight:700;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.05em;">Status</th>
                            <th style="padding:0.75rem 1.25rem;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $sc = $statusColors[$order->status] ?? ['bg' => '#f8fafc', 'text' => '#475569', 'border' => '#e2e8f0'];
                            @endphp
                            <tr style="border-top:1px solid var(--color-border);transition:background 0.15s;"
                                onmouseover="this.style.background='var(--color-accent-soft)'"
                                onmouseout="this.style.background=''">
                                <td style="padding:1rem 1.25rem;">
                                    <div style="font-weight:700;color:var(--color-text);font-size:0.9rem;">#{{ $order->order_number }}</div>
                                    <div style="font-size:0.75rem;color:var(--color-muted);margin-top:0.2rem;">{{ optional($order->created_at)->diffForHumans() }}</div>
                                </td>
                                <td style="padding:1rem 1.25rem;">
                                    <div style="font-size:0.875rem;font-weight:600;color:var(--color-text);">{{ $order->event?->name ?? '—' }}</div>
                                </td>
                                <td style="padding:1rem 1.25rem;">
                                    <div style="font-size:0.875rem;color:var(--color-text);">{{ $order->buyer?->email ?? '—' }}</div>
                                </td>
                                <td style="padding:1rem 1.25rem;text-align:right;">
                                    <div style="font-weight:700;color:var(--color-text);font-size:0.9rem;">{{ $money((int) $order->total_cents) }}</div>
                                </td>
                                <td style="padding:1rem 1.25rem;">
                                    <span style="display:inline-flex;align-items:center;padding:0.25rem 0.75rem;border-radius:999px;font-size:0.75rem;font-weight:600;background:{{ $sc['bg'] }};color:{{ $sc['text'] }};border:1px solid {{ $sc['border'] }};">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </td>
                                <td style="padding:1rem 1.25rem;text-align:right;">
                                    <div style="display:flex;gap:0.5rem;justify-content:flex-end;align-items:center;">
                                        @if ($order->event)
                                            <a href="{{ route('organizer.events.orders.index', $order->event) }}"
                                               style="font-size:0.8125rem;font-weight:600;color:var(--color-primary);text-decoration:none;"
                                               onmouseover="this.style.textDecoration='underline'"
                                               onmouseout="this.style.textDecoration='none'">
                                                View Event Orders
                                            </a>
                                        @endif
                                        @if (in_array($order->status, ['pending_payment', 'draft'], true) && $order->event)
                                            <form method="POST" action="{{ route('organizer.events.orders.mark-paid', [$order->event, $order]) }}" style="margin:0;">
                                                @csrf
                                                <button type="submit" class="btn-secondary" style="font-size:0.8125rem;padding:0.35rem 0.9rem;">Mark Paid</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding:3rem 1.5rem;text-align:center;">
                                    <div style="display:flex;flex-direction:column;align-items:center;gap:0.75rem;">
                                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="var(--color-muted)" stroke-width="1.5" style="opacity:0.5;"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/></svg>
                                        <p style="color:var(--color-muted);font-size:0.9375rem;margin:0;font-weight:500;">No orders found</p>
                                        <p style="color:var(--color-muted);font-size:0.8125rem;margin:0;">Try adjusting your filters, or create an event to start receiving orders.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);display:flex;justify-content:flex-end;">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
