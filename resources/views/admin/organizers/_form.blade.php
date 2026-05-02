@php
    /** @var \App\Models\User $organizer */
    $isEdit = isset($organizer) && filled($organizer->id);
@endphp

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="first_name" class="mb-1.5 block text-sm font-medium text-slate-700">First name</label>
        <input
            id="first_name"
            name="first_name"
            type="text"
            value="{{ old('first_name', $organizer->first_name ?? '') }}"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
        />
    </div>
    <div>
        <label for="last_name" class="mb-1.5 block text-sm font-medium text-slate-700">Last name</label>
        <input
            id="last_name"
            name="last_name"
            type="text"
            value="{{ old('last_name', $organizer->last_name ?? '') }}"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
        />
    </div>
    <div class="md:col-span-2">
        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email', $organizer->email ?? '') }}"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
        />
    </div>
    <div>
        <label for="timezone" class="mb-1.5 block text-sm font-medium text-slate-700">Timezone</label>
        <input
            id="timezone"
            name="timezone"
            type="text"
            value="{{ old('timezone', $organizer->timezone ?? 'UTC') }}"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
        />
    </div>
    @if ($isEdit)
        <div>
            <label for="is_active" class="mb-1.5 block text-sm font-medium text-slate-700">Status</label>
            <select
                id="is_active"
                name="is_active"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="1" @selected(old('is_active', (int) ($organizer->is_active ?? 1)) === 1)>Active</option>
                <option value="0" @selected(old('is_active', (int) ($organizer->is_active ?? 1)) === 0)>Inactive</option>
            </select>
        </div>
    @endif
    <div class="md:col-span-2">
        <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
            Password {{ $isEdit ? '(leave blank to keep current)' : '' }}
        </label>
        <input
            id="password"
            name="password"
            type="password"
            {{ $isEdit ? '' : 'required' }}
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
        />
    </div>
    <div class="md:col-span-2">
        <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirm password</label>
        <input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            {{ $isEdit ? '' : 'required' }}
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
        />
    </div>
</div>

