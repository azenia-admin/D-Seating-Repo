@extends('layouts.organizer')

@section('title', $event->name.' • Design')
@section('page_title', 'Event Design')
@section('page_subtitle', 'Landing page content and visible tabs (basic structure).')

@section('page_actions')
@endsection

@section('content')
    <form method="POST" action="{{ route('events.design.update', $event) }}" class="form-wrap">
        @csrf

        <div class="form-card">
            <section>
                <div class="section-head">
                    <h2 class="section-title">About content</h2>
                    <p class="section-desc">Shown on the public event page “About” section.</p>
                </div>
                <div class="section-divider">
                    <textarea
                        id="about_content"
                        name="about_content"
                        class="textarea richtext-editor"
                    >{{ old('about_content', $website?->about_content) }}</textarea>
                </div>
            </section>

            <section>
                <div class="section-head">
                    <h2 class="section-title">Hero image (path)</h2>
                    <p class="section-desc">Basic placeholder. Later you can replace with file uploads.</p>
                </div>
                <div class="section-divider">
                    <input
                        name="hero_image_path"
                        value="{{ old('hero_image_path', $website?->hero_image_path) }}"
                        class="input"
                        placeholder="storage/events/hero.jpg"
                    />
                </div>
            </section>

            <section>
                <div class="section-head">
                    <h2 class="section-title">Visible tabs</h2>
                    <p class="section-desc">Comma-separated list (example: About, Agenda, Sponsors).</p>
                </div>
                <div class="section-divider">
                    @php
                        $tabs = old('visible_tabs', $website?->visible_tabs ?? []);
                        $tabsStr = is_array($tabs) ? implode(', ', $tabs) : (string) $tabs;
                    @endphp
                    <input
                        name="visible_tabs_string"
                        value="{{ $tabsStr }}"
                        class="input"
                        placeholder="About, Agenda, Sponsors, Speakers"
                    />
                    <p class="help-text">Saved as JSON array on submit.</p>
                </div>
            </section>

            <div class="form-actions">
                <a href="{{ route('events.dashboard', $event) }}" class="btn-ghost">Cancel</a>
                <button type="submit" class="btn-solid">Save design</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    @include('partials.ckeditor-4-standard')
@endpush

