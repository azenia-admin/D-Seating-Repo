@extends('layouts.organizer')

@section('title', __('Manage Team'))
@section('page_title', __('Manage Team'))
@section('page_subtitle', '')

@section('page_actions')
    <a href="{{ route('organizer.events.team-members.create', $event) }}" class="btn-primary">+ {{ __('Add Member') }}</a>
@endsection

@php
    $members = $event->teamMembers()->with(['user', 'eventRole'])->orderByDesc('created_at')->get();
    $organizer = $event->organizer;
@endphp

@section('content')
    <div class="reg-page" id="team-page" data-event-id="{{ $event->id }}">
        <div class="reg-main">
            <div class="reg-card">
                <div class="set-head">
                    <div class="set-count" id="team-count">{{ trans_choice(':count member|:count members', $members->count(), ['count' => $members->count()]) }}</div>
                    <div class="reg-search">
                        <span class="reg-searchIcon" aria-hidden="true"></span>
                        <input class="reg-searchInput" id="team-search" type="search" placeholder="{{ __('Search') }}" autocomplete="off" />
                    </div>
                </div>

                <div class="reg-tableWrap overflow-x-auto">
                    <table class="reg-table min-w-full">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Role') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="team-table-body">
                            @forelse ($members as $m)
                                <tr data-email="{{ strtolower($m->invite_email) }}" data-search="{{ strtolower(($m->user?->first_name ?? '').' '.($m->user?->last_name ?? '').' '.$m->invite_email) }}">
                                    <td>
                                        @if ($m->user)
                                            {{ trim($m->user->first_name.' '.$m->user->last_name) }}
                                        @elseif ($m->invite_first_name || $m->invite_last_name)
                                            {{ trim(($m->invite_first_name ?? '').' '.($m->invite_last_name ?? '')) }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $m->invite_email }}</td>
                                    <td>
                                        @if ($m->event_role_id && $m->eventRole)
                                            {{ $m->eventRole->name }}
                                        @elseif ($m->role === \App\Models\EventTeamMember::ROLE_EVENT_ADMIN)
                                            {{ __('Event admin') }}
                                        @else
                                            {{ __('Event staff') }}
                                        @endif
                                    </td>
                                    <td>
                                        @if ($m->revoked_at)
                                            <span class="text-slate-500">{{ __('Revoked') }}</span>
                                        @elseif ($m->accepted_at)
                                            <span class="text-emerald-700">{{ __('Active') }}</span>
                                        @else
                                            <span class="text-amber-700">{{ __('Pending') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        @if ($organizer && strcasecmp($organizer->email, $m->invite_email) === 0)
                                            —
                                        @elseif ($m->revoked_at)
                                            —
                                        @elseif (! $m->accepted_at)
                                            <button
                                                type="button"
                                                class="btn-secondary px-3 py-1.5 text-xs team-resend inline-flex min-w-[4.5rem] items-center justify-center disabled:cursor-not-allowed disabled:opacity-60"
                                                data-id="{{ $m->id }}"
                                                data-label-default="{{ __('Resend') }}"
                                                data-label-processing="{{ __('Sending…') }}"
                                            >{{ __('Resend') }}</button>
                                            <a
                                                href="{{ route('organizer.events.team-members.edit', ['event' => $event, 'eventTeamMember' => $m]) }}"
                                                class="btn-secondary px-3 py-1.5 text-xs"
                                            >{{ __('Edit') }}</a>
                                            <button
                                                type="button"
                                                class="btn-secondary border-red-200 px-3 py-1.5 text-xs text-red-700 hover:bg-red-50 team-revoke"
                                                data-id="{{ $m->id }}"
                                            >{{ __('Remove') }}</button>
                                        @elseif ($m->accepted_at)
                                            <a
                                                href="{{ route('organizer.events.team-members.edit', ['event' => $event, 'eventTeamMember' => $m]) }}"
                                                class="btn-secondary px-3 py-1.5 text-xs"
                                            >{{ __('Edit') }}</a>
                                            <button
                                                type="button"
                                                class="btn-secondary border-red-200 px-3 py-1.5 text-xs text-red-700 hover:bg-red-50 team-revoke"
                                                data-id="{{ $m->id }}"
                                            >{{ __('Remove') }}</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr id="team-empty-row">
                                    <td colspan="5" class="text-center text-slate-500 py-8">{{ __('No team members yet. Invite someone to get started.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    (function () {
        const root = document.getElementById('team-page');
        if (!root) return;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const revokeUrlTemplate = @json(route('organizer.events.team-members.revoke', ['event' => $event, 'eventTeamMember' => '__ID__']));
        const resendUrlTemplate = @json(route('organizer.events.team-members.resend', ['event' => $event, 'eventTeamMember' => '__ID__']));

        function toastSuccess(msg) {
            if (typeof window.showToast === 'function') {
                window.showToast(msg, 'success');
            } else {
                document.body.setAttribute('data-admin-toast-success', msg);
            }
        }
        function toastError(msg) {
            if (typeof window.showToast === 'function') {
                window.showToast(msg, 'error');
            } else {
                document.body.setAttribute('data-admin-toast-error', msg);
            }
        }

        try {
            var pendingOk = sessionStorage.getItem('pendingToastSuccess');
            if (pendingOk !== null) {
                sessionStorage.removeItem('pendingToastSuccess');
                if (pendingOk) {
                    toastSuccess(pendingOk);
                }
            }
        } catch (e) {}

        document.getElementById('team-search')?.addEventListener('input', function () {
            const q = (this.value || '').trim().toLowerCase();
            document.querySelectorAll('#team-table-body tr[data-search]').forEach((row) => {
                const hay = row.getAttribute('data-search') || '';
                row.style.display = !q || hay.includes(q) ? '' : 'none';
            });
        });

        function firstValidationMessage(data) {
            if (!data || !data.errors || typeof data.errors !== 'object') return null;
            const keys = Object.keys(data.errors);
            for (let i = 0; i < keys.length; i++) {
                const arr = data.errors[keys[i]];
                if (Array.isArray(arr) && arr[0]) return arr[0];
            }
            return null;
        }

        async function postJson(url) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg = firstValidationMessage(data) || data.message || @json(__('Request failed.'));
                toastError(msg);
                return false;
            }
            toastSuccess(data.message || @json(__('Done.')));
            return true;
        }

        document.querySelectorAll('.team-resend').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const defLabel = btn.getAttribute('data-label-default') || btn.textContent;
                const procLabel = btn.getAttribute('data-label-processing') || '…';
                let reloaded = false;
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                btn.textContent = procLabel;
                const url = resendUrlTemplate.replace('__ID__', btn.dataset.id);
                try {
                    if (await postJson(url)) {
                        reloaded = true;
                        window.setTimeout(function () {
                            window.location.reload();
                        }, 450);
                    }
                } finally {
                    if (!reloaded) {
                        btn.disabled = false;
                        btn.removeAttribute('aria-busy');
                        btn.textContent = defLabel;
                    }
                }
            });
        });

        document.querySelectorAll('.team-revoke').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm(@json(__('Remove this team member?')))) return;
                const defLabel = btn.textContent;
                let reloaded = false;
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                const url = revokeUrlTemplate.replace('__ID__', btn.dataset.id);
                try {
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const msg = firstValidationMessage(data) || data.message || @json(__('Request failed.'));
                        toastError(msg);
                        return;
                    }
                    toastSuccess(data.message || @json(__('Removed.')));
                    reloaded = true;
                    window.setTimeout(function () {
                        window.location.reload();
                    }, 450);
                } finally {
                    if (!reloaded) {
                        btn.disabled = false;
                        btn.removeAttribute('aria-busy');
                        btn.textContent = defLabel;
                    }
                }
            });
        });
    })();
    </script>
    @endpush
@endsection
