@extends('layouts.organizer')

@section('title', __('Edit Role'))
@section('page_title', __('Edit Role'))
@section('page_subtitle', $role->name)

@section('content')
<div class="reg-page">
    <div class="reg-main" style="max-width:860px;">
        <form
            method="POST"
            action="{{ route('organizer.events.roles.update', [$event, $role]) }}"
            id="role-form"
            novalidate
        >
            @csrf
            @method('PUT')

            {{-- Role name & description --}}
            <div class="reg-card mb-5">
                <div class="mb-5 text-base font-semibold text-slate-800">{{ __('Role Details') }}</div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2 sm:max-w-sm">
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                            {{ __('Role name') }} <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            id="name"
                            maxlength="100"
                            value="{{ old('name', $role->name) }}"
                            placeholder="{{ __('e.g. Check-in Staff, Registration Manager') }}"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('name') border-red-500 @enderror"
                            autofocus
                        />
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="block text-sm font-medium text-slate-700 mb-1">
                            {{ __('Description') }} <span class="text-slate-400 font-normal text-xs">(optional)</span>
                        </label>
                        <textarea
                            name="description"
                            id="description"
                            rows="2"
                            maxlength="500"
                            placeholder="{{ __('Briefly describe what this role is for.') }}"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('description') border-red-500 @enderror"
                        >{{ old('description', $role->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Permissions --}}
            <div class="reg-card mb-5">
                <div class="mb-1 text-base font-semibold text-slate-800">{{ __('Permissions') }}</div>
                <p class="mb-5 text-sm text-slate-500">{{ __('Choose what team members with this role are allowed to do.') }}</p>

                @error('permissions')
                    <p class="mb-4 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('permissions.*')
                    <p class="mb-4 text-sm text-red-600">{{ $message }}</p>
                @enderror

                @php $permissionSelection = old('permissions', $role->permissions ?? []); @endphp
                @include('organizer.events.roles._permissions_matrix', [
                    'grouped' => $grouped,
                    'permissionSelection' => $permissionSelection,
                ])
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('organizer.events.roles.index', $event) }}" class="reg-btn reg-btn-ghost">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="reg-btn reg-btn-primary">
                    {{ __('Save Changes') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
