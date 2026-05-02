@extends('layouts.admin')

@section('title', 'Organizer Dashboard')
@section('page_title', 'Organizer Dashboard')
@section('page_subtitle', ($organizer->name ?: 'Organizer').' overview')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm text-slate-600">
                <span class="font-semibold text-slate-900">{{ $organizer->email }}</span>
                <span class="mx-2">·</span>
                <span class="{{ (bool) $organizer->is_active ? 'text-emerald-700' : 'text-rose-700' }} font-semibold">
                    {{ (bool) $organizer->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.organizers.edit', $organizer->id) }}" class="btn-secondary">Edit organizer</a>
                <a href="{{ route('admin.organizers.index') }}" class="btn-secondary">Back to organizers</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-admin.card title="Events" description="Total created">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ (int) $eventsCount }}</p>
            </x-admin.card>
            <x-admin.card title="Published events" description="Currently published">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ (int) $publishedEventsCount }}</p>
            </x-admin.card>
            <x-admin.card title="Orders" description="Across organizer events">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ (int) $ordersCount }}</p>
            </x-admin.card>
            <x-admin.card title="Revenue" description="Paid + partially refunded orders">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">${{ number_format(((int) $paidRevenueCents) / 100, 2) }}</p>
            </x-admin.card>
        </div>

        <x-admin.table-shell title="Recent events" description="Latest events created by this organizer">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Event</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Starts at</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Created</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($recentEvents as $evt)
                    <tr class="transition-colors hover:bg-slate-50/80">
                        <td class="px-6 py-4 text-sm font-semibold text-slate-900">{{ $evt->name }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline((string) $evt->status) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">
                            {{ $evt->starts_at ? \Illuminate\Support\Carbon::parse($evt->starts_at)->format('M j, Y g:i A') : '—' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">
                            {{ \Illuminate\Support\Carbon::parse($evt->created_at)->format('M j, Y g:i A') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-600">No events yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>
    </div>
@endsection

