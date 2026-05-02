@php
    $inputBase =
        'block h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
    $selectBase = $inputBase;
    $textareaBase =
        'block w-full min-h-[5.5rem] rounded-md border border-slate-300 bg-white px-3 py-2.5 text-sm leading-relaxed text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
    $err = 'border-red-500 focus:border-red-500 focus:ring-red-200';

    $priceDisplay = $ticketType->exists ? $ticketType->price : old('price', '0.00');
@endphp

<div class="space-y-8">
    {{-- Section: Basic Info --}}
    <div class="space-y-5">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Basic Info</h3>
            <p class="text-sm text-slate-500">Core details that buyers will see.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <label for="name" class="block text-sm font-medium text-slate-700">Name <span class="text-red-500">*</span></label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $ticketType->name ?? '') }}"
                    placeholder="e.g. General Admission"
                    class="{{ $inputBase }} @error('name') {{ $err }} @enderror"
                    required
                />
                @error('name')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="price" class="block text-sm font-medium text-slate-700">Price (USD) <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">$</span>
                    <input
                        id="price"
                        name="price"
                        type="number"
                        step="0.01"
                        min="0"
                        max="99999.99"
                        value="{{ old('price', $priceDisplay) }}"
                        placeholder="0.00"
                        class="block h-10 w-full rounded-md border border-slate-300 bg-white py-2 pl-7 pr-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15 @error('price') {{ $err }} @enderror"
                        required
                    />
                </div>
                @error('price')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5 md:col-span-2">
                <label for="description" class="block text-sm font-medium text-slate-700">Description</label>
                <textarea
                    id="ticket-description"
                    name="description"
                    rows="3"
                    placeholder="Optional description shown to buyers..."
                    class="richtext-editor {{ $textareaBase }} @error('description') {{ $err }} @enderror"
                >{{ old('description', $ticketType->description ?? '') }}</textarea>
                @error('description')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    {{-- Section: Inventory + Limits --}}
    <div class="space-y-5 border-t border-slate-200 pt-6">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Inventory & Order Limits</h3>
            <p class="text-sm text-slate-500">Control available quantity and per-order restrictions.</p>
        </div>

        @php
            $eventFormat = (string) (($event ?? null)?->event_format ?? 'in_person');
            if ($eventFormat === '') {
                $eventFormat = 'in_person';
            }
            $isVirtualEvent = $eventFormat === 'virtual';

            $seatEnabledOld = old('seat_enabled');
            if ($seatEnabledOld === null && isset($ticketType) && $ticketType->exists) {
                $seatVal = ($ticketType->seat_enabled ?? false) ? '1' : '0';
            } elseif ($seatEnabledOld !== null && $seatEnabledOld !== '') {
                $seatVal = filter_var($seatEnabledOld, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            } else {
                $seatVal = null;
            }
        @endphp

        <div class="space-y-3">
            @if ($isVirtualEvent)
                <input type="hidden" name="seat_enabled" value="0" />
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <div class="text-sm font-medium text-slate-900">Seat selection</div>
                    <p class="mt-1 text-sm text-slate-600">
                        Virtual events do not use assigned seating. This ticket type is general admission (quantity-based) only.
                    </p>
                </div>
            @else
                <fieldset class="rounded-lg border border-slate-200 p-4" aria-required="true">
                    <legend class="text-sm font-semibold text-slate-900">
                        Enable seat selection <span class="text-red-500">*</span>
                    </legend>
                    <p class="mt-1 text-sm text-slate-600">
                        Choose whether attendees pick a seat at checkout or only a ticket quantity. For reserved seating, assign rows in the seat designer to this type, then <strong>publish</strong> the map so seats exist for checkout.
                    </p>
                    <div class="mt-4 space-y-3">
                        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-white px-3 py-3 has-[:checked]:border-sky-800 has-[:checked]:ring-1 has-[:checked]:ring-sky-800/20">
                            <input
                                type="radio"
                                name="seat_enabled"
                                value="1"
                                class="mt-0.5 h-4 w-4 border-slate-300 text-sky-800 focus:ring-sky-800"
                                @checked($seatVal === '1')
                                @if ($seatVal === null) required @endif
                            />
                            <span>
                                <span class="block text-sm font-medium text-slate-900">On (reserved seating)</span>
                                <span class="mt-0.5 block text-sm text-slate-600">Buyers must choose a seat for each ticket during checkout (in-person and hybrid in-person flows).</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-white px-3 py-3 has-[:checked]:border-sky-800 has-[:checked]:ring-1 has-[:checked]:ring-sky-800/20">
                            <input
                                type="radio"
                                name="seat_enabled"
                                value="0"
                                class="mt-0.5 h-4 w-4 border-slate-300 text-sky-800 focus:ring-sky-800"
                                @checked($seatVal === '0')
                            />
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Off (general admission)</span>
                                <span class="mt-0.5 block text-sm text-slate-600">Inventory is quantity-based only; no seat assignment for this ticket type.</span>
                            </span>
                        </label>
                    </div>
                    @error('seat_enabled')
                        <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </fieldset>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <label for="quantity_total" class="block text-sm font-medium text-slate-700">Total Quantity</label>
                <input
                    id="quantity_total"
                    name="quantity_total"
                    type="number"
                    min="1"
                    value="{{ old('quantity_total', $ticketType->quantity_total ?? '') }}"
                    placeholder="Leave blank for unlimited"
                    class="{{ $inputBase }} @error('quantity_total') {{ $err }} @enderror"
                />
                @error('quantity_total')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="visibility" class="block text-sm font-medium text-slate-700">Visibility</label>
                <select
                    id="visibility"
                    name="visibility"
                    class="{{ $selectBase }} @error('visibility') {{ $err }} @enderror"
                >
                    @php $vis = old('visibility', $ticketType->visibility ?? 'public'); @endphp
                    <option value="public"      @selected($vis === 'public')>Public</option>
                    <option value="hidden"      @selected($vis === 'hidden')>Hidden</option>
                    <option value="invite_only" @selected($vis === 'invite_only')>Invite Only</option>
                </select>
                @error('visibility')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @if (empty($hideMinPerOrder))
            <div class="space-y-1.5">
                <label for="min_per_order" class="block text-sm font-medium text-slate-700">Min per Order</label>
                <input
                    id="min_per_order"
                    name="min_per_order"
                    type="number"
                    min="1"
                    max="20"
                    value="{{ old('min_per_order', $ticketType->min_per_order ?? 1) }}"
                    class="{{ $inputBase }} @error('min_per_order') {{ $err }} @enderror"
                />
                @error('min_per_order')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
            @else
                <input type="hidden" name="min_per_order" value="{{ old('min_per_order', $ticketType->min_per_order ?? 1) }}" />
            @endif

            <div class="space-y-1.5">
                <label for="max_per_order" class="block text-sm font-medium text-slate-700">Max per Order</label>
                <input
                    id="max_per_order"
                    name="max_per_order"
                    type="number"
                    min="1"
                    max="20"
                    value="{{ old('max_per_order', $ticketType->max_per_order ?? '') }}"
                    placeholder="No limit"
                    class="{{ $inputBase }} @error('max_per_order') {{ $err }} @enderror"
                />
                @error('max_per_order')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    {{-- Section: Sales Window --}}
    <div class="space-y-5 border-t border-slate-200 pt-6">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Sales Window</h3>
            <p class="text-sm text-slate-500">Optionally restrict when this ticket type can be purchased.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <label for="sales_start_at" class="block text-sm font-medium text-slate-700">Sales Start</label>
                <input
                    id="sales_start_at"
                    name="sales_start_at"
                    type="text"
                    value="{{ old('sales_start_at', optional($ticketType->sales_start_at)->format('Y-m-d\TH:i')) }}"
                    placeholder="Select date &amp; time"
                    autocomplete="off"
                    class="input @error('sales_start_at') border-red-500 focus:border-red-500 focus:ring-2 focus:ring-red-200 @enderror"
                />
                @error('sales_start_at')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="sales_end_at" class="block text-sm font-medium text-slate-700">Sales End</label>
                <input
                    id="sales_end_at"
                    name="sales_end_at"
                    type="text"
                    value="{{ old('sales_end_at', optional($ticketType->sales_end_at)->format('Y-m-d\TH:i')) }}"
                    placeholder="Select date &amp; time"
                    autocomplete="off"
                    class="input @error('sales_end_at') border-red-500 focus:border-red-500 focus:ring-2 focus:ring-red-200 @enderror"
                />
                @error('sales_end_at')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
                @if(isset($event) && $event->ends_at)
                    <p class="text-xs text-slate-500">
                        Must be before event end
                        ({{ $event->ends_at->timezone($event->timezone ?? 'UTC')->format('M j, Y g:i A T') }}).
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- Section: Fees & Settings --}}
    <div class="space-y-5 border-t border-slate-200 pt-6">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Fees & Settings</h3>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <label for="fee_percent" class="block text-sm font-medium text-slate-700">Fee Percent</label>
                <input
                    id="fee_percent"
                    name="fee_percent"
                    type="number"
                    min="0"
                    max="100"
                    step="0.01"
                    value="{{ old('fee_percent', $ticketType->fee_percent ?? '0') }}"
                    class="{{ $inputBase }} @error('fee_percent') {{ $err }} @enderror"
                />
                @error('fee_percent')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="fee_type" class="block text-sm font-medium text-slate-700">Fee Type</label>
                <select
                    id="fee_type"
                    name="fee_type"
                    class="{{ $selectBase }} @error('fee_type') {{ $err }} @enderror"
                >
                    @php $ft = old('fee_type', $ticketType->fee_type ?? 'absorb'); @endphp
                    <option value="absorb"       @selected($ft === 'absorb')>Absorb (you pay fees)</option>
                    <option value="pass_through" @selected($ft === 'pass_through')>Pass Through (buyer pays fees)</option>
                </select>
                @error('fee_type')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="space-y-3">
            <input type="hidden" name="is_active" value="0" />
            <div class="ed-switch-card">
                <div class="ed-switch-card-left">
                    <div class="ed-switch-title">Active</div>
                    <div class="ed-switch-desc">Inactive ticket types are hidden from buyers. You can turn a reserved-seat type active while you set up the map; publishing still requires every seat to have a ticket type and referenced types to be active.</div>
                </div>
                <label class="ed-switch">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $ticketType->is_active ?? true))
                    />
                    <span class="ed-switch-ui" aria-hidden="true"></span>
                </label>
            </div>
            @error('is_active')
                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror

            <input type="hidden" name="requires_approval" value="0" />
        </div>
    </div>
</div>
