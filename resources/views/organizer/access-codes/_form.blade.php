@php
    $isEdit = ($isEdit ?? false) === true;
    $rawSelected = old('unlocks_ticket_type_ids', $accessCode->unlocks_ticket_type_ids ?? []);
    $selectedUnlocks = is_array($rawSelected) ? array_map('strval', $rawSelected) : [];
@endphp

<div class="form-card">
    <section>
        <h2 class="section-title">Access code</h2>
        <p class="section-desc">Codes are stored uppercase without spaces. They unlock the selected ticket types for buyers who enter the code.</p>

        <div class="form-grid">
            <div>
                <label class="form-label" for="code">Code <span class="text-red-600">*</span></label>
                <input class="input" data-promo-input id="code" name="code" value="{{ old('code', $accessCode->code) }}"
                    placeholder="VIP2026" autocomplete="off" />
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="code" role="alert"></p>
            </div>
            <div>
                <label class="form-label" for="is_active">Status</label>
                <select class="select" data-promo-input id="is_active" name="is_active">
                    <option value="1" @selected((bool) old('is_active', $accessCode->is_active ?? true) === true)>Active</option>
                    <option value="0" @selected((bool) old('is_active', $accessCode->is_active ?? true) === false)>Inactive</option>
                </select>
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="is_active" role="alert"></p>
            </div>
            <div class="col-span-full">
                <label class="form-label">Unlocks ticket types <span class="text-red-600">*</span></label>
                <div class="fsel" data-fsel>
                    <button type="button" class="fsel-trigger" data-fsel-trigger
                            aria-haspopup="listbox" aria-expanded="false">
                        <span class="fsel-ph" data-fsel-ph>Select ticket types…</span>
                        <svg class="fsel-arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="fsel-panel" data-fsel-panel hidden>
                        <div class="fsel-search-row">
                            <svg class="fsel-search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/>
                            </svg>
                            <input class="fsel-search" type="text" placeholder="Search…" data-fsel-search autocomplete="off">
                        </div>
                        <div class="fsel-list" data-fsel-list>
                            @forelse ($ticketTypes as $tt)
                                <label class="fsel-option">
                                    <input type="checkbox" class="sr-only" data-promo-input
                                        name="unlocks_ticket_type_ids[]" value="{{ $tt->id }}"
                                        @checked(in_array((string) $tt->id, $selectedUnlocks, true)) />
                                    <span class="fsel-option-box" aria-hidden="true"></span>
                                    <span class="fsel-option-text">{{ $tt->organizerSelectionLabel() }}</span>
                                </label>
                            @empty
                                <p class="px-3 py-4 text-center text-sm text-gray-400">{{ __('No hidden ticket types found. Create a hidden ticket type, or use a limited display link for invite-only sales.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                <p class="help-text mt-1.5">{{ __('Access codes unlock hidden tickets on the public event page after the buyer enters the code. Invite-only tickets use a limited display link (?dl=) instead.') }}</p>
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="unlocks_ticket_type_ids" role="alert"></p>
            </div>
        </div>
    </section>

    <section class="section-divider">
        <h2 class="section-title">Limits</h2>
        <p class="section-desc">Optional usage and schedule.</p>

        <div class="form-grid">
            <div>
                <label class="form-label" for="max_uses">Usage limit</label>
                <input class="input" data-promo-input id="max_uses" name="max_uses" type="number" min="1"
                    value="{{ old('max_uses', $accessCode->max_uses) }}" placeholder="Unlimited if empty" />
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="max_uses" role="alert"></p>
            </div>
            <div></div>
            <div>
                <label class="form-label" for="valid_from">Valid from</label>
                <input class="input" data-promo-input id="valid_from" name="valid_from" type="datetime-local"
                    value="{{ old('valid_from', optional($accessCode->valid_from)->format('Y-m-d\\TH:i')) }}" />
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="valid_from" role="alert"></p>
            </div>
            <div>
                <label class="form-label" for="valid_until">Valid until</label>
                <input class="input" data-promo-input id="valid_until" name="valid_until" type="datetime-local"
                    value="{{ old('valid_until', optional($accessCode->valid_until)->format('Y-m-d\\TH:i')) }}" />
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="valid_until" role="alert"></p>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ route('organizer.events.registration.discountCodes', ['event' => $event, 'tab' => 'access']) }}"
            class="btn-ghost">Cancel</a>
        <button type="submit" class="btn-solid">{{ $isEdit ? 'Update access code' : 'Create access code' }}</button>
    </div>
</div>
