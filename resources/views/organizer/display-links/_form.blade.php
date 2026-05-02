@php
    $isEdit = ($isEdit ?? false) === true;
    $allowed = old('allowed_ticket_type_ids', $link->allowed_ticket_type_ids ?? []);
    if (! is_array($allowed)) {
        $allowed = [];
    }
    $publicBase = $event->slug ? $event->publicUrl() : null;
    $publicUrl =
        $isEdit && $publicBase && $link->token
            ? $publicBase . '?dl=' . rawurlencode((string) $link->token)
            : '';
@endphp

<div class="form-card">
    @if ($isEdit && $publicUrl !== '')
        <section>
            <h2 class="section-title">Share URL</h2>
            <p class="section-desc">Visitors only see the ticket types you allow below.</p>
            <div class="form-grid">
                <div class="col-span-full">
                    <label class="form-label" for="display_link_token">Token</label>
                    <input class="input font-mono text-sm" id="display_link_token" type="text" readonly
                        value="{{ $link->token }}" />
                </div>
                <div class="col-span-full">
                    <label class="form-label" for="display_link_public_url">Public link</label>
                    <input class="input text-sm" id="display_link_public_url" type="text" readonly value="{{ $publicUrl }}" />
                </div>
            </div>
        </section>
    @endif

    <section class="{{ $isEdit ? 'section-divider' : '' }}">
        <h2 class="section-title">Link details</h2>
        <p class="section-desc">Optional label helps you recognize this link in the list.</p>

        <div class="form-grid">
            <div class="col-span-full">
                <label class="form-label" for="label">Label</label>
                <input class="input" data-promo-input id="label" name="label" value="{{ old('label', $link->label) }}"
                    maxlength="150" placeholder="e.g. Sponsor table sales" />
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="label" role="alert"></p>
            </div>
            <div>
                <label class="form-label" for="is_active">Status</label>
                <select class="select" data-promo-input id="is_active" name="is_active">
                    <option value="1" @selected((bool) old('is_active', $link->is_active ?? true) === true)>Active</option>
                    <option value="0" @selected((bool) old('is_active', $link->is_active ?? true) === false)>Inactive</option>
                </select>
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="is_active" role="alert"></p>
            </div>
        </div>
    </section>

    <section class="section-divider">
        <h2 class="section-title">Visible ticket types <span class="text-red-600">*</span></h2>
        <p class="section-desc">{{ __('Buyers who open this link only see the ticket types you allow here — invite-only types for private or segmented sales. Hidden tickets stay on the main page and are unlocked with an access code.') }}</p>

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
                                name="allowed_ticket_type_ids[]" value="{{ $tt->id }}"
                                @checked(in_array($tt->id, $allowed, true)) />
                            <span class="fsel-option-box" aria-hidden="true"></span>
                            <span class="fsel-option-text">{{ $tt->organizerSelectionLabel() }}</span>
                        </label>
                    @empty
                        <p class="px-3 py-4 text-center text-sm text-gray-400">{{ __('No invite-only ticket types found. Create an invite-only ticket type, or use an access code for hidden tickets on the main event page.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
        <p class="help-text help-text-error mt-1.5 hidden" data-field-error="allowed_ticket_type_ids" role="alert"></p>
    </section>

    <section class="section-divider">
        <h2 class="section-title">Limits</h2>
        <p class="section-desc">Optional cap and expiry.</p>

        <div class="form-grid">
            <div>
                <label class="form-label" for="max_uses">Max opens / uses</label>
                <input class="input" data-promo-input id="max_uses" name="max_uses" type="number" min="1"
                    value="{{ old('max_uses', $link->max_uses) }}" placeholder="Unlimited if empty" />
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="max_uses" role="alert"></p>
            </div>
            <div>
                <label class="form-label" for="expires_at">Expires at</label>
                <input class="input" data-promo-input id="expires_at" name="expires_at" type="datetime-local"
                    value="{{ old('expires_at', optional($link->expires_at)->format('Y-m-d\\TH:i')) }}" />
                <p class="help-text help-text-error mt-1.5 hidden" data-field-error="expires_at" role="alert"></p>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ route('organizer.events.registration.discountCodes', ['event' => $event, 'tab' => 'display']) }}"
            class="btn-ghost">Cancel</a>
        <button type="submit" class="btn-solid">{{ $isEdit ? 'Update link' : 'Create link' }}</button>
    </div>
</div>
