@extends('layouts.organizer')

@section('title', 'Ticket Types — ' . $event->name)
@section('page_title', $event->name)
@section('page_subtitle', 'Ticket Types')

@php
    use App\Enums\OrganizerPermission;
    $canManageTicketTypes = $organizerPerm?->allows(OrganizerPermission::TICKETS_MANAGE) ?? false;
    // Same rule as event dashboard “Ticket Types” shortcut: registration module on, or no module list (legacy = all on).
    $mods = is_array($event->modules) ? array_values(array_unique(array_filter(array_map('strtolower', array_map('strval', $event->modules))))) : [];
    $hasModuleConfig = count($mods) > 0;
    $registrationEnabled = ! $hasModuleConfig || in_array('registration', $mods, true);
@endphp

@section('page_actions')
   
    @if ($canManageTicketTypes)
        <a
            href="{{ route('events.ticket-types.create', $event) }}"
            class="btn-solid"
        >
            + Add Ticket Type
        </a>
    @endif
@endsection

@section('content')
    @php
        $readOnlyOrganizerTicketTypes = ! $canManageTicketTypes;
        $btnEdit   = 'inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50';
        $btnDelete = 'inline-flex h-9 items-center gap-1.5 rounded-md border border-red-200 bg-white px-3 text-sm font-medium text-red-700 transition-colors hover:bg-red-50 disabled:pointer-events-none disabled:opacity-40';
    @endphp

    <div class="page-stack">
        @if ($readOnlyOrganizerTicketTypes)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
                {{ __('View-only: you can review ticket types. Someone with ticket management access can add or change them.') }}
            </div>
        @endif
        {{-- Breadcrumb / back nav --}}
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('events.dashboard', $event) }}" class="hover:text-slate-800">Dashboard</a>
            <span>/</span>
            <span class="text-slate-800">Ticket Types</span>
        </div>

        @include('events.ticket-types.partials.venue-map-card')

        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-700">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600">Name</th>
                            <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600">Price</th>
                            <th class="hidden px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600 sm:table-cell">Quantity</th>
                            <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($ticketTypes as $tt)
                            @php
                                $hasSold = $tt->quantity_sold > 0;
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-6 py-4 align-middle">
                                    <div class="font-medium text-slate-900">{{ $tt->name }}</div>
                                    @if ($tt->description)
                                        <div class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(trim(strip_tags($tt->description)), 160) }}</div>
                                    @endif
                                    @if ($tt->seat_enabled && (int) ($tt->venue_seats_count ?? 0) === 0)
                                        <div class="mt-2 rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-900" role="status">
                                            Reserved-seat ticket types need seats on the <strong>published</strong> map assigned to this type in the venue designer before they can go live. This type cannot be active until that mapping exists.
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 align-middle font-medium tabular-nums text-slate-900">
                                    ${{ $tt->price }}
                                </td>
                                <td class="hidden px-6 py-4 align-middle sm:table-cell">
                                    <span class="tabular-nums text-slate-700">
                                        {{ $tt->quantity_total ?? '∞' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 align-middle">
                                    @if ($tt->is_active)
                                        <span class="inline-flex rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Active</span>
                                    @else
                                        <span class="inline-flex rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-medium text-slate-500">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right align-middle">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        @unless ($readOnlyOrganizerTicketTypes)
                                            <a href="{{ route('events.ticket-types.edit', [$event, $tt]) }}" class="{{ $btnEdit }}">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path d="M13.586 3.586a2 2 0 112.828 2.828l-8.5 8.5a1 1 0 01-.39.242l-3 1a1 1 0 01-1.265-1.265l1-3a1 1 0 01.242-.39l8.5-8.5z" />
                                                </svg>
                                                <span class="hidden sm:inline">Edit</span>
                                            </a>
                                            @if ($hasSold)
                                                <button
                                                    type="button"
                                                    class="{{ $btnDelete }}"
                                                    disabled
                                                    title="Cannot delete — this ticket type has sold orders."
                                                >
                                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H3a1 1 0 100 2h1v10a2 2 0 002 2h8a2 2 0 002-2V6h1a1 1 0 100-2h-2V3a1 1 0 00-1-1H6zm2 5a1 1 0 012 0v8a1 1 0 11-2 0V7zm5 0a1 1 0 10-2 0v8a1 1 0 102 0V7z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span class="hidden sm:inline">Delete</span>
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    class="{{ $btnDelete }}"
                                                    data-organizer-delete
                                                    data-delete-url="{{ route('events.ticket-types.destroy', [$event, $tt]) }}"
                                                    data-delete-title="Delete ticket type?"
                                                    data-delete-message="Delete “{{ $tt->name }}”? This cannot be undone."
                                                    data-delete-confirm-label="Delete"
                                                >
                                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H3a1 1 0 100 2h1v10a2 2 0 002 2h8a2 2 0 002-2V6h1a1 1 0 100-2h-2V3a1 1 0 00-1-1H6zm2 5a1 1 0 012 0v8a1 1 0 11-2 0V7zm5 0a1 1 0 10-2 0v8a1 1 0 102 0V7z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span class="hidden sm:inline">Delete</span>
                                                </button>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-14 text-center text-sm leading-relaxed text-slate-600">
                                    No ticket types yet.
                                    @unless ($readOnlyOrganizerTicketTypes)
                                        <a href="{{ route('events.ticket-types.create', $event) }}" class="font-medium text-sky-700 hover:underline">Create the first one.</a>
                                    @endunless
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
