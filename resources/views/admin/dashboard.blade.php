@extends('layouts.admin')

@section('title', __('Dashboard'))

@section('page_title', __('Dashboard'))
@section('page_subtitle', __('Overview of your administration workspace'))

@section('content')
    <div class="mx-auto max-w-7xl space-y-8">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <x-admin.card title="{{ __('Signed in as') }}" description="{{ __('Your administrator account') }}">
                <p class="text-xl font-semibold tracking-tight text-slate-900">{{ auth('admin')->user()->name }}</p>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ auth('admin')->user()->email }}</p>
            </x-admin.card>
            <x-admin.card title="{{ __('Users') }}" description="{{ __('All platform users') }}">
                <p class="text-xl font-semibold tracking-tight text-slate-900">{{ (int) ($totalUsers ?? 0) }}</p>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.users.index') }}">{{ __('Open users') }}</a>
                </p>
            </x-admin.card>
            <x-admin.card title="{{ __('Events') }}" description="{{ __('All events created') }}">
                <p class="text-xl font-semibold tracking-tight text-slate-900">{{ (int) ($totalEvents ?? 0) }}</p>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.events.index') }}">{{ __('Open events') }}</a>
                </p>
            </x-admin.card>
            <x-admin.card title="{{ __('Orders') }}" description="{{ __('All checkout transactions') }}">
                <p class="text-xl font-semibold tracking-tight text-slate-900">{{ (int) ($totalOrders ?? 0) }}</p>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.orders.index') }}">{{ __('Open orders') }}</a>
                </p>
            </x-admin.card>
        </div>

        <x-admin.table-shell title="{{ __('Users') }}" description="{{ __('All users (including users with 0 events)') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Name') }}</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Email') }}</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Events') }}</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Last event created') }}</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Plan') }}</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Payment') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse(($users ?? collect()) as $u)
                    <tr class="transition-colors hover:bg-slate-50/80">
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.users.show', $u->id) }}">
                                {{ $u->name ?: '—' }}
                            </a>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">
                            {{ $u->email }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            {{ (int) ($u->events_count ?? 0) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">
                            @if (!empty($u->last_event_at))
                                {{ \Illuminate\Support\Carbon::parse($u->last_event_at)->format('M j, Y g:i A') }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ __('Free') }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">—</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-600">
                            {{ __('No users found.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>

        @if (($users ?? null) instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <div>
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
