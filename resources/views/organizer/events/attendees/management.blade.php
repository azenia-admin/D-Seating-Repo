@extends('layouts.organizer')

@section('title', 'Attendee Management')
@section('page_title', 'Attendee Management')
@section('page_subtitle', '')

@php
    use App\Enums\OrganizerPermission;
    $op = $organizerPerm ?? null;
    $permAttendeesAdd = $op?->allows(OrganizerPermission::ATTENDEES_ADD) ?? false;
    $permAttendeesChangeTicket = $op?->allows(OrganizerPermission::ATTENDEES_CHANGE_TICKET) ?? false;
    $permAttendeesEdit = $op?->allows(OrganizerPermission::ATTENDEES_EDIT) ?? false;
@endphp

@section('page_actions_before_back')
    @if ($permAttendeesAdd)
        <a href="{{ route('organizer.events.attendees.add', ['event' => $event->id]) }}" class="btn-secondary">Add attendees</a>
    @endif
    <a href="{{ route('organizer.events.attendees.orders', ['event' => $event->id]) }}" class="btn-secondary">Orders</a>
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="reg-card">
                {{-- Literal class names for Tailwind / JIT: attendee registration status badges --}}
                <span class="sr-only reg-statusBadge--registered reg-statusBadge--pending_link reg-statusBadge--pending_approval reg-statusBadge--checked_in" aria-hidden="true"></span>
                <div class="reg-count">{{ $attendees->total() }} Attendee{{ $attendees->total() === 1 ? '' : 's' }}</div>

                <div class="reg-toolbar att-toolbar-top">
                    <form method="GET" action="{{ route('organizer.events.attendees.management', ['event' => $event->id]) }}" class="reg-search">
                        <span class="reg-searchIcon" aria-hidden="true"></span>
                        <input
                            class="reg-searchInput"
                            type="text"
                            name="q"
                            value="{{ $filters['q'] ?? '' }}"
                            placeholder="Search by name, email, or order #"
                        />
                    </form>
                    <div></div>
                </div>

                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th>Attendee</th>
                                <th>Email</th>
                                <th>Type</th>
                                <th>Seat / Link</th>
                                <th>Status</th>
                                <th>Order</th>
                                <th class="reg-th-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($attendees->count() === 0)
                                <tr>
                                    <td colspan="7" class="att-table-empty">No attendees found.</td>
                                </tr>
                            @else
                                @foreach ($attendees as $a)
                                    @php
                                        $name = trim(($a->first_name ?? '') . ' ' . ($a->last_name ?? '')) ?: '—';
                                        $type = (string) ($a->attendee_type ?? 'in_person');
                                        $typeLabel = $type === 'virtual' ? 'Online' : 'In person';
                                        $seatOrLink = '—';
                                        if ($type === 'in_person' && $a->seat_id) {
                                            $lineForSeat = $a->order?->lines?->firstWhere('seat_id', $a->seat_id);
                                            $snap = trim((string) ($lineForSeat?->seat_title_snapshot ?? ''));
                                            $seatOrLink = $snap !== '' ? $snap : ($a->seat?->seat_ref ?? 'Assigned');
                                        } elseif ($type === 'virtual' && $a->virtual_link) {
                                            $seatOrLink = \Illuminate\Support\Str::limit($a->virtual_link, 42);
                                        }
                                        $orderLabel = $a->order?->order_number ?? '—';
                                        $order = $a->order;
                                        $orderDueCents = $order ? max(0, (int) ($order->total_cents ?? 0) - (int) ($order->amount_paid_cents ?? 0)) : 0;
                                        $activeLine = $order?->lines?->firstWhere('attendee_id', (string) $a->id);
                                        $canModifyOrder = $order && ! in_array((string) ($order->status ?? ''), ['cancelled', 'expired', 'refunded'], true);
                                        $canChangeTicket = $canModifyOrder && $activeLine && $activeLine->checked_in_at === null;
                                        $linePayload = null;
                                        if ($canChangeTicket && $activeLine) {
                                            $snap = trim((string) ($activeLine->seat_title_snapshot ?? ''));
                                            $seatTitle = $snap !== '' ? $snap : (string) ($activeLine->seat?->seat_ref ?? '');
                                            $linePayload = [
                                                'id' => (string) $activeLine->id,
                                                'ticket_type_id' => (string) ($activeLine->ticket_type_id ?? ''),
                                                'ticket_name' => (string) ($activeLine->ticket_name_snapshot ?? ($activeLine->ticketType?->name ?? '')),
                                                'seat_id' => (string) ($activeLine->seat_id ?? ''),
                                                'seat_ref' => (string) ($activeLine->seat?->seat_ref ?? ''),
                                                'seat_title' => $seatTitle,
                                            ];
                                        }
                                        $rawRegStatus = (string) ($a->registration_status ?? '');
                                        $displayRegStatus = ($type === 'in_person' && $rawRegStatus === 'pending_link')
                                            ? 'registered'
                                            : $rawRegStatus;
                                        $regStatusBadgeKeys = ['registered', 'pending_link', 'pending_approval', 'checked_in', 'cancelled', 'refunded'];
                                        $regStatusBadgeMod = in_array($displayRegStatus, $regStatusBadgeKeys, true)
                                            ? $displayRegStatus
                                            : 'default';
                                        $regStatusLabel = $displayRegStatus === ''
                                            ? '—'
                                            : (\Illuminate\Support\Str::headline($displayRegStatus) ?: '—');
                                        $missingLink = $type === 'virtual'
                                            && ! (bool) ($a->virtual_link ?? null)
                                            && in_array((string) ($event->event_format ?? 'in_person'), ['virtual', 'hybrid'], true);
                                        $showVirtualLinkActions = $type === 'virtual'
                                            && in_array((string) ($event->event_format ?? 'in_person'), ['virtual', 'hybrid'], true);
                                        $showTicketSeatAction = $permAttendeesChangeTicket && $canChangeTicket && $linePayload !== null;
                                        $showVirtualLinkMutation = $permAttendeesEdit && $showVirtualLinkActions;
                                        $showActionsMenu = $showTicketSeatAction || $showVirtualLinkMutation;
                                    @endphp
                                    <tr
                                        data-attendee-id="{{ $a->id }}"
                                        @if ($order)
                                            data-order-id="{{ $order->id }}"
                                        @endif
                                        @if (in_array((string) ($event->event_format ?? 'in_person'), ['virtual', 'hybrid'], true))
                                            data-virtual-link-update-url="{{ route('organizer.events.attendees.virtual-link.update', ['event' => $event->id, 'attendee' => $a->id]) }}"
                                        @endif
                                    >
                                        <td>{{ $name }}</td>
                                        <td>{{ $a->email ?? '—' }}</td>
                                        <td class="att-cell-type">
                                            <span class="inline-flex items-center rounded-full bg-app-surface px-2.5 py-0.5 text-xs font-medium text-app-ink ring-1 ring-app-border">{{ $typeLabel }}</span>
                                        </td>
                                        <td class="att-cell-seatlink" style="max-width:14rem;word-break:break-all;">{{ $seatOrLink }}</td>
                                        <td class="att-cell-status">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="reg-statusBadge reg-statusBadge--{{ $regStatusBadgeMod }}">{{ $regStatusLabel }}</span>
                                                @if ($missingLink && $displayRegStatus !== 'pending_link')
                                                    <span class="reg-statusBadge reg-statusBadge--pending_link">Link missing</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="att-cell-order" style="font-family:ui-monospace,monospace;">
                                            <div>{{ $orderLabel }}</div>
                                            @if ($order)
                                                <div
                                                    class="att-order-due mt-0.5 text-xs font-sans {{ $orderDueCents > 0 ? 'text-amber-900' : 'hidden text-app-muted' }}"
                                                >
                                                    @if ($orderDueCents > 0)
                                                        Due {{ '$'.number_format($orderDueCents / 100, 2) }}
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="reg-td-actions">
                                            @if ($showActionsMenu)
                                                <div class="reg-actionsMenu js-actions-menu">
                                                    <button
                                                        type="button"
                                                        class="reg-actionsMenu-trigger js-actions-menu-trigger"
                                                        aria-haspopup="menu"
                                                        aria-expanded="false"
                                                        aria-label="Attendee actions"
                                                    >
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                            <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 2.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 6.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" />
                                                        </svg>
                                                    </button>
                                                    <div class="reg-actionsMenu-panel js-actions-menu-panel" role="menu">
                                                        @if ($showTicketSeatAction)
                                                            <button
                                                                type="button"
                                                                role="menuitem"
                                                                class="reg-actionsMenu-item att-change-ticket-btn"
                                                                data-attendee-id="{{ $a->id }}"
                                                                data-post-url="{{ route('organizer.events.attendees.orders.ticket.change', ['event' => $event->id, 'order' => $order->id]) }}"
                                                                data-line='@json($linePayload)'
                                                                data-attendee-name="{{ e($name) }}"
                                                            >
                                                                Ticket / seat
                                                            </button>
                                                        @endif
                                                        @if ($showVirtualLinkMutation)
                                                <button
                                                    type="button"
                                                                role="menuitem"
                                                                class="reg-actionsMenu-item att-vlink-btn"
                                                    data-attendee-id="{{ $a->id }}"
                                                    data-current-link="{{ e($a->virtual_link ?? '') }}"
                                                    data-update-url="{{ route('organizer.events.attendees.virtual-link.update', ['event' => $event->id, 'attendee' => $a->id]) }}"
                                                >
                                                    {{ $missingLink ? 'Add link' : 'Edit link' }}
                                                </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-xs text-app-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $attendees->links() }}
                </div>
            </div>
        </div>
    </div>

    <div
        id="virtual-link-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-3 sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="virtual-link-modal-title"
    >
        <div class="relative w-full max-w-lg rounded-2xl border border-app-border bg-app-surface p-5 shadow-xl sm:p-6">
            <h2 id="virtual-link-modal-title" class="text-base font-semibold text-app-ink">Virtual join link</h2>
            <p class="mt-1 text-sm text-app-muted">Paste a full URL. This is sent only to this attendee.</p>
            <form id="virtual-link-form" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="virtual_link_input" class="mb-1 block text-sm font-medium text-app-ink">Link <span class="text-red-600">*</span></label>
                    <input id="virtual_link_input" name="virtual_link" type="url" class="oam-field-input w-full" maxlength="500" placeholder="https://..." autocomplete="off" />
                    <p id="err-virtual_link" class="oam-field-msg oam-field-msg--hidden mt-1" role="alert"></p>
                </div>
                <div class="oam-field-actions mt-5 flex flex-wrap justify-end gap-2" style="justify-content:flex-end;">
                    <button type="button" id="virtual-link-cancel" class="reg-btn reg-btn-ghost">Cancel</button>
                    <button type="submit" id="virtual-link-save" class="reg-btn reg-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <div
        id="att-ticket-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-3 sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="att-ticket-modal-title"
    >
        <div class="relative w-full max-w-lg rounded-2xl border border-app-border bg-app-surface p-5 shadow-xl sm:p-6">
            <h2 id="att-ticket-modal-title" class="text-base font-semibold text-app-ink">Change ticket or seat</h2>
            <p id="att-ticket-modal-sub" class="mt-1 text-sm text-app-muted"></p>
            <div class="mt-4 rounded-lg border border-app-border bg-app-surface-muted/40 p-3">
                <div class="text-xs font-medium uppercase tracking-wide text-app-muted">Current</div>
                <p id="att-ticket-current" class="mt-1 text-sm text-app-ink"></p>
            </div>
            <div class="mt-4 space-y-3">
                <div>
                    <label for="att-ticket-to" class="mb-1 block text-sm font-medium text-app-ink">New ticket type</label>
                    <select id="att-ticket-to" class="oam-field-input w-full"></select>
                    <p id="err-att-ticket-to" class="oam-field-msg oam-field-msg--hidden mt-1" role="alert"></p>
                    <p class="mt-1 text-xs text-app-muted">Order totals may change; balance due or overpayment is summarized after save.</p>
                </div>
                <div id="att-ticket-hybrid-wrap" class="hidden">
                    <label for="att-ticket-attendance" class="mb-1 block text-sm font-medium text-app-ink">Attendance (hybrid)</label>
                    <select id="att-ticket-attendance" class="oam-field-input w-full">
                        <option value="">Select…</option>
                        <option value="in_person">In person</option>
                        <option value="virtual">Online</option>
                    </select>
                    <p id="err-att-ticket-attendance" class="oam-field-msg oam-field-msg--hidden mt-1" role="alert"></p>
                </div>
                <div id="att-ticket-seat-wrap" class="hidden">
                    <label for="att-ticket-seat" class="mb-1 block text-sm font-medium text-app-ink">Seat</label>
                    <select id="att-ticket-seat" class="oam-field-input w-full"></select>
                    <p id="err-att-ticket-seat" class="oam-field-msg oam-field-msg--hidden mt-1" role="alert"></p>
                    <p class="mt-1 text-xs text-app-muted">Previous seat is released before the new seat is assigned.</p>
                </div>
            </div>
            <p id="att-ticket-form-err" class="mt-3 hidden text-sm text-red-600" role="alert"></p>
            <div class="oam-field-actions mt-5 flex flex-wrap justify-end gap-2" style="justify-content:flex-end;">
                <button type="button" id="att-ticket-cancel" class="reg-btn reg-btn-ghost">Cancel</button>
                <button type="button" id="att-ticket-save" class="reg-btn reg-btn-primary">Save</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.__ATM_EVENT_FORMAT = @json((string) ($event->event_format ?? 'in_person'));
        window.__ATM_TICKET_TYPES = @json(
            $ticketTypes->map(fn ($t) => ['id' => (string) $t->id, 'name' => (string) $t->name, 'seat_enabled' => (bool) $t->seat_enabled])->values()
        );
        window.__ATM_AVAILABLE_SEATS_URL = @json(route('organizer.events.attendees.available-seats', ['event' => $event->id]));
    </script>
    <script>
        window.__attMgmtSetRowActionsDisabled = function (disabled) {
            document.querySelectorAll('.att-change-ticket-btn, .att-vlink-btn, .js-actions-menu-trigger').forEach((b) => {
                b.disabled = disabled;
                b.setAttribute('aria-busy', disabled ? 'true' : 'false');
            });
        };
    </script>
    <script>
        (function () {
            'use strict';

            function clearActionMenuAnchor(panel) {
                panel.style.position = '';
                panel.style.top = '';
                panel.style.right = '';
                panel.style.left = '';
                panel.style.bottom = '';
                panel.style.width = '';
                panel.style.minWidth = '';
                panel.style.zIndex = '';
                panel.style.maxHeight = '';
                panel.style.overflowY = '';
            }

            function anchorActionMenuPanel(trigger, panel) {
                const r = trigger.getBoundingClientRect();
                const gap = 4;
                panel.style.position = 'fixed';
                panel.style.top = `${Math.round(r.bottom + gap)}px`;
                panel.style.right = `${Math.round(window.innerWidth - r.right)}px`;
                panel.style.left = 'auto';
                panel.style.bottom = 'auto';
                panel.style.width = 'max-content';
                panel.style.minWidth = '12.5rem';
                panel.style.zIndex = '2000';
                panel.style.maxHeight = `${Math.max(160, window.innerHeight - 16)}px`;
                panel.style.overflowY = 'auto';
                window.requestAnimationFrame(() => {
                    const pr = panel.getBoundingClientRect();
                    if (pr.bottom > window.innerHeight - 8) {
                        const desiredTop = Math.round(r.top - gap - pr.height);
                        panel.style.top = `${Math.max(8, desiredTop)}px`;
                    }
                });
            }

            function closeAllActionMenus() {
                document.querySelectorAll('.js-actions-menu-panel.is-open').forEach((panel) => {
                    clearActionMenuAnchor(panel);
                    panel.classList.remove('is-open');
                    const root = panel.closest('.js-actions-menu');
                    const trig = root?.querySelector('.js-actions-menu-trigger');
                    if (trig) {
                        trig.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            document.querySelectorAll('.js-actions-menu-trigger').forEach((trigger) => {
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const root = trigger.closest('.js-actions-menu');
                    const panel = root?.querySelector('.js-actions-menu-panel');
                    if (!panel) return;
                    const willOpen = !panel.classList.contains('is-open');
                    closeAllActionMenus();
                    if (willOpen) {
                        panel.classList.add('is-open');
                        trigger.setAttribute('aria-expanded', 'true');
                        anchorActionMenuPanel(trigger, panel);
                    }
                });
            });

            document.addEventListener('click', () => closeAllActionMenus());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAllActionMenus();
            });
            window.addEventListener('scroll', () => closeAllActionMenus(), true);
            window.addEventListener('resize', () => closeAllActionMenus());
        })();
    </script>
    <script>
        (function () {
            const modal = document.getElementById('virtual-link-modal');
            const form = document.getElementById('virtual-link-form');
            const input = document.getElementById('virtual_link_input');
            const errEl = document.getElementById('err-virtual_link');
            const saveBtn = document.getElementById('virtual-link-save');
            const cancelBtn = document.getElementById('virtual-link-cancel');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            let activeUrl = '';
            let activeAttendeeId = '';
            let virtualSaving = false;

            function setModalBusy(busy) {
                virtualSaving = busy;
                if (saveBtn) {
                    if (busy) {
                        if (!saveBtn.dataset.defaultLabel) saveBtn.dataset.defaultLabel = saveBtn.textContent || 'Save';
                        saveBtn.textContent = 'Saving…';
                    } else if (saveBtn.dataset.defaultLabel) {
                        saveBtn.textContent = saveBtn.dataset.defaultLabel;
                    }
                    saveBtn.disabled = busy;
                }
                if (cancelBtn) cancelBtn.disabled = busy;
                if (input) input.readOnly = busy;
                window.__attMgmtSetRowActionsDisabled?.(busy);
            }

            function openModal(url, current, attendeeId) {
                if (virtualSaving) return;
                activeUrl = url;
                activeAttendeeId = String(attendeeId || '');
                if (input) {
                    input.value = current || '';
                    input.classList.remove('oam-field-input--error');
                    input.readOnly = false;
                }
                if (errEl) {
                    errEl.textContent = '';
                    errEl.classList.add('oam-field-msg--hidden');
                }
                if (saveBtn) {
                    saveBtn.disabled = false;
                    if (saveBtn.dataset.defaultLabel) saveBtn.textContent = saveBtn.dataset.defaultLabel;
                }
                if (cancelBtn) cancelBtn.disabled = false;
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
                document.body.style.overflow = 'hidden';
                setTimeout(() => input?.focus(), 50);
            }

            function closeModal() {
                if (virtualSaving) return;
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
                document.body.style.overflow = '';
                activeUrl = '';
                activeAttendeeId = '';
            }

            function limitLinkDisplay(urlStr) {
                const s = String(urlStr || '');
                return s.length <= 42 ? s : `${s.slice(0, 39)}…`;
            }

            document.querySelector('.reg-tableWrap')?.addEventListener('click', (e) => {
                const btn = e.target.closest('.att-vlink-btn');
                if (!btn) return;
                    const url = btn.getAttribute('data-update-url') || '';
                    const cur = btn.getAttribute('data-current-link') || '';
                const aid = btn.getAttribute('data-attendee-id') || '';
                openModal(url, cur, aid);
            });

            cancelBtn?.addEventListener('click', () => closeModal());
            modal?.addEventListener('click', (e) => {
                if (e.target === modal && !virtualSaving) closeModal();
            });
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.classList.contains('hidden') && !virtualSaving) closeModal();
            });

            input?.addEventListener('input', () => {
                input.classList.remove('oam-field-input--error');
                if (errEl) {
                    errEl.textContent = '';
                    errEl.classList.add('oam-field-msg--hidden');
                }
            });

            form?.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!activeUrl || virtualSaving) return;
                const raw = (input?.value || '').trim();
                if (!raw) {
                    if (errEl) {
                        errEl.textContent = 'A valid URL is required.';
                        errEl.classList.remove('oam-field-msg--hidden');
                    }
                    input?.classList.add('oam-field-input--error');
                    return;
                }
                setModalBusy(true);
                try {
                    const res = await fetch(activeUrl, {
                        method: 'PATCH',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ virtual_link: raw }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.status === 422 && data.errors?.virtual_link) {
                        const msg = Array.isArray(data.errors.virtual_link) ? data.errors.virtual_link[0] : data.errors.virtual_link;
                        if (errEl) {
                            errEl.textContent = msg;
                            errEl.classList.remove('oam-field-msg--hidden');
                        }
                        input?.classList.add('oam-field-input--error');
                        return;
                    }
                    if (!res.ok) {
                        window.showToast?.(data.message || 'Could not save link.', 'error');
                        return;
                    }
                    const row = activeAttendeeId ? document.querySelector(`tr[data-attendee-id="${activeAttendeeId}"]`) : null;
                    const seatCell = row?.querySelector('.att-cell-seatlink');
                    if (seatCell) seatCell.textContent = limitLinkDisplay(raw);
                    const stCell = row?.querySelector('.att-cell-status');
                    if (stCell) {
                        stCell.textContent = '';
                        const wrap = document.createElement('div');
                        wrap.className = 'flex flex-wrap items-center gap-1.5';
                        const badge = document.createElement('span');
                        badge.className = 'reg-statusBadge reg-statusBadge--registered';
                        badge.textContent = 'Registered';
                        wrap.appendChild(badge);
                        stCell.appendChild(wrap);
                    }
                    document.querySelectorAll(`.att-vlink-btn[data-attendee-id="${activeAttendeeId}"]`).forEach((b) => {
                        b.setAttribute('data-current-link', raw);
                        b.textContent = 'Edit link';
                    });
                    window.showToast?.(data.message || 'Virtual link saved.', 'success');
                    modal?.classList.add('hidden');
                    modal?.classList.remove('flex');
                    document.body.style.overflow = '';
                    activeUrl = '';
                    activeAttendeeId = '';
                } catch (err) {
                    window.showToast?.('Network error. Please try again.', 'error');
                } finally {
                    setModalBusy(false);
                }
            });
        })();
    </script>
    <script>
        (function () {
            'use strict';

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const ticketTypes = Array.isArray(window.__ATM_TICKET_TYPES) ? window.__ATM_TICKET_TYPES : [];
            const eventFormat = String(window.__ATM_EVENT_FORMAT || 'in_person');
            const availableSeatsUrl = String(window.__ATM_AVAILABLE_SEATS_URL || '');

            const ticketModal = document.getElementById('att-ticket-modal');
            const ticketSub = document.getElementById('att-ticket-modal-sub');
            const ticketCurrent = document.getElementById('att-ticket-current');
            const toSel = document.getElementById('att-ticket-to');
            const hybridWrap = document.getElementById('att-ticket-hybrid-wrap');
            const attendanceSel = document.getElementById('att-ticket-attendance');
            const seatWrap = document.getElementById('att-ticket-seat-wrap');
            const seatSel = document.getElementById('att-ticket-seat');
            const formErr = document.getElementById('att-ticket-form-err');
            const saveBtn = document.getElementById('att-ticket-save');
            const cancelBtn = document.getElementById('att-ticket-cancel');

            let atmPostUrl = '';
            let atmAttendeeId = '';
            let ticketSaving = false;
            /** @type {{ id: string, ticket_type_id: string, ticket_name: string, seat_id: string, seat_title: string } | null} */
            let atmLine = null;

            function setTicketModalBusy(busy) {
                ticketSaving = busy;
                if (saveBtn) {
                    if (busy) {
                        if (!saveBtn.dataset.defaultLabel) saveBtn.dataset.defaultLabel = saveBtn.textContent || 'Save';
                        saveBtn.textContent = 'Saving…';
                    } else if (saveBtn.dataset.defaultLabel) {
                        saveBtn.textContent = saveBtn.dataset.defaultLabel;
                    }
                    saveBtn.disabled = busy;
                }
                if (cancelBtn) cancelBtn.disabled = busy;
                if (toSel) toSel.disabled = busy;
                if (attendanceSel) attendanceSel.disabled = busy;
                if (seatSel) seatSel.disabled = busy;
                window.__attMgmtSetRowActionsDisabled?.(busy);
            }

            function setAttMgmtStatusCell(row, primaryMod, primaryText, extraLinkMissing) {
                const cell = row.querySelector('.att-cell-status');
                if (!cell) return;
                cell.textContent = '';
                const wrap = document.createElement('div');
                wrap.className = 'flex flex-wrap items-center gap-1.5';
                const b1 = document.createElement('span');
                b1.className = `reg-statusBadge reg-statusBadge--${primaryMod}`;
                b1.textContent = primaryText;
                wrap.appendChild(b1);
                if (extraLinkMissing) {
                    const b2 = document.createElement('span');
                    b2.className = 'reg-statusBadge reg-statusBadge--pending_link';
                    b2.textContent = 'Link missing';
                    wrap.appendChild(b2);
                }
                cell.appendChild(wrap);
            }

            function updateOrderDueForOrder(orderId, balanceDueCents) {
                if (!orderId) return;
                const due = Math.max(0, Number(balanceDueCents) || 0);
                document.querySelectorAll(`tr[data-order-id="${orderId}"] .att-order-due`).forEach((el) => {
                    if (due > 0) {
                        el.textContent = `Due $${(due / 100).toFixed(2)}`;
                        el.classList.remove('hidden', 'text-app-muted');
                        el.classList.add('text-amber-900');
                    } else {
                        el.textContent = '';
                        el.classList.add('hidden', 'text-app-muted');
                        el.classList.remove('text-amber-900');
                    }
                });
            }

            function updateRowAfterTicketSave(attendeeId, { toT, toId, needSeat, attendanceValue }) {
                const row = document.querySelector(`tr[data-attendee-id="${String(attendeeId)}"]`);
                if (!row || !atmLine) return;
                const typeCell = row.querySelector('.att-cell-type');
                const seatCell = row.querySelector('.att-cell-seatlink');

                let typeLabel = 'In person';
                if (toT?.seat_enabled) {
                    typeLabel = 'In person';
                } else if (eventFormat === 'virtual') {
                    typeLabel = 'Online';
                } else if (eventFormat === 'hybrid' && toT) {
                    typeLabel = attendanceValue === 'virtual' ? 'Online' : 'In person';
                }
                if (typeCell) {
                    typeCell.textContent = '';
                    const badge = document.createElement('span');
                    badge.className =
                        'inline-flex items-center rounded-full bg-app-surface px-2.5 py-0.5 text-xs font-medium text-app-ink ring-1 ring-app-border';
                    badge.textContent = typeLabel;
                    typeCell.appendChild(badge);
                }

                let seatText = '—';
                if (needSeat && seatSel && seatSel.value) {
                    const opt = seatSel.selectedOptions[0];
                    seatText = opt ? String(opt.textContent || '').trim() : 'Assigned';
                    seatText = seatText.replace(/^[^—]+ — /u, '').trim() || seatText;
                }
                if (seatCell) seatCell.textContent = seatText;

                const menuPanel = row.querySelector('.js-actions-menu-panel');
                if (menuPanel) {
                    if (typeLabel === 'In person') {
                        menuPanel.querySelectorAll('.att-vlink-btn').forEach((n) => n.remove());
                    } else if (typeLabel === 'Online' && (eventFormat === 'virtual' || eventFormat === 'hybrid')) {
                        const vUrl = row.getAttribute('data-virtual-link-update-url') || '';
                        if (vUrl && !menuPanel.querySelector('.att-vlink-btn')) {
                            const vb = document.createElement('button');
                            vb.type = 'button';
                            vb.setAttribute('role', 'menuitem');
                            vb.className = 'reg-actionsMenu-item att-vlink-btn';
                            vb.setAttribute('data-attendee-id', String(attendeeId));
                            vb.setAttribute('data-current-link', '');
                            vb.setAttribute('data-update-url', vUrl);
                            vb.textContent = 'Add link';
                            menuPanel.appendChild(vb);
                        }
                    }
                }

                if (typeLabel === 'In person') {
                    setAttMgmtStatusCell(row, 'registered', 'Registered', false);
                } else {
                    const panel = row.querySelector('.js-actions-menu-panel');
                    const vbtn = panel?.querySelector('.att-vlink-btn');
                    const isAdd = vbtn && String(vbtn.textContent || '').trim() === 'Add link';
                    if (isAdd) {
                        setAttMgmtStatusCell(row, 'pending_link', 'Pending Link', false);
                    } else {
                        setAttMgmtStatusCell(row, 'registered', 'Registered', false);
                    }
                }

                const newLine = {
                    id: String(atmLine.id),
                    ticket_type_id: String(toId),
                    ticket_name: String(toT?.name || ''),
                    seat_id: needSeat && seatSel?.value ? String(seatSel.value) : '',
                    seat_ref: '',
                    seat_title: needSeat && seatSel?.value ? seatText : '',
                };
                row.querySelectorAll('.att-change-ticket-btn').forEach((b) => {
                    b.setAttribute('data-line', JSON.stringify(newLine));
                });
            }

            function clearTicketFieldErrs() {
                ['err-att-ticket-to', 'err-att-ticket-attendance', 'err-att-ticket-seat'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) {
                        el.textContent = '';
                        el.classList.add('oam-field-msg--hidden');
                    }
                });
                if (formErr) {
                    formErr.textContent = '';
                    formErr.classList.add('hidden');
                }
            }

            function openTicketModal() {
                if (ticketSaving) return;
                ticketModal?.classList.remove('hidden');
                ticketModal?.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeTicketModal() {
                if (ticketSaving) return;
                ticketModal?.classList.add('hidden');
                ticketModal?.classList.remove('flex');
                document.body.style.overflow = '';
                atmPostUrl = '';
                atmAttendeeId = '';
                atmLine = null;
                setTicketModalBusy(false);
            }

            function fillToOptions(fromId) {
                if (!toSel) return;
                const fromT = ticketTypes.find((t) => String(t.id) === String(fromId)) || null;
                const compatible = fromT
                    ? ticketTypes.filter((t) => {
                          if (String(t.id) === String(fromId)) return false;
                          if (eventFormat === 'virtual' && t.seat_enabled) return false;
                          return true;
                      })
                    : [];
                toSel.innerHTML = '';
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = compatible.length ? 'Select new ticket type…' : 'No eligible types';
                ph.selected = true;
                toSel.appendChild(ph);
                compatible.forEach((tt) => {
                    const o = document.createElement('option');
                    o.value = String(tt.id);
                    o.textContent = String(tt.name || '') + (tt.seat_enabled ? ' (Seated)' : ' (GA)');
                    toSel.appendChild(o);
                });
            }

            function normalizeSeatLabel(label) {
                const clean = String(label || '').trim();
                if (!clean) return '';
                if (!clean.includes('·')) return clean;
                const parts = clean.split('·').map((p) => String(p).trim()).filter(Boolean);
                if (parts.length < 2) return clean;
                const area = parts[0];
                const seatPart = parts.slice(1).join(' ');
                const m = /^Seat\s+(\d+)$/i.exec(seatPart) || /^(\d+)$/.exec(seatPart);
                if (/^[A-Z]+$/.test(area) && m && m[1]) {
                    return `${area}.${m[1]}`;
                }
                return clean;
            }

            async function loadSeats(ticketTypeId) {
                const url = new URL(availableSeatsUrl, window.location.origin);
                url.searchParams.set('ticket_type_id', String(ticketTypeId || ''));
                const res = await fetch(url.toString(), {
                    method: 'GET',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => ({}));
                return Array.isArray(data?.seats) ? data.seats : [];
            }

            async function refreshTicketModalUi() {
                if (!atmLine) return;
                clearTicketFieldErrs();
                const fromId = String(atmLine.ticket_type_id || '');
                const toId = String(toSel?.value || '');
                const fromT = ticketTypes.find((t) => String(t.id) === fromId) || null;
                const toT = ticketTypes.find((t) => String(t.id) === toId) || null;

                if (eventFormat === 'hybrid' && toT && !toT.seat_enabled) {
                    hybridWrap?.classList.remove('hidden');
                } else {
                    hybridWrap?.classList.add('hidden');
                    if (attendanceSel) attendanceSel.value = '';
                }

                const needSeat =
                    eventFormat !== 'virtual' &&
                    Boolean(toT?.seat_enabled) &&
                    fromId &&
                    toId &&
                    (fromId !== toId || (fromId === toId && Boolean(fromT?.seat_enabled)));

                if (!needSeat || !toId) {
                    seatWrap?.classList.add('hidden');
                    if (seatSel) seatSel.innerHTML = '';
                    return;
                }

                seatWrap?.classList.remove('hidden');
                if (seatSel) seatSel.innerHTML = '<option value="">Loading…</option>';
                const seats = await loadSeats(toId);
                if (!seatSel) return;
                seatSel.innerHTML = '';
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = 'Select a seat…';
                ph.selected = true;
                seatSel.appendChild(ph);
                seats.forEach((s) => {
                    const id = String(s.id || '');
                    if (!id) return;
                    const o = document.createElement('option');
                    o.value = id;
                    const seatLabel = normalizeSeatLabel(String(s.label || ''));
                    const cat = String(s.category_name || '').trim();
                    const ttName = String(s.ticket_type_name || '').trim();
                    o.textContent = (ttName || cat ? `${ttName || cat} — ` : '') + seatLabel;
                    seatSel.appendChild(o);
                });
                if (seatSel.options.length === 1) {
                    ph.textContent = 'No available seats';
                }
            }

            function applyTicketServerErrors(data) {
                const errs = data?.errors;
                if (!errs || typeof errs !== 'object') return;
                Object.keys(errs).forEach((key) => {
                    const msg = Array.isArray(errs[key]) ? errs[key][0] : String(errs[key]);
                    if (key === 'to_ticket_type_id') {
                        const el = document.getElementById('err-att-ticket-to');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('oam-field-msg--hidden');
                        }
                    }
                    if (key === 'to_attendee_type') {
                        const el = document.getElementById('err-att-ticket-attendance');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('oam-field-msg--hidden');
                        }
                    }
                    if (key === 'seat_reassignments' || key === 'seat_reassignments.0.to_seat_id') {
                        const el = document.getElementById('err-att-ticket-seat');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('oam-field-msg--hidden');
                        }
                    }
                });
            }

            document.querySelectorAll('.att-change-ticket-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (ticketSaving) return;
                    const url = btn.getAttribute('data-post-url') || '';
                    let line = null;
                    try {
                        line = JSON.parse(btn.getAttribute('data-line') || 'null');
                    } catch (e) {
                        line = null;
                    }
                    if (!url || !line || !line.id || !line.ticket_type_id) return;

                    atmPostUrl = url;
                    atmAttendeeId = String(btn.getAttribute('data-attendee-id') || '');
                    atmLine = line;
                    const attName = btn.getAttribute('data-attendee-name') || 'Attendee';
                    if (ticketSub) ticketSub.textContent = attName;
                    const seatPart = normalizeSeatLabel(String(line.seat_title || line.seat_ref || ''));
                    const tname = String(line.ticket_name || '');
                    if (ticketCurrent) {
                        ticketCurrent.textContent = tname + (seatPart ? ` — ${seatPart}` : '');
                    }
                    fillToOptions(line.ticket_type_id);
                    if (toSel) toSel.value = '';
                    if (attendanceSel) attendanceSel.value = '';
                    clearTicketFieldErrs();
                    hybridWrap?.classList.add('hidden');
                    seatWrap?.classList.add('hidden');
                    setTicketModalBusy(false);
                    openTicketModal();
                    void refreshTicketModalUi();
                });
            });

            toSel?.addEventListener('change', () => void refreshTicketModalUi());
            attendanceSel?.addEventListener('change', () => void refreshTicketModalUi());

            document.getElementById('att-ticket-cancel')?.addEventListener('click', () => closeTicketModal());
            ticketModal?.addEventListener('click', (e) => {
                if (e.target === ticketModal && !ticketSaving) closeTicketModal();
            });
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && ticketModal && !ticketModal.classList.contains('hidden') && !ticketSaving) closeTicketModal();
            });

            document.getElementById('att-ticket-save')?.addEventListener('click', async () => {
                if (!atmPostUrl || !atmLine || ticketSaving) return;
                clearTicketFieldErrs();
                const fromId = String(atmLine.ticket_type_id || '');
                const toId = String(toSel?.value || '');
                if (!toId) {
                    const el = document.getElementById('err-att-ticket-to');
                    if (el) {
                        el.textContent = 'Select a new ticket type.';
                        el.classList.remove('oam-field-msg--hidden');
                    }
                    return;
                }
                const toT = ticketTypes.find((t) => String(t.id) === toId) || null;
                const fromT = ticketTypes.find((t) => String(t.id) === fromId) || null;
                if (eventFormat === 'hybrid' && toT && !toT.seat_enabled) {
                    const at = String(attendanceSel?.value || '');
                    if (!at) {
                        const el = document.getElementById('err-att-ticket-attendance');
                        if (el) {
                            el.textContent = 'Choose in person or online.';
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        return;
                    }
                }
                const needSeat =
                    eventFormat !== 'virtual' &&
                    Boolean(toT?.seat_enabled) &&
                    fromId &&
                    toId &&
                    (fromId !== toId || (fromId === toId && Boolean(fromT?.seat_enabled)));
                if (needSeat) {
                    const sid = String(seatSel?.value || '');
                    if (!sid) {
                        const el = document.getElementById('err-att-ticket-seat');
                        if (el) {
                            el.textContent = 'Select an available seat for this ticket type.';
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        return;
                    }
                }

                const body = {
                    from_ticket_type_id: fromId,
                    to_ticket_type_id: toId,
                    order_line_ids: [String(atmLine.id)],
                    seat_reassignments: [],
                };
                if (needSeat && seatSel?.value) {
                    body.seat_reassignments = [{ order_line_id: String(atmLine.id), to_seat_id: String(seatSel.value) }];
                }
                if (eventFormat === 'hybrid' && toT && !toT.seat_enabled && attendanceSel?.value) {
                    body.to_attendee_type = String(attendanceSel.value);
                }

                const attendeeIdForRow = atmAttendeeId;
                const attendanceValue = String(attendanceSel?.value || '');
                setTicketModalBusy(true);
                try {
                    const res = await fetch(atmPostUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify(body),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        if (data?.errors) applyTicketServerErrors(data);
                        const msg = data?.message || 'Could not update ticket.';
                        if (formErr) {
                            formErr.textContent = msg;
                            formErr.classList.remove('hidden');
                        }
                        window.showToast?.(msg, 'error');
                        return;
                    }
                    const rowForOrder = attendeeIdForRow
                        ? document.querySelector(`tr[data-attendee-id="${String(attendeeIdForRow)}"]`)
                        : null;
                    const orderIdForDue = rowForOrder?.getAttribute('data-order-id') || '';
                    if (orderIdForDue && data && typeof data.balance_due_cents === 'number') {
                        updateOrderDueForOrder(orderIdForDue, data.balance_due_cents);
                    }
                    if (attendeeIdForRow) {
                        updateRowAfterTicketSave(attendeeIdForRow, {
                            toT,
                            toId,
                            needSeat,
                            attendanceValue,
                        });
                    }
                    window.showToast?.(data.message || 'Ticket updated.', 'success');
                    ticketModal?.classList.add('hidden');
                    ticketModal?.classList.remove('flex');
                    document.body.style.overflow = '';
                    atmPostUrl = '';
                    atmAttendeeId = '';
                    atmLine = null;
                } catch (err) {
                    window.showToast?.('Network error. Please try again.', 'error');
                } finally {
                    setTicketModalBusy(false);
                }
            });
        })();
    </script>
@endpush
