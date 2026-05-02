@extends('layouts.public')

@section('title', 'Terms of Service')
@section('meta_description', 'Read the terms of service for Event Planner.')

@section('content')
<section class="bg-white">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Terms of Service</h1>
        <p class="mt-4 text-sm text-gray-500">Last updated: {{ now()->format('F j, Y') }}</p>

        <div class="mt-8 space-y-6 text-gray-700 leading-relaxed">
            <p>
                These terms govern your use of Event Planner. By using the service, you agree to comply with
                these terms and applicable laws.
            </p>
            <h2 class="text-xl font-semibold text-gray-900">Use of Service</h2>
            <p>
                You are responsible for your account activity and for maintaining the security of your credentials.
            </p>
            <h2 class="text-xl font-semibold text-gray-900">Payments and Billing</h2>
            <p>
                Payment processing may be provided by third-party providers. Their terms and policies also apply.
            </p>
            <h2 class="text-xl font-semibold text-gray-900">Changes</h2>
            <p>
                We may update these terms from time to time. Continued use of the platform after updates constitutes
                acceptance of the revised terms.
            </p>
        </div>
    </div>
</section>
@endsection
