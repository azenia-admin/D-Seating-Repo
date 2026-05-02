@php
    $input = 'mt-1 block w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200';
    $label = 'text-sm font-medium text-slate-700';
@endphp

<div class="page-stack">
    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <label class="{{ $label }}">First name</label>
            <input class="{{ $input }}" name="first_name" value="{{ old('first_name', $speaker->first_name) }}" required maxlength="100">
            @error('first_name') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Last name</label>
            <input class="{{ $input }}" name="last_name" value="{{ old('last_name', $speaker->last_name) }}" required maxlength="100">
            @error('last_name') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <label class="{{ $label }}">Email</label>
            <input class="{{ $input }}" type="email" name="email" value="{{ old('email', $speaker->email) }}" maxlength="255">
            @error('email') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Status</label>
            @php($status = old('status', $speaker->status ?? 'invited'))
            <select class="{{ $input }}" name="status" required>
                <option value="invited" @selected($status === 'invited')>Invited</option>
                <option value="confirmed" @selected($status === 'confirmed')>Confirmed</option>
                <option value="declined" @selected($status === 'declined')>Declined</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
            @error('status') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <label class="{{ $label }}">Title</label>
            <input class="{{ $input }}" name="title" value="{{ old('title', $speaker->title) }}" maxlength="150">
            @error('title') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Company</label>
            <input class="{{ $input }}" name="company" value="{{ old('company', $speaker->company) }}" maxlength="150">
            @error('company') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>

    <div>
        <label class="{{ $label }}">Bio</label>
        <textarea class="{{ $input }}" name="bio" rows="5">{{ old('bio', $speaker->bio) }}</textarea>
        @error('bio') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div>
            <label class="{{ $label }}">LinkedIn URL</label>
            <input class="{{ $input }}" name="linkedin_url" value="{{ old('linkedin_url', $speaker->linkedin_url) }}" maxlength="500">
            @error('linkedin_url') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Twitter/X URL</label>
            <input class="{{ $input }}" name="twitter_url" value="{{ old('twitter_url', $speaker->twitter_url) }}" maxlength="500">
            @error('twitter_url') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Website URL</label>
            <input class="{{ $input }}" name="website_url" value="{{ old('website_url', $speaker->website_url) }}" maxlength="500">
            @error('website_url') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <input type="hidden" name="is_featured" value="0">
            <input class="mt-1" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', (bool) $speaker->is_featured))>
            <div>
                <div class="text-sm font-medium text-slate-900">Featured</div>
                <div class="mt-1 text-xs text-slate-500">Highlight this speaker on the public page.</div>
            </div>
        </label>
        <div>
            <label class="{{ $label }}">Sort order</label>
            <input class="{{ $input }}" type="number" min="0" max="65535" name="sort_order" value="{{ old('sort_order', $speaker->sort_order ?? 0) }}">
            @error('sort_order') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

