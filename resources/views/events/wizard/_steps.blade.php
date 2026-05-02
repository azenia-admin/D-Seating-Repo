@php
    $totalSteps = (int) ($totalSteps ?? 3);
    $totalSteps = $totalSteps === 2 ? 2 : 3;
    $displayStep = (int) ($displayStep ?? 1);
    $displayStep = max(1, min($displayStep, $totalSteps));

    $items = $totalSteps === 2
        ? [1 => 'Modules', 2 => 'Details']
        : [1 => 'Modules', 2 => 'Fundraising', 3 => 'Details'];
@endphp

<div class="wizard-steps">
    <div class="wizard-steps-inner">
        <div>
            <p class="wizard-kicker">Create Event</p>
            <p class="wizard-step-meta">Step {{ $displayStep }} of {{ $totalSteps }}</p>
        </div>
        <div class="wizard-rail">
            @foreach ($items as $i => $label)
                @php
                    $active = $i === $displayStep;
                    $done = $i < $displayStep;
                @endphp
                <div class="wizard-step">
                    <div class="wizard-dot {{ $active ? 'wizard-dot-active' : ($done ? 'wizard-dot-done' : 'wizard-dot-pending') }}">
                        {{ $i }}
                    </div>
                    <div class="wizard-label {{ $active ? 'wizard-label-active' : 'wizard-label-idle' }}">
                        {{ $label }}
                    </div>
                    @if (! $loop->last)
                        <div class="wizard-sep"></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
