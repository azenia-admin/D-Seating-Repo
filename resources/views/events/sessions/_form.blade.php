@php
    $input = 'mt-1 block w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-200';
    $label = 'text-sm font-medium text-slate-700';
    $help = 'mt-1 text-xs text-slate-500';
@endphp

<div class="page-stack">
    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <label class="{{ $label }}">Title</label>
            <input class="{{ $input }}" name="title" value="{{ old('title', $session->title) }}" required maxlength="255">
            @error('title') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>

        <div>
            <label class="{{ $label }}">Status</label>
            <select class="{{ $input }}" name="status" required>
                @php($status = old('status', $session->status ?? 'draft'))
                <option value="draft" @selected($status === 'draft')>Draft</option>
                <option value="published" @selected($status === 'published')>Published</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
            @error('status') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>

    <div>
        <label class="{{ $label }}">Description</label>
        <textarea class="{{ $input }}" name="description" rows="5">{{ old('description', $session->description) }}</textarea>
        @error('description') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <label class="{{ $label }}">Starts at</label>
            <input
                class="{{ $input }} js-session-datetime"
                type="text"
                name="starts_at"
                value="{{ old('starts_at', optional($session->starts_at)->format('Y-m-d\\TH:i')) }}"
                placeholder="Select…"
                autocomplete="off"
            >
            <div class="{{ $help }}">Optional. Leave blank if you’ll schedule later.</div>
            @error('starts_at') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Ends at</label>
            <input
                class="{{ $input }} js-session-datetime"
                type="text"
                name="ends_at"
                value="{{ old('ends_at', optional($session->ends_at)->format('Y-m-d\\TH:i')) }}"
                placeholder="Select…"
                autocomplete="off"
            >
            @error('ends_at') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div>
            <label class="{{ $label }}">Room</label>
            <input class="{{ $input }}" name="room" value="{{ old('room', $session->room) }}" maxlength="150">
            @error('room') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Capacity</label>
            <input class="{{ $input }}" type="number" min="1" name="capacity" value="{{ old('capacity', $session->capacity) }}">
            @error('capacity') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Type</label>
            @php($type = old('session_type', $session->session_type ?? 'regular'))
            <select class="{{ $input }}" name="session_type">
                @foreach (['regular','keynote','main_stage','workshop','panel','networking','break','other'] as $t)
                    <option value="{{ $t }}" @selected($type === $t)>{{ ucwords(str_replace('_',' ', $t)) }}</option>
                @endforeach
            </select>
            @error('session_type') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <input type="hidden" name="is_bookmarkable" value="0">
            <input class="mt-1" type="checkbox" name="is_bookmarkable" value="1" @checked(old('is_bookmarkable', (bool) $session->is_bookmarkable))>
            <div>
                <div class="text-sm font-medium text-slate-900">Bookmarkable</div>
                <div class="mt-1 text-xs text-slate-500">Allow attendees to bookmark this session.</div>
            </div>
        </label>
        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <input type="hidden" name="requires_rsvp" value="0">
            <input class="mt-1" type="checkbox" name="requires_rsvp" value="1" @checked(old('requires_rsvp', (bool) $session->requires_rsvp))>
            <div>
                <div class="text-sm font-medium text-slate-900">Requires RSVP</div>
                <div class="mt-1 text-xs text-slate-500">Collect RSVPs for limited-capacity sessions.</div>
            </div>
        </label>
        <div>
            <label class="{{ $label }}">Sort order</label>
            <input class="{{ $input }}" type="number" min="0" max="65535" name="sort_order" value="{{ old('sort_order', $session->sort_order ?? 0) }}">
            @error('sort_order') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

@once('sessions-flatpickr')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@endonce

@once('sessions-flatpickr-init')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof flatpickr === 'undefined') return;

            document.querySelectorAll('.js-session-datetime').forEach(function (el) {
                flatpickr(el, {
                    enableTime: true,
                    dateFormat: 'Y-m-d\\TH:i',
                    altInput: true,
                    altFormat: 'm/d/Y H:i',
                    time_24hr: true,
                    allowInput: false,
                });
            });
        });
    </script>
@endonce

