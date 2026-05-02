@extends('layouts.admin')

@section('title', __('Footer Settings'))
@section('page_title', __('Footer Settings'))
@section('page_subtitle', __('Configure social media links shown in public footer'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form action="{{ route('admin.settings.footer.update') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="social_twitter_url" class="mb-1 block text-sm font-semibold text-slate-700">Twitter / X URL</label>
                    <input
                        id="social_twitter_url"
                        name="social_twitter_url"
                        type="url"
                        value="{{ old('social_twitter_url', $twitter ?? '') }}"
                        placeholder="https://x.com/your-account"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                    >
                    @error('social_twitter_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="social_linkedin_url" class="mb-1 block text-sm font-semibold text-slate-700">LinkedIn URL</label>
                    <input
                        id="social_linkedin_url"
                        name="social_linkedin_url"
                        type="url"
                        value="{{ old('social_linkedin_url', $linkedin ?? '') }}"
                        placeholder="https://www.linkedin.com/company/your-company"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                    >
                    @error('social_linkedin_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="social_facebook_url" class="mb-1 block text-sm font-semibold text-slate-700">Facebook URL</label>
                    <input
                        id="social_facebook_url"
                        name="social_facebook_url"
                        type="url"
                        value="{{ old('social_facebook_url', $facebook ?? '') }}"
                        placeholder="https://www.facebook.com/your-page"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                    >
                    @error('social_facebook_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                        Save Footer Links
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
