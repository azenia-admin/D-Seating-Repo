@extends('layouts.organizer')

@section('title', 'Orders')
@section('page_title', 'Orders')
@section('page_subtitle', 'View and manage orders for this event.')

@php
    use App\Enums\OrganizerPermission;
    $canExportOrders = $organizerPerm?->allows(OrganizerPermission::ORDERS_EXPORT) ?? false;
@endphp

@section('page_actions')
    @if ($canExportOrders)
        <a
            href="{{ route('organizer.events.orders.export', ['event' => $event->id] + array_filter($filters)) }}"
            class="btn-secondary"
        >
            Export CSV
        </a>
    @endif
@endsection

@section('content')
    @php
        $money = function (int $cents): string {
            return '$' . number_format($cents / 100, 2);
        };
        $statusOptions = [
            '' => 'All',
            'draft' => 'Draft',
            'pending_payment' => 'Pending payment',
            'paid' => 'Paid',
            'free' => 'Free',
            'expired' => 'Expired',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
            'partially_refunded' => 'Partially refunded',
        ];
    @endphp

    <div class="page-container-tight">
        <x-admin.card title="{{ $event->name }}" description="Event context">
            <div class="text-sm text-slate-600">Slug: <span class="font-medium text-slate-900">{{ $event->slug }}</span></div>
        </x-admin.card>

        <x-admin.card title="Filters" description="Search and filter orders.">
            <form method="GET" action="{{ route('organizer.events.orders.index', $event) }}" class="filters-grid">
                <div>
                    <label class="form-label" for="q">Search</label>
                    <input class="input" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Order number or QR code" />
                </div>
                <div>
                    <label class="form-label" for="status">Status</label>
                    <select class="select" id="status" name="status">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filters-actions">
                    <button type="submit" class="btn-solid">Apply</button>
                    <a href="{{ route('organizer.events.orders.index', $event) }}" class="btn-ghost">Reset</a>
                </div>
            </form>
        </x-admin.card>

        <x-admin.table-shell title="Orders" description="Latest orders first.">
            <thead class="table-head">
                <tr>
                    <th class="table-th">Order</th>
                    <th class="table-th">Buyer</th>
                    <th class="table-th">Total</th>
                    <th class="table-th">Status</th>
                    <th class="px-6 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($orders as $order)
                    <tr class="table-row">
                        <td class="table-td-ink">
                            <div class="font-semibold">#{{ $order->order_number }}</div>
                            <div class="mt-1 text-xs text-slate-600">{{ optional($order->created_at)->diffForHumans() }}</div>
                        </td>
                        <td class="table-td">
                            {{ $order->buyer?->email ?? '—' }}
                        </td>
                        <td class="table-td-ink">{{ $money((int) $order->total_cents) }}</td>
                        <td class="table-td">{{ $order->status }}</td>
                        <td class="table-td">
                            <div class="table-actions">
                                @if (in_array($order->status, ['pending_payment', 'draft'], true))
                                    <form method="POST" action="{{ route('organizer.events.orders.mark-paid', [$event, $order]) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary">Mark paid</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="table-td" colspan="5">No orders found.</td>
                    </tr>
                @endforelse
            </tbody>

            <x-slot:footer>
                <div class="flex items-center justify-end">
                    {{ $orders->links() }}
                </div>
            </x-slot:footer>
        </x-admin.table-shell>
    </div>
@endsection

