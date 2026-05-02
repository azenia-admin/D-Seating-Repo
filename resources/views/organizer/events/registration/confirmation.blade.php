@extends('layouts.organizer')

@php
    use App\Enums\OrganizerPermission;
    use App\Models\EmailTemplate;

    $templateLabels = [
        EmailTemplate::TYPE_ORDER_CONFIRMATION => 'Buyer order confirmation',
        EmailTemplate::TYPE_ATTENDEE_TICKET => 'Attendee ticket email',
        EmailTemplate::TYPE_PAYMENT_REMINDER => 'Payment reminder (pending orders)',
    ];

    $canManageEmailTemplates = $organizerPerm?->allows(OrganizerPermission::EMAIL_TEMPLATES_MANAGE) ?? false;
@endphp

@section('title', 'Confirmation & Reminders')
@section('page_title', 'Confirmation & Reminders')
@section('page_subtitle', 'Edit subjects and HTML bodies with the rich editor. When a template is enabled and saved, checkout and reminder sends use it automatically.')

@section('content')
    @if (! $canManageEmailTemplates)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950 shadow-sm" role="status">
            {{ __('View-only: you can read these templates. Saving or sending tests requires email template management permission.') }}
        </div>
    @endif
    <style>
        .et-toggle { display: inline-flex; align-items: center; gap: 0.75rem; cursor: pointer; user-select: none; }
        .et-toggle__switch { position: relative; width: 3.25rem; height: 1.75rem; flex-shrink: 0; }
        .et-toggle__input {
            position: absolute;
            inset: 0;
            z-index: 2;
            margin: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .et-toggle__track {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background: #e2e8f0;
            transition: background-color 0.2s ease;
        }
        .et-toggle__input:checked ~ .et-toggle__track { background: var(--color-primary, #0d9488); }
        .et-toggle__thumb {
            position: absolute;
            left: 2px;
            top: 2px;
            z-index: 1;
            width: 1.375rem;
            height: 1.375rem;
            border-radius: 9999px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.12);
            transition: transform 0.2s ease;
            pointer-events: none;
        }
        .et-toggle__input:checked ~ .et-toggle__thumb { transform: translateX(1.25rem); }
        .et-toggle__input:focus-visible ~ .et-toggle__track {
            outline: 2px solid var(--color-focus-ring, #0d9488);
            outline-offset: 2px;
        }
        .et-ck-wrap { border: 1px solid #e2e8f0; border-radius: 0.75rem; overflow: hidden; background: #fff; }
        .et-ck-wrap .ck-editor__editable_inline { min-height: 260px; }
    </style>
    <div class="reg-page">
        <div class="reg-main space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
                <p class="font-semibold text-slate-900">How it works</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>Turn <strong>Use custom template</strong> on and click <strong>Save</strong> — from then on, real emails for that flow use your subject and HTML body (buyer confirmation after checkout, attendee ticket mail, or payment reminders).</li>
                    <li>Turn it <strong>off</strong> and save to fall back to the built-in layouts.</li>
                    <li><strong>Send test to my email</strong> uses your <em>last saved</em> template and a recent order on this event to fill placeholders (subject line is marked <code class="rounded bg-slate-100 px-1 text-xs">[TEST]</code>).</li>
                </ul>
                <p class="mt-3 font-semibold text-slate-900">Subject line</p>
                <p class="mt-1">
                    You may use the same tokens as in the body (plain text, no HTML). Example:
                    <code class="rounded bg-slate-100 px-1 text-xs text-slate-800">@{{event_name}}</code>
                    — merge runs on the subject before the message is sent.
                </p>
                <p class="mt-3 font-semibold text-slate-900">Message body — placeholders</p>
                <p class="mt-1">Insert these exactly (double curly braces) in the editor:</p>
                <p class="mt-2 flex flex-wrap gap-x-1 gap-y-1">
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{event_name}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{order_number}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{buyer_first_name}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{buyer_email}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{confirmation_url}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{order_status_label}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{balance_due}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{order_total}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{order_virtual_join_links}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{order_virtual_join_links_html}}</code>
                    <span class="w-full text-xs text-slate-500">For attendee ticket template also:</span>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{attendee_first_name}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{attendee_last_name}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{ticket_type_name}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{virtual_join_link}}</code>
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">@{{attendee_virtual_link_html}}</code>
                </p>
                <p class="mt-3 text-xs text-slate-500">
                    Payment reminders: daily job at 10:00 (app timezone), at most every 72 hours per order, max 5 sends; only <strong>pending payment</strong> orders with a balance and an <strong>active</strong> reminder template.
                </p>
            </div>

            @foreach (EmailTemplate::TYPES as $typeKey)
                @php
                    $tpl = $templates[$typeKey] ?? null;
                @endphp
                @if (! $tpl)
                    @continue
                @endif

                <div class="reg-card">
                    <div class="mb-4 border-b border-slate-200 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">{{ $templateLabels[$typeKey] ?? $typeKey }}</h2>
                        <p class="mt-1 text-xs text-slate-500">Storage type: <span class="font-mono">{{ $typeKey }}</span></p>
                    </div>

                    <form
                        method="post"
                        action="{{ route('organizer.events.registration.email-templates.update', ['event' => $event, 'type' => $typeKey]) }}"
                        class="space-y-5"
                        data-email-template-form="{{ $typeKey }}"
                    >
                        @csrf
                        @method('PATCH')

                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                            <label class="et-toggle {{ $canManageEmailTemplates ? '' : 'pointer-events-none opacity-60' }}">
                                <span class="et-toggle__switch" aria-hidden="true">
                                    <input
                                        type="checkbox"
                                        id="et-switch-{{ $typeKey }}"
                                        class="et-toggle__input"
                                        name="is_active_{{ $typeKey }}"
                                        value="1"
                                        @checked(old('is_active_'.$typeKey, $tpl->is_active))
                                        @disabled(! $canManageEmailTemplates)
                                    >
                                    <span class="et-toggle__track"></span>
                                    <span class="et-toggle__thumb"></span>
                                </span>
                                <span class="text-sm font-semibold text-slate-900">Use custom template for live sends</span>
                            </label>
                            @error('is_active_'.$typeKey)
                                <p class="w-full text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700" for="subject-{{ $typeKey }}">Subject</label>
                            <input
                                class="input w-full"
                                id="subject-{{ $typeKey }}"
                                name="subject_{{ $typeKey }}"
                                type="text"
                                value="{{ old('subject_'.$typeKey, $tpl->subject) }}"
                                @if ($canManageEmailTemplates) required @endif
                                @readonly(! $canManageEmailTemplates)
                            />
                            @error('subject_'.$typeKey)
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700" for="body-{{ $typeKey }}">Message body</label>
                            <div class="{{ $canManageEmailTemplates ? 'et-ck-wrap' : 'rounded-lg border border-slate-200 bg-slate-50 p-3' }}">
                                <textarea
                                    class="{{ $canManageEmailTemplates ? 'sr-only' : 'textarea min-h-[260px] w-full resize-y font-mono text-sm' }}"
                                    id="body-{{ $typeKey }}"
                                    name="body_html_{{ $typeKey }}"
                                    data-email-template-editor="{{ $typeKey }}"
                                    @if ($canManageEmailTemplates) required @endif
                                    @readonly(! $canManageEmailTemplates)
                                >{{ old('body_html_'.$typeKey, $tpl->body_html) }}</textarea>
                            </div>
                            @error('body_html_'.$typeKey)
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                            @if ($canManageEmailTemplates)
                                <button type="submit" class="btn-solid">Save</button>
                            @endif
                        </div>
                    </form>

                    <form
                        method="post"
                        action="{{ route('organizer.events.registration.email-templates.test-send', ['event' => $event, 'type' => $typeKey]) }}"
                        class="mt-4 flex justify-end border-t border-slate-100 pt-4"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="btn-secondary"
                            @disabled(! $canManageEmailTemplates || ! $tpl->isUsable())
                            title="{{ ! $canManageEmailTemplates ? __('Requires email template management permission.') : ($tpl->isUsable() ? '' : 'Save an active template with content first.') }}"
                        >
                            Send test to my email
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/@ckeditor/ckeditor5-build-classic@41.4.2/build/ckeditor.js"></script>
    <script>
        (function () {
            const types = @json(\App\Models\EmailTemplate::TYPES);
            const canManageEmailTemplates = @json($canManageEmailTemplates);

            function initEditors() {
                if (! canManageEmailTemplates || typeof ClassicEditor === 'undefined') {
                    return;
                }
                window.__emailTemplateEditors = window.__emailTemplateEditors || {};

                types.forEach(function (typeKey) {
                    const ta = document.querySelector('textarea[data-email-template-editor="' + typeKey + '"]');
                    if (!ta || window.__emailTemplateEditors[typeKey]) {
                        return;
                    }
                    ClassicEditor.create(ta, {
                        toolbar: [
                            'heading', '|', 'bold', 'italic', 'link',
                            'bulletedList', 'numberedList', '|',
                            'blockQuote', '|',
                            'undo', 'redo',
                        ],
                    })
                        .then(function (editor) {
                            editor.ui.view.editable.element.style.minHeight = '260px';
                            window.__emailTemplateEditors[typeKey] = editor;
                        })
                        .catch(function (err) {
                            console.error('CKEditor init failed for ' + typeKey, err);
                            ta.classList.remove('sr-only');
                            ta.classList.add('textarea', 'min-h-[260px]', 'w-full', 'font-mono', 'text-sm');
                        });
                });
            }

            document.querySelectorAll('form[data-email-template-form]').forEach(function (form) {
                form.addEventListener('submit', function () {
                    const typeKey = form.getAttribute('data-email-template-form');
                    const ed = window.__emailTemplateEditors && window.__emailTemplateEditors[typeKey];
                    const ta = form.querySelector('textarea[name="body_html_' + typeKey + '"]');
                    if (ed && ta) {
                        ta.value = ed.getData();
                    }
                });
            });

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initEditors);
            } else {
                initEditors();
            }
        })();
    </script>
@endpush
