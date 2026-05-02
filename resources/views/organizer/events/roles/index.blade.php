@extends('layouts.organizer')

@section('title', __('Roles & Permissions'))
@section('page_title', __('Roles & Permissions'))
@section('page_subtitle', __('Custom roles control exactly what each team member can do.'))

@section('page_actions')
    <a href="{{ route('organizer.events.roles.create', $event) }}" class="btn-primary">
        + {{ __('New Role') }}
    </a>
@endsection

@section('content')
<div class="reg-page" id="roles-page" data-event-id="{{ $event->id }}">
    <div class="reg-main">

        {{-- Custom roles --}}
        <div class="reg-card mb-6">
            <div class="set-head">
                <div class="set-count">
                    {{ trans_choice(':count custom role|:count custom roles', $roles->count(), ['count' => $roles->count()]) }}
                </div>
            </div>

            @if ($roles->isEmpty())
                <div class="py-12 text-center text-slate-500">
                    <svg class="mx-auto mb-3 h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/>
                    </svg>
                    <p class="mb-1 font-medium text-slate-700">{{ __('No custom roles yet') }}</p>
                    <p class="mb-5 text-sm">{{ __('Create a role, assign permissions, then invite team members using that role.') }}</p>
                    <a href="{{ route('organizer.events.roles.create', $event) }}" class="btn-primary">
                        + {{ __('Create your first role') }}
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="reg-table min-w-full">
                        <thead>
                            <tr>
                                <th>{{ __('Role name') }}</th>
                                <th>{{ __('Description') }}</th>
                                <th>{{ __('Permissions') }}</th>
                                <th>{{ __('Members') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                <tr>
                                    <td class="font-medium text-slate-800">{{ $role->name }}</td>
                                    <td class="text-sm text-slate-500">{{ $role->description ?: '—' }}</td>
                                    <td class="text-sm text-slate-600">
                                        {{ count($role->permissions ?? []) }} {{ __('permissions') }}
                                    </td>
                                    <td class="text-sm text-slate-600">{{ $role->team_members_count }}</td>
                                    <td class="text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('organizer.events.roles.edit', [$event, $role]) }}"
                                            class="btn-secondary px-3 py-1.5 text-xs"
                                        >{{ __('Edit') }}</a>
                                        <button
                                            type="button"
                                            class="btn-secondary border-red-200 px-3 py-1.5 text-xs text-red-700 hover:bg-red-50 role-delete"
                                            data-id="{{ $role->id }}"
                                            data-name="{{ $role->name }}"
                                            @if($role->team_members_count > 0)
                                                data-has-members="1"
                                            @endif
                                        >{{ __('Delete') }}</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Built-in roles reference --}}
        <div class="reg-card">
            <div class="mb-3 text-sm font-semibold text-slate-700">{{ __('Built-in Roles') }}</div>
            <p class="mb-4 text-xs text-slate-500">{{ __('These roles are built into the system and cannot be edited or deleted.') }}</p>
            <div class="overflow-x-auto">
                <table class="reg-table min-w-full">
                    <thead>
                        <tr>
                            <th>{{ __('Role') }}</th>
                            <th>{{ __('Access level') }}</th>
                            <th>{{ __('What they can do') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800">
                                    Owner
                                </span>
                            </td>
                            <td class="text-sm text-slate-600">Full access</td>
                            <td class="text-sm text-slate-500">All settings, team management, and permissions.</td>
                        </tr>
                        <tr>
                            <td>
                                <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                                    Event Admin
                                </span>
                            </td>
                            <td class="text-sm text-slate-600">Configure + Operate</td>
                            <td class="text-sm text-slate-500">Edit event details, tickets, orders, and attendees. No settings access.</td>
                        </tr>
                        <tr>
                            <td>
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    Staff
                                </span>
                            </td>
                            <td class="text-sm text-slate-600">Operate only</td>
                            <td class="text-sm text-slate-500">View orders, check-in attendees, and manage attendee details.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const deleteUrlTemplate = @json(route('organizer.events.roles.destroy', ['event' => $event->id, 'role' => '__ID__']));

    function toastSuccess(msg) {
        if (typeof window.showToast === 'function') window.showToast(msg, 'success');
        else document.body.setAttribute('data-admin-toast-success', msg);
    }
    function toastError(msg) {
        if (typeof window.showToast === 'function') window.showToast(msg, 'error');
        else document.body.setAttribute('data-admin-toast-error', msg);
    }

    document.querySelectorAll('.role-delete').forEach(btn => {
        btn.addEventListener('click', async () => {
            const name = btn.dataset.name || 'this role';
            const hasMembers = btn.dataset.hasMembers === '1';
            const warning = hasMembers
                ? `\n\nWarning: this role is assigned to team members. They will lose their custom role.`
                : '';
            if (!confirm(`Delete "${name}"?${warning}`)) return;

            btn.disabled = true;
            const url = deleteUrlTemplate.replace('__ID__', btn.dataset.id);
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
                toastError(data.message || 'Failed to delete.');
                btn.disabled = false;
                return;
            }
            toastSuccess(data.message || 'Role deleted.');
            setTimeout(() => window.location.reload(), 400);
        });
    });
})();
</script>
@endpush
@endsection
