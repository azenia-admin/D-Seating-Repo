@extends('layouts.admin')

@section('title', 'Organizers')
@section('page_title', 'Organizers')
@section('page_subtitle', 'Create and manage organizer accounts')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.organizers.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="q"
                    value="{{ $q ?? '' }}"
                    placeholder="Search organizer name or email"
                    class="w-72 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <button type="submit" class="btn-secondary">Search</button>
                @if (!empty($q))
                    <a href="{{ route('admin.organizers.index') }}" class="btn-secondary">Clear</a>
                @endif
            </form>

            <a href="{{ route('admin.organizers.create') }}" class="btn-primary">Add organizer</a>
        </div>

        <x-admin.table-shell title="Organizers" description="Organizer user accounts">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Name</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Email</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Timezone</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Events</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th>
                    <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($organizers as $o)
                    <tr class="transition-colors hover:bg-slate-50/80">
                        <td class="px-6 py-4 text-sm font-semibold text-slate-900">{{ $o->name ?: '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ $o->email }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ $o->timezone ?: 'UTC' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($o->events_count ?? 0) }}</td>
                        <td class="px-6 py-4 text-sm">
                            <span class="{{ (bool) $o->is_active ? 'text-emerald-700' : 'text-rose-700' }} font-semibold">
                                {{ (bool) $o->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.organizers.dashboard', $o->id) }}" class="btn-secondary">Dashboard</a>
                                <a href="{{ route('admin.organizers.edit', $o->id) }}" class="btn-secondary">Edit</a>
                                <form method="POST" action="{{ route('admin.organizers.toggle-status', $o->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary">
                                        {{ (bool) $o->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-600">No organizers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>

        <div class="flex items-center justify-end">
            {{ $organizers->links() }}
        </div>
    </div>
@endsection

