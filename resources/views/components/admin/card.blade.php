@props([
    'title' => null,
    'description' => null,
])

<div {{ $attributes->class(['overflow-hidden rounded-lg border border-app-border bg-app-surface shadow-sm']) }}>
    @if ($title !== null || $description !== null || isset($header))
        <div class="border-b border-app-border px-6 py-4">
            @isset($header)
                {{ $header }}
            @else
                @if ($title !== null)
                    <h2 class="text-base font-semibold tracking-tight text-app-ink">{{ $title }}</h2>
                @endif
                @if ($description !== null)
                    <p class="mt-1 text-sm leading-relaxed text-app-ink-secondary">{{ $description }}</p>
                @endif
            @endisset
        </div>
    @endif
    <div class="px-6 py-6">
        {{ $slot }}
    </div>
</div>
