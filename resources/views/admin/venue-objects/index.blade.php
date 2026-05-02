@extends('layouts.admin')

@section('title', __('Venue Objects'))
@section('page_title', __('Venue Objects'))
@section('page_subtitle', __('Manage rows, tables, and shapes in a venue layout.'))

@section('content')
    @php
        $filterControl =
            'h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
        $btnPrimary =
            'inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-md bg-slate-900 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-slate-800';
        $btnSecondary =
            'inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50';
        $btnEdit =
            'inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50';
        $btnDelete =
            'inline-flex h-9 items-center gap-1.5 rounded-md border border-red-200 bg-white px-3 text-sm font-medium text-red-700 transition-colors hover:bg-red-50';
    @endphp

    <div class="mx-auto max-w-7xl space-y-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('admin.venue-objects.create') }}" class="{{ $btnPrimary }}">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10 4a1 1 0 011 1v4h4a1 1 0 110 2h-4v4a1 1 0 11-2 0v-4H5a1 1 0 110-2h4V5a1 1 0 011-1z" />
                </svg>
                {{ __('New venue object') }}
            </a>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <form method="GET" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="md:col-span-2">
                        <label class="sr-only" for="q">{{ __('Search') }}</label>
                        <input
                            id="q"
                            name="q"
                            type="text"
                            value="{{ $search }}"
                            placeholder="{{ __('Search by label/section...') }}"
                            class="{{ $filterControl }}"
                        />
                    </div>
                    <div>
                        <label class="sr-only" for="object_type">{{ __('Object type') }}</label>
                        <select id="object_type" name="object_type" class="{{ $filterControl }}">
                            <option value="">{{ __('All types') }}</option>
                            <option value="row" @selected($objectType === 'row')>{{ __('Row') }}</option>
                            <option value="table" @selected($objectType === 'table')>{{ __('Table') }}</option>
                            <option value="shape" @selected($objectType === 'shape')>{{ __('Shape') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="sr-only" for="venue_layout_id">{{ __('Venue layout ID') }}</label>
                        <input
                            id="venue_layout_id"
                            name="venue_layout_id"
                            type="text"
                            value="{{ $layoutId }}"
                            placeholder="{{ __('Venue layout UUID (optional)') }}"
                            class="{{ $filterControl }}"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-3 md:col-span-2 xl:col-span-4">
                        <button type="submit" class="{{ $btnPrimary }}">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path
                                    fill-rule="evenodd"
                                    d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l3.817 3.817a1 1 0 01-1.414 1.414l-3.817-3.817A6 6 0 012 8z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            {{ __('Filter') }}
                        </button>
                        <a href="{{ route('admin.venue-objects.index') }}" class="{{ $btnSecondary }}">
                            {{ __('Reset') }}
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-700">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Type') }}</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Label') }}</th>
                            <th scope="col" class="hidden px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 lg:table-cell">
                                {{ __('Layout') }}
                            </th>
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($venueObjects as $venueObject)
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-6 py-4 align-top text-sm">
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium capitalize text-slate-700">
                                        {{ $venueObject->object_type }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <div class="font-medium text-slate-900">{{ $venueObject->label ?: __('(no label)') }}</div>
                                    @if ($venueObject->section_label)
                                        <div class="mt-1 text-sm leading-relaxed text-slate-600">{{ __('Section:') }} {{ $venueObject->section_label }}</div>
                                    @endif
                                    <div class="mt-2 font-mono text-xs text-slate-500 lg:hidden">
                                        {{ \Illuminate\Support\Str::limit($venueObject->venue_layout_id, 18, '…') }}
                                    </div>
                                </td>
                                <td class="hidden px-6 py-4 align-top text-sm lg:table-cell">
                                    <div class="font-mono text-xs leading-relaxed text-slate-600">{{ $venueObject->venue_layout_id }}</div>
                                </td>
                                <td class="px-6 py-4 text-right align-top">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('admin.venue-objects.edit', $venueObject) }}" class="{{ $btnEdit }}">
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path d="M13.586 3.586a2 2 0 112.828 2.828l-8.5 8.5a1 1 0 01-.39.242l-3 1a1 1 0 01-1.265-1.265l1-3a1 1 0 01.242-.39l8.5-8.5z" />
                                                <path d="M12.121 5.05l2.829 2.829" />
                                            </svg>
                                            <span class="hidden sm:inline">{{ __('Edit') }}</span>
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.venue-objects.destroy', $venueObject) }}"
                                            onsubmit="return confirm('{{ __('Delete this venue object? This action cannot be undone.') }}')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="{{ $btnDelete }}">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M6 2a1 1 0 00-1 1v1H3a1 1 0 100 2h1v10a2 2 0 002 2h8a2 2 0 002-2V6h1a1 1 0 100-2h-2V3a1 1 0 00-1-1H6zm2 5a1 1 0 012 0v8a1 1 0 11-2 0V7zm5 0a1 1 0 10-2 0v8a1 1 0 102 0V7z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                                <span class="hidden sm:inline">{{ __('Delete') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-14 text-center text-sm leading-relaxed text-slate-600">
                                    {{ __('No venue objects found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50/80 px-6 py-4">
                {{ $venueObjects->links() }}
            </div>
        </div>
    </div>
@endsection
