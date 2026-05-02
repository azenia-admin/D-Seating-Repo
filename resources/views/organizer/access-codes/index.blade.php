@extends('layouts.organizer')

@section('title', 'Access Codes')
@section('page_title', 'Access Codes')
@section('page_subtitle', 'Invite-only unlock codes for this event.')

@php
    use App\Enums\OrganizerPermission;
    $canManageAccessCodes = $organizerPerm?->allows(OrganizerPermission::ACCESS_CODES_MANAGE) ?? false;
@endphp

@section('page_actions')
    @if ($canManageAccessCodes)
        <a href="{{ route('organizer.events.access-codes.create', $event) }}" class="btn-primary">New Code</a>
    @endif
@endsection

@section('content')
    <div class="page-container-tight">
        <x-admin.card title="{{ $event->name }}" description="Event context">
            <div class="text-sm text-slate-600">Slug: <span class="font-medium text-slate-900">{{ $event->slug }}</span></div>
        </x-admin.card>

        <x-admin.table-shell title="Access codes" description="Codes unlock invite-only ticket types.">
            <thead class="table-head">
                <tr>
                    <th class="table-th">Code</th>
                    <th class="table-th">Unlocks</th>
                    <th class="table-th">Uses</th>
                    <th class="px-6 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($codes as $code)
                    <tr class="table-row">
                        <td class="table-td-ink">
                            <div class="font-semibold">{{ $code->code }}</div>
                            <div class="mt-1 text-xs text-slate-600">
                                {{ $code->is_active ? 'Active' : 'Inactive' }}
                                @if ($code->valid_until)
                                    · Expires {{ $code->valid_until->diffForHumans() }}
                                @endif
                            </div>
                        </td>
                        <td class="table-td">
                            {{ $code->unlocksTicketType?->name ?? '—' }}
                        </td>
                        <td class="table-td">
                            {{ (int) $code->times_used }}@if($code->max_uses) / {{ (int) $code->max_uses }}@endif
                        </td>
                        <td class="table-td">
                            @if ($canManageAccessCodes)
                            <div class="table-actions">
                                <a href="{{ route('organizer.events.access-codes.edit', [$event, $code]) }}" class="btn-secondary">Edit</a>
                                <button
                                    type="button"
                                    class="btn-secondary"
                                    data-organizer-delete
                                    data-delete-url="{{ route('organizer.events.access-codes.destroy', [$event, $code]) }}"
                                    data-delete-title="Delete access code?"
                                    data-delete-message="Remove “{{ $code->code }}” from this event? This cannot be undone."
                                    data-delete-confirm-label="Delete code"
                                >
                                    Delete
                                </button>
                            </div>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="table-td" colspan="4">No access codes yet.</td>
                    </tr>
                @endforelse
            </tbody>

            <x-slot:footer>
                <div class="flex items-center justify-end">
                    {{ $codes->links() }}
                </div>
            </x-slot:footer>
        </x-admin.table-shell>
    </div>
@endsection

