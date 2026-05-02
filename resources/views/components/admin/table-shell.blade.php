@props([
    'title' => null,
    'description' => null,
])

<div {{ $attributes->class(['overflow-hidden rounded-lg border border-app-border bg-app-surface shadow-sm']) }}>
    @if ($title !== null || $description !== null)
        <div class="border-b border-app-border px-6 py-4">
            @if ($title !== null)
                <h2 class="text-base font-semibold tracking-tight text-app-ink">{{ $title }}</h2>
            @endif
            @if ($description !== null)
                <p class="mt-1 text-sm leading-relaxed text-app-ink-secondary">{{ $description }}</p>
            @endif
        </div>
    @endif
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-app-border text-left text-sm text-app-ink-secondary">
            {{ $slot }}
        </table>
    </div>
    @isset($footer)
        <div class="border-t border-app-border bg-slate-50/80 px-6 py-4">
            {{ $footer }}
        </div>
    @endisset
</div>
