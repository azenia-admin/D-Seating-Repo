@php
    $applyUrl = $publicAccessCodeApplyUrl ?? route('public.event.access-code.apply', ['slug' => $event->slug]);
    $clearUrl = $publicAccessCodeClearUrl ?? route('public.event.access-code.clear', ['slug' => $event->slug]);
@endphp
<div class="mb-6 rounded-xl border border-gray-200 bg-white px-4 py-4 shadow-sm sm:px-5">
    <h2 class="text-sm font-semibold text-gray-900">{{ __('Access code') }}</h2>
    <p class="mt-1 text-xs text-gray-600">{{ __('Enter a code to unlock special tickets for this event.') }}</p>

    @if (! empty($buyerAppliedAccessCode))
        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            @php
                $panelUnlockIds = is_array($buyerAppliedAccessCode->unlocks_ticket_type_ids)
                    ? $buyerAppliedAccessCode->unlocks_ticket_type_ids : [];
                $panelUnlockNames = $panelUnlockIds !== []
                    ? \App\Models\TicketType::whereIn('id', $panelUnlockIds)->pluck('name')->all()
                    : [];
            @endphp
            <p class="text-sm text-gray-800" role="status">
                <span class="font-medium">{{ __('Applied:') }}</span>
                {{ $buyerAppliedAccessCode->code }}
                @if (count($panelUnlockNames) > 0)
                    <span class="text-gray-600">— {{ implode(', ', $panelUnlockNames) }}</span>
                @endif
            </p>
            <form method="post" action="{{ $clearUrl }}" class="shrink-0">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-50">
                    {{ __('Remove code') }}
                </button>
            </form>
        </div>
    @else
        <form method="post" action="{{ $applyUrl }}" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end">
            @csrf
            <div class="min-w-0 flex-1">
                <label for="buyer-access-code" class="sr-only">{{ __('Access code') }}</label>
                <input
                    id="buyer-access-code"
                    name="code"
                    type="text"
                    autocomplete="one-time-code"
                    class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                    placeholder="{{ __('Enter code') }}"
                    maxlength="100"
                    required
                />
            </div>
            <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 sm:w-auto">
                {{ __('Apply') }}
            </button>
        </form>
    @endif
</div>
