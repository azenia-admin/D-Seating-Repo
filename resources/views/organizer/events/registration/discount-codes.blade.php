@extends('layouts.organizer')

@section('title', 'Discount & access')
@section('page_title', 'Discount & access') 

@php
    use App\Enums\OrganizerPermission;
    $tabAccess = $tabAccess ?? ['discount' => true, 'access' => true, 'display' => true];
    $canManageDiscounts = $organizerPerm?->allows(OrganizerPermission::DISCOUNT_CODES_MANAGE) ?? false;
    $canManageAccessCodes = $organizerPerm?->allows(OrganizerPermission::ACCESS_CODES_MANAGE) ?? false;
    $canManageDisplayLinks = $organizerPerm?->allows(OrganizerPermission::DISPLAY_LINKS_MANAGE) ?? false;
    $canCreateCurrentTab = match ($tab) {
        'access' => $canManageAccessCodes,
        'display' => $canManageDisplayLinks,
        default => $canManageDiscounts,
    };
    $hub = fn (string $t) => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => $t]);
    $publicBase = $event->slug ? $event->publicUrl() : null;
    $dcCount = $discountCodes->count();
    $acCount = $accessCodes->count();
    $dlCount = $displayLinks->count();
    $countLabel = match ($tab) {
        'access' => $acCount === 1 ? '1 code' : $acCount . ' codes',
        'display' => $dlCount === 1 ? '1 link' : $dlCount . ' links',
        default => $dcCount === 1 ? '1 code' : $dcCount . ' codes',
    };
    $createHref = match ($tab) {
        'access' => route('organizer.events.access-codes.create', $event),
        'display' => route('organizer.events.display-links.create', $event),
        default => route('organizer.events.discount-codes.create', $event),
    };
    $createLabel = match ($tab) {
        'access' => '+ New access code',
        'display' => '+ New display link',
        default => '+ New discount code',
    };
    $readOnlyPromoHub = ! $canManageDiscounts && ! $canManageAccessCodes && ! $canManageDisplayLinks;
    $visibleTabCount = (int) ($tabAccess['discount'] ?? false) + (int) ($tabAccess['access'] ?? false) + (int) ($tabAccess['display'] ?? false);
@endphp

@section('page_actions_before_back')
    @if ($canCreateCurrentTab)
        <a href="{{ $createHref }}" class="btn-primary">{{ $createLabel }}</a>
    @endif
@endsection

@section('content')
    <div class="reg-page" data-promo-hub>
        <div class="reg-main">
            <div class="reg-card">
                {{-- Tailwind JIT: status column uses reg-statusBadge modifiers (same family as attendee / orders lists). --}}
                <span class="sr-only reg-statusBadge--published reg-statusBadge--draft" aria-hidden="true"></span>
                @if ($readOnlyPromoHub && $visibleTabCount > 0)
                    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
                        {{ __('View-only: you can review the lists below. Creating, editing, or deleting requires the matching management permission.') }}
                    </div>
                @endif
                @if ($visibleTabCount > 1)
                    <div class="reg-tabs">
                        @if ($tabAccess['discount'] ?? false)
                            <a href="{{ $hub('discount') }}"
                                class="reg-tab {{ $tab === 'discount' ? 'reg-tab-active' : '' }}">{{ __('Discount codes') }}</a>
                        @endif
                        @if ($tabAccess['access'] ?? false)
                            <a href="{{ $hub('access') }}"
                                class="reg-tab {{ $tab === 'access' ? 'reg-tab-active' : '' }}">{{ __('Access codes') }}</a>
                        @endif
                        @if ($tabAccess['display'] ?? false)
                            <a href="{{ $hub('display') }}"
                                class="reg-tab {{ $tab === 'display' ? 'reg-tab-active' : '' }}">{{ __('Limited display links') }}</a>
                        @endif
                    </div>
                @endif

                <div class="reg-toolbar">
                    <div class="reg-count">{{ $countLabel }}</div>
                    <div class="reg-search">
                        <span class="reg-searchIcon" aria-hidden="true"></span>
                        <input class="reg-searchInput" type="search" placeholder="Search this list"
                            data-promo-hub-search autocomplete="off" />
                    </div>
                </div>

                {{-- Discount codes --}}
                @if ($tabAccess['discount'] ?? false)
                <div data-promo-hub-panel class="{{ $tab === 'discount' ? '' : 'hidden' }}">
                    @if ($dcCount === 0)
                        <div class="reg-empty">
                            <div class="reg-emptyIcon" aria-hidden="true"></div>
                            <div class="reg-emptyTitle">No discount codes yet</div>
                            <div class="reg-emptySub">Create a code to offer percent or fixed-amount discounts at checkout.</div>
                            <div class="mt-4">
                                @if ($canManageDiscounts)
                                    <a href="{{ route('organizer.events.discount-codes.create', $event) }}"
                                        class="reg-btn reg-btn-primary">Create discount code</a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="reg-tableWrap">
                            <table class="reg-table">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Type</th>
                                        <th>Value</th>
                                        <th>Scope</th>
                                        <th>Uses</th>
                                        <th>Status</th>
                                        <th class="reg-th-actions">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($discountCodes as $dc)
                                        @php
                                            $dv =
                                                $dc->discount_type === 'percent'
                                                    ? rtrim(rtrim(number_format((float) $dc->discount_value, 2, '.', ''), '0'), '.') .
                                                        '%'
                                                    : '$' . number_format((float) $dc->discount_value / 100, 2);
                                            $search = strtolower(
                                                implode(' ', [
                                                    $dc->code,
                                                    $dc->discount_type,
                                                    $dv,
                                                    $dc->scope,
                                                    $dc->is_active ? 'active' : 'inactive',
                                                ]),
                                            );
                                        @endphp
                                        <tr data-search-text="{{ e($search) }}">
                                            <td class="reg-tt-name font-medium">{{ $dc->code }}</td>
                                            <td>{{ $dc->discount_type === 'fixed_cents' ? 'Fixed' : 'Percent' }}</td>
                                            <td>{{ $dv }}</td>
                                            <td>{{ $dc->scope === 'ticket_specific' ? 'Ticket-specific' : 'Order' }}</td>
                                            <td>{{ (int) ($dc->times_used ?? 0) }}
                                                @if ($dc->max_uses)
                                                    / {{ (int) $dc->max_uses }}
                                                @endif
                                            </td>
                                            <td>
                                                <span class="reg-statusBadge {{ $dc->is_active ? 'reg-statusBadge--published' : 'reg-statusBadge--draft' }}">
                                                    {{ $dc->is_active ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                            @include('organizer.events.registration._promo-hub-row-actions', [
                                                'editUrl' => route('organizer.events.discount-codes.edit', [$event, $dc]),
                                                'deleteUrl' => route('organizer.events.discount-codes.destroy', [$event, $dc]),
                                                'deleteTitle' => __('Delete discount code'),
                                                'deleteMessage' => __('Remove code :code? This cannot be undone.', ['code' => $dc->code]),
                                                'deleteConfirmLabel' => __('Delete'),
                                                'openUrl' => null,
                                                'canMutate' => $canManageDiscounts,
                                            ])
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @endif

                {{-- Access codes --}}
                @if ($tabAccess['access'] ?? false)
                <div data-promo-hub-panel class="{{ $tab === 'access' ? '' : 'hidden' }}">
                    @if ($acCount === 0)
                        <div class="reg-empty">
                            <div class="reg-emptyIcon" aria-hidden="true"></div>
                            <div class="reg-emptyTitle">No access codes yet</div>
                            <div class="reg-emptySub">Access codes unlock a hidden ticket type when entered at registration.</div>
                            <div class="mt-4">
                                @if ($canManageAccessCodes)
                                    <a href="{{ route('organizer.events.access-codes.create', $event) }}"
                                        class="reg-btn reg-btn-primary">Create access code</a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="reg-tableWrap">
                            <table class="reg-table">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Unlocks</th>
                                        <th>Uses</th>
                                        <th>Valid</th>
                                        <th>Status</th>
                                        <th class="reg-th-actions">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($accessCodes as $ac)
                                        @php
                                            $acUnlockIds = is_array($ac->unlocks_ticket_type_ids) ? $ac->unlocks_ticket_type_ids : [];
                                            $acUnlockNames = array_values(array_filter(array_map(fn ($id) => $unlockTypeNameMap[$id] ?? null, $acUnlockIds)));
                                            $unlock = $acUnlockNames !== [] ? implode(', ', $acUnlockNames) : '—';
                                            $vf = optional($ac->valid_from)->format('M j, Y g:i A');
                                            $vu = optional($ac->valid_until)->format('M j, Y g:i A');
                                            $validStr = trim(implode(' → ', array_filter([$vf, $vu])));
                                            $search = strtolower(
                                                implode(' ', [
                                                    $ac->code,
                                                    $unlock,
                                                    $validStr,
                                                    $ac->is_active ? 'active' : 'inactive',
                                                ]),
                                            );
                                        @endphp
                                        <tr data-search-text="{{ e($search) }}">
                                            <td class="reg-tt-name font-medium">{{ $ac->code }}</td>
                                            <td>{{ $unlock }}</td>
                                            <td>{{ (int) ($ac->times_used ?? 0) }}
                                                @if ($ac->max_uses)
                                                    / {{ (int) $ac->max_uses }}
                                                @endif
                                            </td>
                                            <td class="text-sm text-slate-600">{{ $validStr !== '' ? $validStr : '—' }}</td>
                                            <td>
                                                <span class="reg-statusBadge {{ $ac->is_active ? 'reg-statusBadge--published' : 'reg-statusBadge--draft' }}">
                                                    {{ $ac->is_active ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                            @include('organizer.events.registration._promo-hub-row-actions', [
                                                'editUrl' => route('organizer.events.access-codes.edit', [$event, $ac]),
                                                'deleteUrl' => route('organizer.events.access-codes.destroy', [$event, $ac]),
                                                'deleteTitle' => __('Delete access code'),
                                                'deleteMessage' => __('Remove access code :code? This cannot be undone.', ['code' => $ac->code]),
                                                'deleteConfirmLabel' => __('Delete'),
                                                'openUrl' => null,
                                                'canMutate' => $canManageAccessCodes,
                                            ])
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @endif

                {{-- Display links --}}
                @if ($tabAccess['display'] ?? false)
                <div data-promo-hub-panel class="{{ $tab === 'display' ? '' : 'hidden' }}">
                    @if ($dlCount === 0)
                        <div class="reg-empty">
                            <div class="reg-emptyIcon" aria-hidden="true"></div>
                            <div class="reg-emptyTitle">No display links yet</div>
                            <div class="reg-emptySub">Share a link that only shows selected ticket types on your public event page.</div>
                            <div class="mt-4">
                                @if ($canManageDisplayLinks)
                                    <a href="{{ route('organizer.events.display-links.create', $event) }}"
                                        class="reg-btn reg-btn-primary">Create display link</a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="reg-tableWrap">
                            <table class="reg-table">
                                <thead>
                                    <tr>
                                        <th>Label</th>
                                        <th>Token</th>
                                        <th>Ticket types</th>
                                        <th>Uses</th>
                                        <th>Expires</th>
                                        <th>Status</th>
                                        <th class="reg-th-actions">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($displayLinks as $link)
                                        @php
                                            $ids = is_array($link->allowed_ticket_type_ids)
                                                ? $link->allowed_ticket_type_ids
                                                : [];
                                            $nTypes = count($ids);
                                            $pub =
                                                $publicBase !== null
                                                    ? $publicBase . '?dl=' . rawurlencode((string) $link->token)
                                                    : '';
                                            $tokenShort = \Illuminate\Support\Str::limit((string) $link->token, 14, '…');
                                            $lbl = $link->label ?: '—';
                                            $search = strtolower(
                                                implode(' ', [
                                                    $lbl,
                                                    (string) $link->token,
                                                    (string) $nTypes,
                                                    optional($link->expires_at)->format('Y-m-d H:i') ?? '',
                                                    $link->is_active ? 'active' : 'inactive',
                                                ]),
                                            );
                                        @endphp
                                        <tr data-search-text="{{ e($search) }}">
                                            <td class="reg-tt-name font-medium">{{ $lbl }}</td>
                                            <td><code class="text-xs">{{ $tokenShort }}</code></td>
                                            <td>{{ $nTypes === 1 ? '1 type' : $nTypes . ' types' }}</td>
                                            <td>{{ (int) ($link->times_used ?? 0) }}
                                                @if ($link->max_uses)
                                                    / {{ (int) $link->max_uses }}
                                                @endif
                                            </td>
                                            <td class="text-sm text-slate-600">
                                                {{ optional($link->expires_at)->format('M j, Y g:i A') ?? '—' }}</td>
                                            <td>
                                                <span class="reg-statusBadge {{ $link->is_active ? 'reg-statusBadge--published' : 'reg-statusBadge--draft' }}">
                                                    {{ $link->is_active ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                            @include('organizer.events.registration._promo-hub-row-actions', [
                                                'editUrl' => route('organizer.events.display-links.edit', [$event, $link]),
                                                'deleteUrl' => route('organizer.events.display-links.destroy', [$event, $link]),
                                                'deleteTitle' => __('Delete display link'),
                                                'deleteMessage' => __('Remove this limited display link? Shared URLs will stop working.'),
                                                'deleteConfirmLabel' => __('Delete'),
                                                'openUrl' => $pub !== '' ? $pub : null,
                                                'openLabel' => __('Open'),
                                                'copyUrl' => $pub !== '' ? $pub : null,
                                                'emailSendUrl' => $pub !== '' ? route('organizer.events.display-links.email', [$event, $link]) : null,
                                                'linkLabel' => $lbl !== '—' ? $lbl : '',
                                                'canMutate' => $canManageDisplayLinks,
                                            ])
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>

    @include('organizer.events.registration._display-link-email-modal')
@endsection
