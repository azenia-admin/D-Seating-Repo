@php
    $isEdit = $ticketType->exists;
    $events = $events ?? collect();
    $ticketScope = old(
        'ticket_scope',
        $ticketType->exists ? ($ticketType->event_id ? 'event' : 'generic') : 'event',
    );
    $selectedEventId = old('event_id', $ticketType->event_id);

    $inputBase =
        'block h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
    $selectBase = $inputBase;
    $textareaBase =
        'block w-full min-h-[5.5rem] rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm leading-relaxed text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
    $err = 'border-red-500 focus:border-red-500 focus:ring-red-200';
@endphp

<div class="space-y-10">
    <div class="space-y-6">
        <div class="space-y-2">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">{{ __('Basic Info') }}</h3>
            <p class="text-sm leading-relaxed text-slate-600">{{ __('Core details that identify this ticket type.') }}</p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="space-y-3 md:col-span-2">
                <span class="block text-sm font-medium text-slate-700">{{ __('Applies to') }}</span>
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-slate-50/80 p-4 sm:min-w-[14rem]">
                        <input
                            type="radio"
                            name="ticket_scope"
                            value="event"
                            class="mt-1 h-4 w-4 shrink-0 border-slate-300 text-slate-900 focus:ring-slate-900/20"
                            @checked($ticketScope === 'event')
                            data-ticket-scope-radio
                        />
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-slate-900">{{ __('Single event') }}</span>
                            <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">{{ __('Choose the event this ticket type belongs to.') }}</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-slate-50/80 p-4 sm:min-w-[14rem]">
                        <input
                            type="radio"
                            name="ticket_scope"
                            value="generic"
                            class="mt-1 h-4 w-4 shrink-0 border-slate-300 text-slate-900 focus:ring-slate-900/20"
                            @checked($ticketScope === 'generic')
                            data-ticket-scope-radio
                        />
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-slate-900">{{ __('Platform-wide (generic)') }}</span>
                            <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">{{ __('Reusable on every event; inventory must stay unlimited.') }}</span>
                        </span>
                    </label>
                </div>
                @error('ticket_scope')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2 md:col-span-2">
                <label for="admin_ticket_scope_event_id" class="block text-sm font-medium text-slate-700">{{ __('Event') }}</label>
                <select
                    id="admin_ticket_scope_event_id"
                    name="event_id"
                    class="{{ $selectBase }} @error('event_id') {{ $err }} @enderror"
                    data-ticket-scope-event-select
                >
                    <option value="">{{ __('Select an event…') }}</option>
                    @foreach ($events as $ev)
                        <option value="{{ $ev->id }}" @selected((string) $selectedEventId === (string) $ev->id)>
                            {{ $ev->name }}
                            @if (! empty($ev->slug))
                                ({{ $ev->slug }})
                            @endif
                            — {{ \Illuminate\Support\Str::headline((string) ($ev->status ?? '')) }}
                        </option>
                    @endforeach
                </select>
                @error('event_id')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="name" class="block text-sm font-medium text-slate-700">{{ __('Name') }}</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $ticketType->name) }}"
                    placeholder="{{ __('e.g. General Admission') }}"
                    class="{{ $inputBase }} @error('name') {{ $err }} @enderror"
                    required
                />
                @error('name')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2 md:col-span-2">
                <label for="description" class="block text-sm font-medium text-slate-700">{{ __('Description') }}</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="{{ __('Optional description shown to attendees...') }}"
                    class="richtext-editor {{ $textareaBase }} @error('description') {{ $err }} @enderror"
                >{{ old('description', $ticketType->description) }}</textarea>
                @error('description')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="space-y-6 border-t border-slate-200 pt-10">
        <div class="space-y-2">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">{{ __('Pricing & Quantity') }}</h3>
            <p class="text-sm leading-relaxed text-slate-600">{{ __('Set pricing, fees, and available inventory.') }}</p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="space-y-2">
                <label for="price_cents" class="block text-sm font-medium text-slate-700">{{ __('Price (cents)') }}</label>
                <input
                    id="price_cents"
                    name="price_cents"
                    type="number"
                    min="0"
                    value="{{ old('price_cents', $ticketType->price_cents ?? 0) }}"
                    class="{{ $inputBase }} @error('price_cents') {{ $err }} @enderror"
                    required
                />
                @error('price_cents')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="quantity_total" class="block text-sm font-medium text-slate-700">{{ __('Total quantity') }}</label>
                <input
                    id="quantity_total"
                    name="quantity_total"
                    type="number"
                    min="0"
                    value="{{ old('quantity_total', $ticketType->quantity_total) }}"
                    class="{{ $inputBase }} @error('quantity_total') {{ $err }} @enderror"
                    data-ticket-scope-qty-input
                />
                <p class="text-sm leading-relaxed text-slate-600" data-ticket-scope-def-hint>{{ __('Leave blank for unlimited.') }}</p>
                <p class="hidden text-sm leading-relaxed text-slate-600" data-ticket-scope-qty-hint-generic>
                    {{ __('Generic types always use unlimited inventory.') }}
                </p>
                @error('quantity_total')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="fee_type" class="block text-sm font-medium text-slate-700">{{ __('Fee type') }}</label>
                <select
                    id="fee_type"
                    name="fee_type"
                    class="{{ $selectBase }} @error('fee_type') {{ $err }} @enderror"
                    required
                >
                    @php $ft = old('fee_type', $ticketType->fee_type ?? 'absorb'); @endphp
                    <option value="absorb" @selected($ft === 'absorb')>{{ __('Absorb') }}</option>
                    <option value="pass_through" @selected($ft === 'pass_through')>{{ __('Pass through') }}</option>
                </select>
                @error('fee_type')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="fee_percent" class="block text-sm font-medium text-slate-700">{{ __('Fee percent') }}</label>
                <input
                    id="fee_percent"
                    name="fee_percent"
                    type="number"
                    min="0"
                    max="100"
                    step="0.01"
                    value="{{ old('fee_percent', $ticketType->fee_percent ?? 0) }}"
                    class="{{ $inputBase }} @error('fee_percent') {{ $err }} @enderror"
                    required
                />
                @error('fee_percent')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="space-y-6 border-t border-slate-200 pt-10">
        <div class="space-y-2">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">{{ __('Order Limits') }}</h3>
            <p class="text-sm leading-relaxed text-slate-600">{{ __('Control how many tickets can be purchased per order.') }}</p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="space-y-2">
                <label for="min_per_order" class="block text-sm font-medium text-slate-700">{{ __('Min per order') }}</label>
                <input
                    id="min_per_order"
                    name="min_per_order"
                    type="number"
                    min="1"
                    max="255"
                    value="{{ old('min_per_order', $ticketType->min_per_order ?? 1) }}"
                    class="{{ $inputBase }} @error('min_per_order') {{ $err }} @enderror"
                    required
                />
                @error('min_per_order')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="max_per_order" class="block text-sm font-medium text-slate-700">{{ __('Max per order') }}</label>
                <input
                    id="max_per_order"
                    name="max_per_order"
                    type="number"
                    min="1"
                    max="255"
                    value="{{ old('max_per_order', $ticketType->max_per_order) }}"
                    class="{{ $inputBase }} @error('max_per_order') {{ $err }} @enderror"
                />
                @error('max_per_order')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2 md:col-span-2">
                <label for="sort_order" class="block text-sm font-medium text-slate-700">{{ __('Sort order') }}</label>
                <input
                    id="sort_order"
                    name="sort_order"
                    type="number"
                    min="0"
                    max="65535"
                    value="{{ old('sort_order', $ticketType->sort_order ?? 0) }}"
                    class="{{ $inputBase }} @error('sort_order') {{ $err }} @enderror"
                    required
                />
                @error('sort_order')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="space-y-6 border-t border-slate-200 pt-10">
        <div class="space-y-2">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">{{ __('Sales Schedule') }}</h3>
            <p class="text-sm leading-relaxed text-slate-600">{{ __('Optionally limit when this ticket type is available.') }}</p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="space-y-2">
                <label for="sales_start_at" class="block text-sm font-medium text-slate-700">{{ __('Sales start') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zM4 8h12v8H4V8z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </span>
                    <input
                        id="sales_start_at"
                        name="sales_start_at"
                        type="datetime-local"
                        value="{{ old('sales_start_at', optional($ticketType->sales_start_at)->format('Y-m-d\\TH:i')) }}"
                        class="block h-10 w-full rounded-md border border-slate-300 bg-white py-2 pl-10 pr-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15 @error('sales_start_at') {{ $err }} @enderror"
                    />
                </div>
                @error('sales_start_at')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2">
                <label for="sales_end_at" class="block text-sm font-medium text-slate-700">{{ __('Sales end') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zM4 8h12v8H4V8z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </span>
                    <input
                        id="sales_end_at"
                        name="sales_end_at"
                        type="datetime-local"
                        value="{{ old('sales_end_at', optional($ticketType->sales_end_at)->format('Y-m-d\\TH:i')) }}"
                        class="block h-10 w-full rounded-md border border-slate-300 bg-white py-2 pl-10 pr-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15 @error('sales_end_at') {{ $err }} @enderror"
                    />
                </div>
                @error('sales_end_at')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="space-y-6 border-t border-slate-200 pt-10">
        <div class="space-y-2">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">{{ __('Settings') }}</h3>
            <p class="text-sm leading-relaxed text-slate-600">{{ __('Fine-tune how this ticket type behaves in your sales flow.') }}</p>
        </div>

        <div class="space-y-4 rounded-lg border border-slate-200 bg-slate-50/80 p-5">
            <div class="space-y-2">
                <label for="visibility" class="block text-sm font-medium text-slate-700">{{ __('Visibility') }}</label>
                <select
                    id="visibility"
                    name="visibility"
                    class="{{ $selectBase }} @error('visibility') {{ $err }} @enderror"
                    required
                >
                    @php $vis = old('visibility', $ticketType->visibility ?? 'public'); @endphp
                    <option value="public" @selected($vis === 'public')>{{ __('Public') }}</option>
                    <option value="hidden" @selected($vis === 'hidden')>{{ __('Hidden') }}</option>
                    <option value="invite_only" @selected($vis === 'invite_only')>{{ __('Invite only') }}</option>
                </select>
                @error('visibility')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex cursor-pointer items-start gap-3">
                <input type="hidden" name="is_active" value="0" />
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', $ticketType->is_active ?? true))
                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20"
                />
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-slate-900">{{ __('Active') }}</span>
                    <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">{{ __('Inactive ticket types are hidden from sales flows.') }}</span>
                </span>
            </label>

            <label class="flex cursor-pointer items-start gap-3">
                <input type="hidden" name="seat_enabled" value="0" />
                <input
                    type="checkbox"
                    name="seat_enabled"
                    value="1"
                    @checked(old('seat_enabled', $ticketType->seat_enabled ?? false))
                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20"
                />
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-slate-900">{{ __('Seat-enabled') }}</span>
                    <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">{{ __('Requires seat selection for this ticket type.') }}</span>
                </span>
            </label>

            <label class="flex cursor-pointer items-start gap-3">
                <input type="hidden" name="requires_approval" value="0" />
                <input
                    type="checkbox"
                    name="requires_approval"
                    value="1"
                    @checked(old('requires_approval', $ticketType->requires_approval ?? false))
                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20"
                />
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-slate-900">{{ __('Requires approval') }}</span>
                    <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">{{ __('Orders for this ticket type require manual approval.') }}</span>
                </span>
            </label>
        </div>
    </div>
</div>

<div class="mt-10 flex flex-col-reverse gap-3 border-t border-slate-200 pt-8 sm:flex-row sm:justify-end">
    <a
        href="{{ route('admin.ticket-types.index') }}"
        class="inline-flex h-10 items-center justify-center rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 sm:min-w-[7.5rem]"
    >
        {{ __('Cancel') }}
    </a>
    <button
        type="submit"
        class="inline-flex h-10 items-center justify-center rounded-md bg-slate-900 px-5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-slate-800 sm:min-w-[10rem]"
    >
        {{ $isEdit ? __('Update ticket type') : __('Create ticket type') }}
    </button>
</div>

@push('scripts')
    <script>
        (function () {
            function currentScope() {
                const r = document.querySelector('input[name="ticket_scope"]:checked');
                return r ? r.value : 'event';
            }
            function syncTicketScopeUi() {
                const generic = currentScope() === 'generic';
                const sel = document.querySelector('[data-ticket-scope-event-select]');
                const qty = document.querySelector('[data-ticket-scope-qty-input]');
                const defHint = document.querySelector('[data-ticket-scope-def-hint]');
                const genHint = document.querySelector('[data-ticket-scope-qty-hint-generic]');
                if (sel) {
                    sel.disabled = generic;
                    if (generic) {
                        sel.value = '';
                    }
                }
                if (qty) {
                    qty.disabled = generic;
                    if (generic) {
                        qty.value = '';
                    }
                }
                if (defHint) {
                    defHint.classList.toggle('hidden', generic);
                }
                if (genHint) {
                    genHint.classList.toggle('hidden', !generic);
                }
            }
            document.querySelectorAll('[data-ticket-scope-radio]').forEach(function (el) {
                el.addEventListener('change', syncTicketScopeUi);
            });
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncTicketScopeUi);
            } else {
                syncTicketScopeUi();
            }
        })();
    </script>
@endpush
