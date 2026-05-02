<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'SeatSync — the all-in-one event seat management platform for professionals who demand precision.')">

    <title>@yield('title', 'SeatSync') — {{ config('app.name', 'SeatSync') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])

    <style>
        /* Public layout overrides */
        :root {
            --pub-nav-h: 68px;
        }
        html { scroll-behavior: smooth; }

        .pub-nav {
            height: var(--pub-nav-h);
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--color-border);
            transition: box-shadow 0.2s;
        }
        .pub-nav.scrolled {
            box-shadow: 0 2px 16px 0 rgba(13,148,136,0.07), 0 1px 3px rgba(0,0,0,0.06);
        }
        .pub-logo-mark {
            width: 32px; height: 32px;
            background: var(--color-primary);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
        }
        .pub-cta-primary {
            background: var(--color-primary);
            color: #fff;
            padding: 0.55rem 1.25rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: background 0.18s, box-shadow 0.18s;
            white-space: nowrap;
        }
        .pub-cta-primary:hover {
            background: var(--color-primary-hover);
            box-shadow: 0 4px 14px rgba(13,148,136,0.35);
        }
        .pub-cta-outline {
            border: 1.5px solid var(--color-border);
            color: var(--color-text);
            padding: 0.5rem 1.2rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            transition: border-color 0.18s, background 0.18s;
            white-space: nowrap;
        }
        .pub-cta-outline:hover {
            border-color: var(--color-primary);
            background: var(--color-accent-soft);
            color: var(--color-primary);
        }
        .pub-nav-link {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--color-muted);
            transition: color 0.15s;
            white-space: nowrap;
        }
        .pub-nav-link:hover { color: var(--color-text); }

        /* Mobile menu */
        .pub-mobile-menu {
            display: none;
            position: absolute;
            top: var(--pub-nav-h);
            left: 0; right: 0;
            background: #fff;
            border-bottom: 1px solid var(--color-border);
            padding: 1rem 1.5rem 1.5rem;
            flex-direction: column;
            gap: 0.75rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }
        .pub-mobile-menu.open { display: flex; }

        footer a { transition: color 0.15s; }
        footer a:hover { color: var(--color-primary); }
    </style>
    @php
        $toastSuccess = session('toast_success') ?? session('success');
        $toastError = session('toast_error');
        $toastWarning = session('toast_warning');
    @endphp
</head>
<body
    class="font-sans antialiased bg-white text-app-ink"
    {!! $toastSuccess ? 'data-admin-toast-success="'.e($toastSuccess).'"' : '' !!}
    {!! $toastError ? 'data-admin-toast-error="'.e($toastError).'"' : '' !!}
    {!! $toastWarning ? 'data-admin-toast-warning="'.e($toastWarning).'"' : '' !!}
>

    @php
        $isEventDetailsPage = request()->routeIs(
            'public.event.show',
            'public.event.show.v2',
            'public.event.preview',
            'public.event.preview.v2',
            'public.event.show.subdomain',
            'public.event.preview.subdomain',
        ) && isset($event) && $event instanceof \App\Models\Event;
        $eventThumbUrl = null;
        if ($isEventDetailsPage && is_string($event->thumbnail_image) && trim($event->thumbnail_image) !== '') {
            $thumb = trim($event->thumbnail_image);
            if (str_starts_with($thumb, 'http')) {
                $eventThumbUrl = $thumb;
            } else {
                $thumb = ltrim($thumb, '/');
                if (str_starts_with($thumb, 'storage/')) {
                    $thumb = substr($thumb, strlen('storage/'));
                }
                $eventThumbUrl = asset('storage/' . $thumb);
            }
        }

        $twitterUrl = \App\Models\SiteSetting::value('social_twitter_url', '#');
        $linkedinUrl = \App\Models\SiteSetting::value('social_linkedin_url', '#');
        $facebookUrl = \App\Models\SiteSetting::value('social_facebook_url', '#');
    @endphp

    {{-- Navigation --}}
    <nav class="pub-nav" id="pub-nav">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-full flex items-center justify-between gap-6">

            @if ($isEventDetailsPage)
                <a href="{{ $event->publicUrl() }}" class="flex min-w-0 items-center gap-2.5 leading-tight shrink-0">
                    @if ($eventThumbUrl)
                        <img
                            src="{{ $eventThumbUrl }}"
                            alt="{{ $event->name }}"
                            class="h-8 w-8 rounded-md object-cover border border-slate-200 bg-slate-100"
                            loading="lazy"
                        >
                    @endif
                    <span class="max-w-[18rem] truncate font-bold text-[1.1rem] tracking-tight text-app-ink">
                        {{ $event->name }}
                    </span>
                </a>
            @else
                {{-- Logo --}}
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
                    <div class="pub-logo-mark">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="2" y="7" width="4" height="4" rx="1" fill="white"/>
                            <rect x="2" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                            <rect x="8" y="7" width="4" height="4" rx="1" fill="white"/>
                            <rect x="8" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                            <rect x="14" y="7" width="4" height="4" rx="1" fill="white"/>
                            <rect x="14" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                            <rect x="20" y="7" width="2" height="4" rx="1" fill="white" opacity="0.4"/>
                        </svg>
                    </div>
                    <span class="font-bold text-[1.1rem] tracking-tight text-app-ink">
                        {{ config('app.name', 'SeatSync') }}
                    </span>
                </a>
            @endif

            {{-- Desktop nav links --}}
            <div class="hidden md:flex items-center gap-6 lg:gap-8">
                <a href="{{ route('public.events.index') }}" class="pub-nav-link">Events</a>
                <a href="{{ route('home') }}#features" class="pub-nav-link">Features</a>
                <a href="{{ route('home') }}#solutions" class="pub-nav-link">Solutions</a>
                <a href="{{ route('home') }}#how-it-works" class="pub-nav-link">How It Works</a>
                <a href="{{ route('home') }}#testimonials" class="pub-nav-link">Reviews</a>
            </div> 

            {{-- Desktop CTA --}}
            <div class="hidden md:flex items-center gap-2.5">
                @auth
                    <a href="{{ route('organizer.dashboard') }}" class="pub-nav-link">Organizer Dashboard</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="pub-nav-link">Sign In</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="pub-cta-primary">Get Started Free</a>
                    @endif
                @endauth
            </div>

            {{-- Mobile hamburger --}}
            <button class="md:hidden flex flex-col gap-1.5 p-1.5" id="pub-menu-toggle" aria-label="Toggle menu">
                <span class="block w-5 h-0.5 bg-gray-600 transition-all" id="ham-1"></span>
                <span class="block w-5 h-0.5 bg-gray-600 transition-all" id="ham-2"></span>
                <span class="block w-5 h-0.5 bg-gray-600 transition-all" id="ham-3"></span>
            </button>
        </div>

        {{-- Mobile menu --}}
        <div class="pub-mobile-menu md:hidden" id="pub-mobile-menu">
            <a href="{{ route('public.events.index') }}" class="pub-nav-link text-base py-1">Events</a>
            <a href="{{ route('home') }}#features" class="pub-nav-link text-base py-1">Features</a>
            <a href="{{ route('home') }}#solutions" class="pub-nav-link text-base py-1">Solutions</a>
            <a href="{{ route('home') }}#how-it-works" class="pub-nav-link text-base py-1">How It Works</a>
            <a href="{{ route('home') }}#testimonials" class="pub-nav-link text-base py-1">Reviews</a>
            <div class="pt-2 flex flex-col gap-2 border-t border-gray-100 mt-1">
                @auth
                    <a href="{{ route('organizer.dashboard') }}" class="pub-cta-primary text-center">Organizer Dashboard</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="pub-cta-outline text-center">Sign In</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="pub-cta-primary text-center">Get Started Free</a>
                    @endif
                @endauth
            </div>
        </div>
    </nav>

    {{-- Page Content --}}
    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-gray-900 text-gray-300">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-10 lg:gap-16">

                {{-- Brand column --}}
                <div class="col-span-2 md:col-span-1">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="pub-logo-mark">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                <rect x="2" y="7" width="4" height="4" rx="1" fill="white"/>
                                <rect x="2" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                                <rect x="8" y="7" width="4" height="4" rx="1" fill="white"/>
                                <rect x="8" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                                <rect x="14" y="7" width="4" height="4" rx="1" fill="white"/>
                                <rect x="14" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                                <rect x="20" y="7" width="2" height="4" rx="1" fill="white" opacity="0.4"/>
                            </svg>
                        </div>
                        <span class="font-bold text-white text-lg">{{ config('app.name', 'SeatSync') }}</span>
                    </div>
                    <p class="text-sm text-gray-400 leading-relaxed mb-5">
                        The professional seat management & event platform built for organizers who demand excellence.
                    </p>
                </div>

                {{-- Product --}}
                <div>
                    <h4 class="text-white text-sm font-semibold mb-4 uppercase tracking-wide">Product</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="{{ route('public.events.index') }}" class="text-gray-400 hover:text-white">Browse events</a></li>
                        <li><a href="{{ route('home') }}#features" class="text-gray-400 hover:text-white">Features</a></li>
                        <li><a href="{{ route('home') }}#how-it-works" class="text-gray-400 hover:text-white">How It Works</a></li>
                        <li><a href="{{ route('home') }}#solutions" class="text-gray-400 hover:text-white">Solutions</a></li>
                        <!-- <li><a href="{{ route('home') }}#pricing" class="text-gray-400 hover:text-white">Pricing</a></li>
                        <li><a href="{{ route('home') }}#changelog" class="text-gray-400 hover:text-white">Changelog</a></li> -->
                    </ul>
                </div>

                {{-- Use Cases --}}
                <!-- <div>
                    <h4 class="text-white text-sm font-semibold mb-4 uppercase tracking-wide">Use Cases</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="#" class="text-gray-400 hover:text-white">Conferences</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Galas & Banquets</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Trade Shows</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Graduation Ceremonies</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Corporate Events</a></li>
                    </ul>
                </div> -->

                {{-- Company --}}
                <div>
                    <h4 class="text-white text-sm font-semibold mb-4 uppercase tracking-wide">Company</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="{{ route('public.about') }}" class="text-gray-400 hover:text-white">About Us</a></li>
                        <li><a href="{{ route('public.contact-us') }}" class="text-gray-400 hover:text-white">Contact</a></li>
                        <li><a href="{{ route('public.privacy-policy') }}" class="text-gray-400 hover:text-white">Privacy Policy</a></li>
                        <li><a href="{{ route('public.terms-of-service') }}" class="text-gray-400 hover:text-white">Terms of Service</a></li>
                  
                    </ul>
                </div>

                {{-- Contact Info --}}
                <div>
                    <h4 class="text-white text-sm font-semibold mb-4 uppercase tracking-wide">Contact Info</h4>
                    <ul class="space-y-2.5 text-sm text-gray-400">
                        <li><span class="text-gray-500">Email:</span> {{ config('mail.from.address') ?: 'support@example.com' }}</li>
                        <li><span class="text-gray-500">Hours:</span> Mon - Fri, 9:00 AM - 6:00 PM</li>
                        <li><span class="text-gray-500">Location:</span> Remote support, worldwide</li>
                    </ul>
                    <div class="mt-5 flex gap-3">
                        <a href="{{ $twitterUrl ?: '#' }}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-md bg-gray-800 hover:bg-teal-600 flex items-center justify-center transition-colors" aria-label="Twitter">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.766l7.733-8.835L2.25 2.25h6.963l4.259 5.631zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <a href="{{ $linkedinUrl ?: '#' }}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-md bg-gray-800 hover:bg-teal-600 flex items-center justify-center transition-colors" aria-label="LinkedIn">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                        </a>
                        <a href="{{ $facebookUrl ?: '#' }}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-md bg-gray-800 hover:bg-teal-600 flex items-center justify-center transition-colors" aria-label="Facebook">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-12 pt-8 border-t border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <p class="text-sm text-gray-500">
                    &copy; {{ date('Y') }} {{ config('app.name', 'SeatSync') }}. All rights reserved.
                </p>
                <p class="text-sm text-gray-600">Developed by <a href="https://shwanix.com" target="_blank" rel="noopener noreferrer" class="hover:text-gray-500 underline underline-offset-2">Shwanix Technologies</a>.</p>
            </div>
        </div>
    </footer>

    <x-admin.toast-stack />

    <script>
        // Sticky nav shadow on scroll
        const nav = document.getElementById('pub-nav');
        window.addEventListener('scroll', () => {
            nav.classList.toggle('scrolled', window.scrollY > 10);
        }, { passive: true });

        // Mobile menu toggle
        const menuToggle = document.getElementById('pub-menu-toggle');
        const mobileMenu = document.getElementById('pub-mobile-menu');
        const ham1 = document.getElementById('ham-1');
        const ham2 = document.getElementById('ham-2');
        const ham3 = document.getElementById('ham-3');
        let menuOpen = false;

        menuToggle.addEventListener('click', () => {
            menuOpen = !menuOpen;
            mobileMenu.classList.toggle('open', menuOpen);
            ham2.style.opacity = menuOpen ? '0' : '1';
            ham1.style.transform = menuOpen ? 'translateY(6px) rotate(45deg)' : '';
            ham3.style.transform = menuOpen ? 'translateY(-6px) rotate(-45deg)' : '';
        });

        // Close mobile menu on link click.
        // For page-navigation links (non-hash), prevent the default immediately,
        // close the menu, then navigate — this avoids browsers cancelling the
        // navigation when the clicked element is hidden mid-click.
        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', (e) => {
                const href = link.getAttribute('href') || '';
                const isHash = href.startsWith('#');

                if (!isHash) {
                    // Grab destination before touching the DOM.
                    const destination = link.href;
                    e.preventDefault();
                    menuOpen = false;
                    mobileMenu.classList.remove('open');
                    ham2.style.opacity = '1';
                    ham1.style.transform = '';
                    ham3.style.transform = '';
                    window.location.assign(destination);
                } else {
                    menuOpen = false;
                    mobileMenu.classList.remove('open');
                    ham2.style.opacity = '1';
                    ham1.style.transform = '';
                    ham3.style.transform = '';
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
    