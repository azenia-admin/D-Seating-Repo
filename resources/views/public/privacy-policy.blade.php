@extends('layouts.public')

@section('title', 'Privacy Policy')
@section('meta_description', 'Read the privacy policy for Event Planner.')

@section('content')
<section class="bg-white">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Privacy Policy</h1>
        <p class="mt-4 text-sm text-gray-500">Last updated: {{ now()->format('F j, Y') }}</p>

        <div class="mt-8 space-y-6 text-gray-700 leading-relaxed">
            <p>
                We respect your privacy. This page explains what information we collect, how we use it,
                and the choices you have regarding your data.
            </p>
            <h2 class="text-xl font-semibold text-gray-900">Information We Collect</h2>
            <p>
                We may collect account details, event-related data, and technical usage information required
                to operate and improve the platform.
            </p>
            <h2 class="text-xl font-semibold text-gray-900">How We Use Information</h2>
            <p>
                We use data to provide platform features, process transactions, deliver support,
                and maintain security and reliability.
            </p>
            <h2 class="text-xl font-semibold text-gray-900">Contact</h2>
            <p>
                For privacy questions, contact us at
                <a class="text-teal-700 hover:underline" href="mailto:privacy@{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'example.com' }}">privacy@{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'example.com' }}</a>.
            </p>
        </div>
    </div>
</section>
@endsection
