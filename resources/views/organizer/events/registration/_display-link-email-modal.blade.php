<div
    id="display-link-email-modal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-6"
    style="display: none;"
    role="dialog"
    aria-modal="true"
    aria-labelledby="display-link-email-modal-title"
    aria-hidden="true"
    data-display-link-email-modal
>
    <div class="relative w-full max-w-lg rounded-2xl border border-app-border bg-app-surface p-5 shadow-xl sm:p-6">
        <button
            type="button"
            class="absolute right-3 top-3 rounded-lg p-2 text-app-muted hover:bg-app-surface-muted/60 hover:text-app-ink"
            data-display-link-email-close
            aria-label="{{ __('Close') }}"
        >
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
            </svg>
        </button>
        <h2 id="display-link-email-modal-title" class="pr-10 text-base font-semibold text-app-ink">
            {{ __('Send limited display link') }}
        </h2>
        <p class="mt-1 text-sm text-app-muted" data-display-link-email-label></p>
        <div class="mt-4 rounded-lg border border-app-border bg-app-surface-muted/40 px-3 py-2.5 sm:px-4 sm:py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-app-muted">{{ __('Link') }}</p>
            <p class="mt-1 break-all font-mono text-xs text-app-ink" data-display-link-email-url></p>
        </div>
        <form class="mt-5 space-y-3" data-display-link-email-form novalidate>
            <div>
                <label class="mb-1 block text-sm font-medium text-app-ink" for="display-link-email-input">{{ __('Recipient email') }}</label>
                <input
                    id="display-link-email-input"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                    class="oam-field-input w-full"
                    placeholder="name@example.com"
                />
                <p class="oam-field-msg oam-field-msg--hidden mt-1" data-display-link-email-error role="alert"></p>
            </div>
            <div class="oam-field-actions flex flex-wrap justify-end gap-2" style="justify-content: flex-end;">
                <button type="button" class="reg-btn reg-btn-ghost" data-display-link-email-close>{{ __('Cancel') }}</button>
                <button
                    type="submit"
                    class="reg-btn reg-btn-primary"
                    data-display-link-email-submit
                    data-email-submit-default="{{ __('Send email') }}"
                    data-email-submit-busy="{{ __('Sending…') }}"
                >{{ __('Send email') }}</button>
            </div>
        </form>
    </div>
</div>
