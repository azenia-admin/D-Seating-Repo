{{-- Expects: $event, $customRoles, $selectedMembership (nullable) --}}
<div class="team-field" data-field="role">
    <label for="role" class="block text-sm font-medium text-slate-700 mb-1">
        {{ __('Role') }} <span class="text-red-600" aria-hidden="true">*</span>
    </label>
    <select
        name="role"
        id="role"
        class="team-field-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 @error('role') border-red-500 @enderror"
        aria-required="true"
    >
        <option value="">{{ __('Select role') }}</option>
        <optgroup label="{{ __('Built-in') }}">
            <option
                value="{{ \App\Models\EventTeamMember::ROLE_STAFF }}"
                @selected((string) ($selectedMembership ?? '') === \App\Models\EventTeamMember::ROLE_STAFF)
            >{{ __('Event staff') }}</option>
            <option
                value="{{ \App\Models\EventTeamMember::ROLE_EVENT_ADMIN }}"
                @selected((string) ($selectedMembership ?? '') === \App\Models\EventTeamMember::ROLE_EVENT_ADMIN)
            >{{ __('Event admin') }}</option>
        </optgroup>
        @if ($customRoles->isNotEmpty())
            <optgroup label="{{ __('Custom roles') }}">
                @foreach ($customRoles as $customRole)
                    <option
                        value="{{ $customRole->id }}"
                        @selected((string) ($selectedMembership ?? '') === (string) $customRole->id)
                    >{{ $customRole->name }}</option>
                @endforeach
            </optgroup>
        @endif
    </select>
    @if ($customRoles->isEmpty())
        <p class="mt-1 text-xs text-slate-500">
            <a href="{{ route('organizer.events.roles.index', $event) }}" class="text-indigo-600 underline hover:text-indigo-800">
                {{ __('Create custom roles') }}
            </a>
            {{ __('to assign granular permissions.') }}
        </p>
    @endif
    <p class="mt-1 text-sm text-red-600 {{ $errors->has('role') ? '' : 'hidden' }}" data-field-error="role" role="alert">{{ $errors->first('role') }}</p>
</div>
