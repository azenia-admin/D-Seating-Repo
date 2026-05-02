@extends('layouts.admin')

@section('title', __('Edit Ticket Type'))
@section('page_title', __('Edit Ticket Type'))
@section('page_subtitle', $ticketType->name)

@section('content')
    <div class="mx-auto max-w-5xl space-y-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 space-y-1">
                <p class="text-sm leading-relaxed text-slate-600">{{ __('Changes are saved when you click update.') }}</p>
            </div>
            <form
                method="POST"
                action="{{ route('admin.ticket-types.destroy', $ticketType) }}"
                class="shrink-0"
                onsubmit="return confirm('{{ __('Delete this ticket type? This action cannot be undone.') }}')"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="inline-flex h-10 items-center justify-center rounded-md border border-red-200 bg-white px-4 text-sm font-medium text-red-700 transition-colors hover:bg-red-50"
                >
                    {{ __('Delete') }}
                </button>
            </form>
        </div>

        <x-admin.card>
            <form method="POST" action="{{ route('admin.ticket-types.update', $ticketType) }}" class="space-y-8">
                @csrf
                @method('PUT')
                @include('admin.ticket-types._form', ['ticketType' => $ticketType, 'events' => $events])
            </form>
        </x-admin.card>
    </div>
@endsection

@push('scripts')
    @include('partials.ckeditor-4-standard')
@endpush
