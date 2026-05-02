{{-- Universal organizer delete confirmation: opened programmatically via #organizer-delete-modal-open-signal --}}
<div
    id="organizer-delete-modal"
    class="org-del-modal"
    hidden
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="organizer-delete-modal-title"
>
    <div class="org-del-modal__backdrop" data-org-del-backdrop tabindex="-1"></div>
    <div class="org-del-modal__panel">
        <div class="org-del-modal__icon" aria-hidden="true">
            <svg class="org-del-modal__iconSvg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h2 id="organizer-delete-modal-title" class="org-del-modal__title">Confirm deletion</h2>
        <p id="organizer-delete-modal-message" class="org-del-modal__message"></p>
        <div class="org-del-modal__actions">
            <button type="button" class="org-del-modal__btn org-del-modal__btn-cancel" id="organizer-delete-modal-cancel">
                Cancel
            </button>
            <button type="button" class="org-del-modal__btn org-del-modal__btn-confirm" id="organizer-delete-modal-confirm">
                Delete
            </button>
        </div>
    </div>
</div>

<button
    type="button"
    id="organizer-delete-modal-open-signal"
    class="sr-only"
    tabindex="-1"
    aria-hidden="true"
></button>
