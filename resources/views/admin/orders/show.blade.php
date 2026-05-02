@extends('layouts.admin')

@section('title', __('Order :num', ['num' => $order->order_number]))
@section('page_title', __('Order'))
@section('page_subtitle', $order->order_number)

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.orders.index') }}" class="btn-secondary">{{ __('Back to orders') }}</a>
            @if ($order->event_id)
                <a href="{{ route('admin.events.show', $order->event_id) }}" class="btn-secondary">{{ __('Event in admin') }}</a>
            @endif
        </div>

        <x-admin.table-shell title="{{ __('Summary') }}" description="{{ __('Read-only inspection') }}">
            <tbody class="divide-y divide-slate-200 bg-white">
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Status') }}</td>
                    <td class="px-6 py-3 text-sm text-slate-900">{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', (string) $order->status)) }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Order type') }}</td>
                    <td class="px-6 py-3 text-sm text-slate-900">{{ \Illuminate\Support\Str::headline((string) ($order->order_type ?? '')) ?: '—' }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Payment') }}</td>
                    <td class="px-6 py-3 text-sm text-slate-900">{{ \Illuminate\Support\Str::headline((string) ($order->payment_method ?? '')) ?: '—' }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Event') }}</td>
                    <td class="px-6 py-3 text-sm text-slate-900">
                        @if ($order->event)
                            <a class="font-medium text-sky-800 hover:underline" href="{{ route('admin.events.show', $order->event_id) }}">{{ $order->event->name }}</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Buyer') }}</td>
                    <td class="px-6 py-3 text-sm text-slate-900">
                        @if ($order->buyer)
                            <div>{{ $order->buyer->email }}</div>
                            @if ($order->buyer->first_name || $order->buyer->last_name)
                                <div class="mt-1 text-xs text-slate-600">{{ trim(($order->buyer->first_name ?? '').' '.($order->buyer->last_name ?? '')) }}</div>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Subtotal') }}</td>
                    <td class="px-6 py-3 text-sm tabular-nums text-slate-900">${{ number_format(((int) $order->subtotal_cents) / 100, 2) }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Discount') }}</td>
                    <td class="px-6 py-3 text-sm tabular-nums text-slate-900">${{ number_format(((int) $order->discount_cents) / 100, 2) }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Fees') }}</td>
                    <td class="px-6 py-3 text-sm tabular-nums text-slate-900">${{ number_format(((int) $order->fee_cents) / 100, 2) }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Total') }}</td>
                    <td class="px-6 py-3 text-sm tabular-nums font-semibold text-slate-900">${{ number_format(((int) $order->total_cents) / 100, 2) }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Amount paid') }}</td>
                    <td class="px-6 py-3 text-sm tabular-nums text-slate-900">${{ number_format(((int) $order->amount_paid_cents) / 100, 2) }}</td>
                </tr>
                @if ($order->stripe_payment_intent_id)
                    <tr>
                        <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Stripe PaymentIntent') }}</td>
                        <td class="px-6 py-3 font-mono text-xs text-slate-900">{{ $order->stripe_payment_intent_id }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="px-6 py-3 text-sm font-medium text-slate-700">{{ __('Created') }}</td>
                    <td class="px-6 py-3 text-sm text-slate-900">{{ optional($order->created_at)->format('M j, Y g:i A T') ?? '—' }}</td>
                </tr>
            </tbody>
        </x-admin.table-shell>

        <x-admin.table-shell title="{{ __('Line items') }}" description="{{ __('Tickets and seats') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Item') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Seat') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Unit') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Line status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($order->lines as $line)
                    <tr>
                        <td class="px-6 py-3 text-sm text-slate-900">{{ $line->ticket_name_snapshot ?? $line->ticketType?->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-sm text-slate-700">{{ $line->seat_title_snapshot ?? '—' }}</td>
                        <td class="px-6 py-3 text-sm tabular-nums text-slate-900">${{ number_format(((int) $line->unit_price_cents) / 100, 2) }}</td>
                        <td class="px-6 py-3 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline((string) ($line->status ?? '')) ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-600">{{ __('No line items.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>
    </div>
@endsection
