@extends('layouts.organizer')

@section('title', 'Set Up Tickets')
@section('page_title', 'Set Up Tickets')
@section('page_subtitle', '')

@php
    use App\Enums\OrganizerPermission;
    $canManageTicketsReg = $organizerPerm?->allows(OrganizerPermission::TICKETS_MANAGE) ?? false;
@endphp

@section('page_actions')
    @if ($canManageTicketsReg)
        <a
            href="{{ route('events.ticket-types.create', $event) }}?return_to=organizer_registration_tickets"
            class="btn-primary"
        >+ Create Ticket</a>
    @endif
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
        @if (session('success'))
            <div class="custom-toast success" role="status" style="margin-bottom:12px;">
                {{ session('success') }}
            </div>
        @endif
        @if (! $canManageTicketsReg)
            <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
                {{ __('View-only: ticket types are shown for reference. Ask someone with ticket management access to create or edit tickets.') }}
            </div>
        @endif

       
        <div class="reg-card">
            <div class="reg-tabs">
                <a href="{{ route('events.ticket-types.index', $event) }}" class="reg-tab reg-tab-active">Tickets</a>
                <!-- <a href="#" class="reg-tab">Add-ons</a> -->
            </div>

            <div class="reg-tableWrap">
                <table class="reg-table">
                    <thead>
                        <tr>
                            <th>Ticket name</th>
                            <th>Quantity available</th>
                            <th>Price</th>
                            <th>Approval</th>
                            <th class="reg-th-actions text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($tickets ?? collect()) as $ticket)
                            @php
                                $regTicketHasSold = (int) ($ticket->quantity_sold ?? 0) > 0;
                            @endphp
                            <tr>
                                <td>
                                    <div class="reg-tt-name">{{ $ticket->name }}</div>
                                    <div class="reg-tt-sub">
                                        @if ($ticket->sales_end_at)
                                            Ends {{ $ticket->sales_end_at->format('M j, Y g:i A') }}
                                        @else
                                            No end date
                                        @endif
                                    </div>
                                </td>

                                <td class="reg-td-center">
                                    {{ $ticket->quantity_total ?? '∞' }}
                                </td>

                                <td class="reg-td-center">
                                    {{ (int) $ticket->price_cents === 0 ? 'Free' : '$' . $ticket->price }}
                                </td>

                                <td class="reg-td-center">
                                    {{ $ticket->requires_approval ? 'Yes' : 'No' }}
                                </td>

                                <td class="reg-td-actions text-center align-middle">
                                    <div class="action-btn-group inline-flex items-center justify-center gap-2">
                                        @if ($canManageTicketsReg)
                                        <a
                                            href="{{ route('events.ticket-types.create', $event) }}?edit={{ $ticket->id }}&return_to=organizer_registration_tickets"
                                            class="reg-btn reg-btn-ghost"
                                        >
                                            Edit
                                        </a>
                                        @endif

                                        @if ($canManageTicketsReg)
                                            @if ($regTicketHasSold)
                                                <button
                                                    type="button"
                                                    class="reg-btn reg-btn-ghost cursor-not-allowed border border-slate-200 text-slate-400 opacity-60"
                                                    disabled
                                                    title="Cannot delete — this ticket type has sold orders."
                                                >
                                                    Delete
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    class="reg-btn reg-btn-ghost border border-red-200 text-red-700 hover:bg-red-50"
                                                    data-organizer-delete
                                                    data-delete-url="{{ route('events.ticket-types.destroy', [$event, $ticket]) }}"
                                                    data-delete-title="Delete ticket?"
                                                    data-delete-message="Delete “{{ $ticket->name }}”? This cannot be undone."
                                                    data-delete-confirm-label="Delete"
                                                >
                                                    Delete
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">No tickets found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
        </div>
        </div>
    </div>
    @if (!empty($event->slug))
    @php
        $venueMapPrimary = $event->primary_color ?: ($event->website?->primary_color ?? '#0d9488');
        $seatMapReady = (bool) ($hasSavedSeatMap ?? false);
    @endphp
    <section class="reg-card mt-4" aria-label="Venue Map">
        <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="text-sm font-semibold text-slate-900">Venue Map</div>
                <div class="mt-1 text-sm text-slate-600">
                    Preview the public seat map exactly as attendees will see it. Use this to verify sections, seat labels, and availability.
                </div>
            </div>
            <div class="shrink-0">
                @if ($seatMapReady)
                    <a
                        href="{{ route('public.event.seat-map', ['slug' => $event->slug]) }}"
                        class="btn-primary"
                        target="_blank"
                        rel="noopener"
                        style="background: {{ $venueMapPrimary }}; border: 1px solid color-mix(in srgb, {{ $venueMapPrimary }} 78%, black);"
                    >Open Venue Map</a>
                @else
                    <button
                        type="button"
                        class="btn-primary cursor-not-allowed opacity-60"
                        disabled
                        aria-disabled="true"
                        title="Seat map is not set yet. Save your layout first."
                    >Seat map not set yet</button>
                @endif
            </div>
        </div>
    </section>
@endif

    {{-- Slide-over drawer for Ticket Type create/edit (PRD parity). Uses existing pages in an iframe; non-JS behavior remains full page. --}}
    <div
        id="tt-drawer"
        class="fixed inset-0 hidden"
        style="z-index: 99999;"
        aria-hidden="true"
    >
        <div class="absolute inset-0 bg-black/40" data-tt-drawer-close></div>
        <div
            class="absolute right-0 top-0 h-full w-full max-w-2xl bg-white shadow-xl"
            role="dialog"
            aria-modal="true"
            aria-label="Ticket editor"
            style="display:flex; flex-direction:column;"
        >
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div class="min-w-0">
                    <div id="tt-drawer-title" class="truncate text-sm font-semibold text-slate-900">Ticket</div>
                    <div class="text-xs text-slate-500">Edits save back to this page.</div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="reg-btn reg-btn-ghost" data-tt-drawer-close>Close</button>
                </div>
            </div>
            <div class="flex-1" style="min-height:0;">
                <iframe
                    id="tt-drawer-frame"
                    title="Ticket editor"
                    class="h-full w-full"
                    style="border:0;"
                    src="about:blank"
                ></iframe>
            </div>
        </div>
    </div>

    <script>
        (function () {
            'use strict';

            const drawer = document.getElementById('tt-drawer');
            const frame = document.getElementById('tt-drawer-frame');
            const title = document.getElementById('tt-drawer-title');
            const closeBtns = document.querySelectorAll('[data-tt-drawer-close]');
            const links = document.querySelectorAll('.js-ticket-drawer-link');

            if (!drawer || !frame || links.length === 0) return;

            function openDrawer(url, drawerTitle) {
                if (title) title.textContent = drawerTitle || 'Ticket';
                drawer.classList.remove('hidden');
                drawer.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';

                const u = new URL(url, window.location.origin);
                u.searchParams.set('embed', '1');
                frame.src = u.toString();
            }

            function closeDrawer() {
                drawer.classList.add('hidden');
                drawer.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
                frame.src = 'about:blank';
            }

            closeBtns.forEach((btn) => btn.addEventListener('click', (e) => {
                e.preventDefault();
                closeDrawer();
            }));

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !drawer.classList.contains('hidden')) closeDrawer();
            });

            links.forEach((a) => {
                a.addEventListener('click', (e) => {
                    // Enhancement only: if JS is active, use drawer; otherwise regular navigation.
                    e.preventDefault();
                    const url = a.getAttribute('href');
                    if (!url) return;
                    openDrawer(url, a.getAttribute('data-drawer-title') || 'Ticket');
                });
            });

            // If the embedded page redirects back here with drawer_done=1, close and refresh parent.
            frame.addEventListener('load', () => {
                try {
                    const href = frame.contentWindow?.location?.href || '';
                    if (!href) return;
                    if (href.indexOf('drawer_done=1') !== -1) {
                        closeDrawer();
                        const here = new URL(window.location.href);
                        here.searchParams.delete('drawer_done');
                        window.location.href = here.toString();
                    }
                } catch (e) {
                    // ignore
                }
            });

            // If a prior embed navigation left this marker on the parent URL, clean it.
            try {
                const here = new URL(window.location.href);
                if (here.searchParams.get('drawer_done') === '1') {
                    here.searchParams.delete('drawer_done');
                    window.history.replaceState({}, '', here.toString());
                }
            } catch (e) {}
        })();
    </script>
@endsection

