@props([
    'event',
    'title' => 'Registration',
    'active' => 'tickets',
])

@php
    $tabs = [
        'tickets' => ['label' => 'Set Up Tickets', 'route' => 'organizer.events.registration.tickets'],
        'discount-codes' => ['label' => 'Discount & Access Codes', 'route' => 'organizer.events.registration.discountCodes'],
        'confirmation' => ['label' => 'Confirmation & Reminders', 'route' => 'organizer.events.registration.confirmation'],
    ];
@endphp

<div class="reg-page">
    <div class="reg-top">
        <div class="reg-top-left">
            <div class="reg-icon" aria-hidden="true"></div>
            <div class="reg-title">{{ $title }}</div>
        </div>
        <div class="reg-top-right">
            {{ $actions ?? '' }}
        </div>
    </div>

    <div class="reg-body">
        <aside class="reg-side" aria-label="Registration navigation">
            @foreach ($tabs as $key => $tab)
                @php $isActive = $active === $key; @endphp
                <a
                    href="{{ route($tab['route'], ['event' => $event]) }}"
                    class="reg-side-item {{ $isActive ? 'reg-side-item-active' : '' }}"
                >
                    <span class="reg-dot" aria-hidden="true"></span>
                    <span class="reg-side-text">{{ $tab['label'] }}</span>
                </a>
            @endforeach

            <div class="reg-side-sep"></div>

            <div class="reg-side-item reg-side-item-locked" aria-disabled="true">
                <span class="reg-dot" aria-hidden="true"></span>
                <span class="reg-side-text">Approvals</span>
                <span class="reg-lock" aria-hidden="true"></span>
            </div>
            <div class="reg-side-item reg-side-item-locked" aria-disabled="true">
                <span class="reg-dot" aria-hidden="true"></span>
                <span class="reg-side-text">Badges</span>
                <span class="reg-lock" aria-hidden="true"></span>
            </div>
        </aside>

        <div class="reg-main">
            {{ $slot }}
        </div>
    </div>
</div>

