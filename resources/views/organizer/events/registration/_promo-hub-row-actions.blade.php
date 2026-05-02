@php
    /** @var string $editUrl */
    /** @var string $deleteUrl */
    /** @var string $deleteTitle */
    /** @var string $deleteMessage */
    /** @var string $deleteConfirmLabel */
    /** @var string|null $openUrl */
    /** @var string|null $openLabel */
    /** @var string|null $copyUrl */
    /** @var string|null $emailSendUrl */
    /** @var string|null $linkLabel */
    $openUrl = $openUrl ?? null;
    $openLabel = $openLabel ?? __('Open public link');
    $copyUrl = $copyUrl ?? null;
    $emailSendUrl = $emailSendUrl ?? null;
    $linkLabel = $linkLabel ?? '';
    $canMutate = ($canMutate ?? true) === true;
    $promoHubHasOpen = is_string($openUrl) && $openUrl !== '';
    $promoHubHasCopy = is_string($copyUrl) && $copyUrl !== '';
    $promoHubHasEmail = $canMutate && is_string($emailSendUrl) && $emailSendUrl !== '';
    $promoHubHasRowMenu = $promoHubHasOpen || $promoHubHasCopy || $promoHubHasEmail || $canMutate;
@endphp
<td class="reg-td-actions">
    @unless ($promoHubHasRowMenu)
        <span class="text-xs text-slate-400">—</span>
    @else
    <div class="reg-actionsMenu js-actions-menu">
        <button
            type="button"
            class="reg-actionsMenu-trigger js-actions-menu-trigger"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-label="{{ __('Row actions') }}"
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 2.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 6.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" />
            </svg>
        </button>
        <div class="reg-actionsMenu-panel js-actions-menu-panel" role="menu">
            @if (is_string($openUrl) && $openUrl !== '')
                <a
                    role="menuitem"
                    class="reg-actionsMenu-item"
                    href="{{ $openUrl }}"
                    target="_blank"
                    rel="noopener"
                >{{ $openLabel }}</a>
            @endif
            @if (is_string($copyUrl) && $copyUrl !== '')
                <button type="button" role="menuitem" class="reg-actionsMenu-item text-left" data-promo-copy-url="{{ e($copyUrl) }}">
                    {{ __('Copy link') }}
                </button>
            @endif
            @if ($canMutate && is_string($emailSendUrl) && $emailSendUrl !== '')
                <button
                    type="button"
                    role="menuitem"
                    class="reg-actionsMenu-item text-left"
                    data-display-link-email-open
                    data-email-send-url="{{ e($emailSendUrl) }}"
                    data-link-url="{{ e($copyUrl) }}"
                    data-link-label="{{ e($linkLabel) }}"
                >{{ __('Send by email') }}</button>
            @endif
            @if ($canMutate)
                <a role="menuitem" class="reg-actionsMenu-item" href="{{ $editUrl }}">{{ __('Edit') }}</a>
                <button
                    type="button"
                    role="menuitem"
                    class="reg-actionsMenu-item reg-actionsMenu-item--danger"
                    data-organizer-delete
                    data-delete-url="{{ $deleteUrl }}"
                    data-delete-title="{{ e($deleteTitle) }}"
                    data-delete-message="{{ e($deleteMessage) }}"
                    data-delete-confirm-label="{{ e($deleteConfirmLabel) }}"
                >{{ $deleteConfirmLabel }}</button>
            @endif
        </div>
    </div>
    @endunless
</td>
