@extends('layouts.organizer')

@section('title', __('Edit team member'))
@section('page_title', __('Edit team member'))
@section('page_subtitle', '')

@php
    $accepted = $member->accepted_at !== null;
    $disabledAttrs = $accepted ? 'disabled aria-disabled=true tabindex=-1' : '';
    $disabledClass = $accepted ? 'bg-slate-50 text-slate-600 cursor-not-allowed' : '';
    $requiredData = $accepted ? 'role' : 'email,role';
    $selectedMembership = old('role', $member->event_role_id ?: $member->role);
@endphp

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="reg-card">
                <div class="text-lg font-medium text-slate-900 mb-4">{{ __('Invite a team member') }}</div>
                <form
                    id="team-member-form"
                    data-team-ajax="1"
                    data-action="{{ route('organizer.events.team-members.update', ['event' => $event, 'eventTeamMember' => $member]) }}"
                    data-redirect="{{ route('organizer.events.settings.team', $event) }}"
                    data-processing-label="{{ __('Processing…') }}"
                    data-submit-label="{{ __('Save changes') }}"
                    data-required="{{ $requiredData }}"
                    class="grid gap-4 sm:grid-cols-2"
                    novalidate
                >
                    @csrf
                    @method('PUT')

                    <div class="team-field" data-field="first_name">
                        <label for="first_name" class="block text-sm font-medium text-slate-700 mb-1">{{ __('First name') }}</label>
                        <input
                            type="text"
                            name="first_name"
                            id="first_name"
                            maxlength="120"
                            value="{{ old('first_name', $member->invite_first_name) }}"
                            class="team-field-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 {{ $disabledClass }} @error('first_name') border-red-500 @enderror"
                            autocomplete="given-name"
                            {!! $disabledAttrs !!}
                        />
                        <p class="mt-1 text-sm text-red-600 {{ $errors->has('first_name') ? '' : 'hidden' }}" data-field-error="first_name" role="alert">{{ $errors->first('first_name') }}</p>
                    </div>

                    <div class="team-field" data-field="last_name">
                        <label for="last_name" class="block text-sm font-medium text-slate-700 mb-1">{{ __('Last name') }}</label>
                        <input
                            type="text"
                            name="last_name"
                            id="last_name"
                            maxlength="120"
                            value="{{ old('last_name', $member->invite_last_name) }}"
                            class="team-field-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 {{ $disabledClass }} @error('last_name') border-red-500 @enderror"
                            autocomplete="family-name"
                            {!! $disabledAttrs !!}
                        />
                        <p class="mt-1 text-sm text-red-600 {{ $errors->has('last_name') ? '' : 'hidden' }}" data-field-error="last_name" role="alert">{{ $errors->first('last_name') }}</p>
                    </div>

                    <div class="team-field" data-field="email">
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                            {{ __('Email') }}
                            @if (! $accepted)
                                <span class="text-red-600" aria-hidden="true">*</span>
                            @endif
                        </label>
                        @if ($accepted)
                            <input
                                type="email"
                                id="email"
                                value="{{ $member->invite_email }}"
                                class="w-full rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-700"
                                readonly
                            />
                            <p class="mt-1 text-xs text-slate-500">
                                {{ __('Email cannot be changed after the invite is accepted.') }}
                            </p>
                            <p class="mt-1 text-sm text-red-600 hidden" data-field-error="email" role="alert"></p>
                        @else
                            <input
                                type="email"
                                name="email"
                                id="email"
                                maxlength="191"
                                value="{{ old('email', $member->invite_email) }}"
                                class="team-field-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('email') border-red-500 @enderror"
                                autocomplete="email"
                                aria-required="true"
                            />
                            <p class="mt-1 text-sm text-red-600 {{ $errors->has('email') ? '' : 'hidden' }}" data-field-error="email" role="alert">{{ $errors->first('email') }}</p>
                        @endif
                    </div>

                    @include('organizer.events.team-members._role-select', [
                        'event' => $event,
                        'customRoles' => $customRoles,
                        'selectedMembership' => $selectedMembership,
                    ])

                    <div class="team-field" data-field="phone">
                        <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">{{ __('Phone (optional)') }}</label>
                        <input
                            type="text"
                            name="phone"
                            id="phone"
                            maxlength="40"
                            value="{{ old('phone', $member->invite_phone) }}"
                            class="team-field-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 {{ $disabledClass }} @error('phone') border-red-500 @enderror"
                            autocomplete="tel"
                            {!! $disabledAttrs !!}
                        />
                        <p class="mt-1 text-sm text-red-600 {{ $errors->has('phone') ? '' : 'hidden' }}" data-field-error="phone" role="alert">{{ $errors->first('phone') }}</p>
                    </div>

                    <div class="team-field" data-field="title">
                        <label for="title" class="block text-sm font-medium text-slate-700 mb-1">{{ __('Title (optional)') }}</label>
                        <input
                            type="text"
                            name="title"
                            id="title"
                            maxlength="120"
                            value="{{ old('title', $member->invite_title) }}"
                            class="team-field-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 {{ $disabledClass }} @error('title') border-red-500 @enderror"
                            autocomplete="organization-title"
                            {!! $disabledAttrs !!}
                        />
                        <p class="mt-1 text-sm text-red-600 {{ $errors->has('title') ? '' : 'hidden' }}" data-field-error="title" role="alert">{{ $errors->first('title') }}</p>
                    </div>

                    <div class="team-field sm:col-span-2" data-field="note">
                        <label for="note" class="block text-sm font-medium text-slate-700 mb-1">{{ __('Note (optional)') }}</label>
                        <textarea
                            name="note"
                            id="note"
                            rows="4"
                            maxlength="2000"
                            class="team-field-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 {{ $disabledClass }} @error('note') border-red-500 @enderror"
                            {!! $disabledAttrs !!}
                        >{{ old('note', $member->invite_note) }}</textarea>
                        <p class="mt-1 text-sm text-red-600 {{ $errors->has('note') ? '' : 'hidden' }}" data-field-error="note" role="alert">{{ $errors->first('note') }}</p>
                        @if ($accepted)
                            <p class="mt-1 text-xs text-slate-500">
                                {{ __('This member has accepted the invitation. Invite details are locked; you can still change the role.') }}
                            </p>
                        @endif
                    </div>

                    <div class="sm:col-span-2 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ route('organizer.events.settings.team', $event) }}" class="reg-btn reg-btn-ghost">
                            {{ __('Cancel') }}
                        </a>
                        <button type="submit" class="reg-btn reg-btn-primary" data-team-member-submit>
                            {{ __('Save changes') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('organizer.events.team-members._form-ajax-script')
@endpush
