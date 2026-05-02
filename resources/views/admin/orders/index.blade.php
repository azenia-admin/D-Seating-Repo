@extends('layouts.admin')

@section('title', __('Orders'))
@section('page_title', __('Orders'))
@section('page_subtitle', __('All transactions across every event'))

@section('content')
    @php
        $filterControl =
            'h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
        $btnPrimary =
            'inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-md bg-slate-900 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-slate-800';
        $btnSecondary =
            'inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50';
    @endphp

    <div class="mx-auto max-w-7xl space-y-8">
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <form method="GET" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                    <div class="xl:col-span-2">
                        <label class="sr-only" for="q">{{ __('Search') }}</label>
                        <input
                            id="q"
                            name="q"
                            type="text"
                            value="{{ $q }}"
                            placeholder="{{ __('Order #, Stripe ID, buyer email, event…') }}"
                            class="{{ $filterControl }}"
                        />
                    </div>
                    <div>
                        <label class="sr-only" for="status">{{ __('Status') }}</label>
                        <select id="status" name="status" class="{{ $filterControl }}">
                            <option value="">{{ __('All statuses') }}</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st }}" @selected($status === $st)>{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="xl:col-span-2">
                        <label class="sr-only" for="event_id">{{ __('Event') }}</label>
                        <select id="event_id" name="event_id" class="{{ $filterControl }}">
                            <option value="">{{ __('All events') }}</option>
                            @foreach ($eventsForFilter as $ev)
                                <option value="{{ $ev->id }}" @selected((string) $eventId === (string) $ev->id)>{{ $ev->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 md:col-span-2 xl:col-span-5">
                        <button type="submit" class="{{ $btnPrimary }}">{{ __('Filter') }}</button>
                        <a href="{{ route('admin.orders.index') }}" class="{{ $btnSecondary }}">{{ __('Reset') }}</a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-700">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Order') }}</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Event') }}</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Buyer') }}</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Status') }}</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Total') }}</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Created') }}</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-600"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($orders as $o)
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-6 py-4 align-top font-mono text-xs text-slate-900">{{ $o->order_number }}</td>
                                <td class="px-6 py-4 align-top">
                                    @if ($o->event)
                                        <a class="font-medium text-sky-800 hover:underline" href="{{ route('admin.events.show', $o->event_id) }}">
                                            {{ $o->event->name }}
                                        </a>
                                    @else
                                        <span class="text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 align-top text-sm text-slate-700">
                                    @if ($o->buyer)
                                        <div>{{ $o->buyer->email }}</div>
                                        @if ($o->buyer->first_name || $o->buyer->last_name)
                                            <div class="mt-0.5 text-xs text-slate-500">
                                                {{ trim(($o->buyer->first_name ?? '').' '.($o->buyer->last_name ?? '')) }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium capitalize text-slate-800">
                                        {{ \Illuminate\Support\Str::headline(str_replace('_', ' ', (string) $o->status)) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 align-top tabular-nums text-slate-900">
                                    ${{ number_format(((int) $o->total_cents) / 100, 2) }}
                                </td>
                                <td class="px-6 py-4 align-top text-sm text-slate-600">
                                    {{ optional($o->created_at)->format('M j, Y g:i A') ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-right align-top">
                                    <a class="text-sm font-medium text-sky-800 hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ __('View') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-14 text-center text-sm text-slate-600">{{ __('No orders match your filters.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50/80 px-6 py-4">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
@endsection
