@extends('layouts.public')

@section('title', 'Event Seat Management Platform')
@section('meta_description', 'SeatSync — manage seating, ticketing, attendees, and check-in from one powerful platform. Built for conferences, galas, trade shows, and more.')

@section('content')

{{-- ============================================================
     HERO SECTION
     ============================================================ --}}
<section class="relative overflow-hidden bg-white">
    {{-- Background gradient blobs --}}
    <div aria-hidden="true" class="absolute inset-0 pointer-events-none overflow-hidden">
        <div style="
            position:absolute; top:-120px; right:-160px;
            width:600px; height:600px;
            background: radial-gradient(circle at 40% 40%, rgba(13,148,136,0.13) 0%, transparent 70%);
            border-radius:50%;
        "></div>
        <div style="
            position:absolute; bottom:-80px; left:-100px;
            width:480px; height:480px;
            background: radial-gradient(circle at 60% 60%, rgba(13,148,136,0.07) 0%, transparent 70%);
            border-radius:50%;
        "></div>
    </div>

    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-20 pb-24 md:pt-28 md:pb-32">
        <div class="flex flex-col lg:flex-row items-center gap-12 lg:gap-16">

            {{-- Left: Copy --}}
            <div class="flex-1 text-center lg:text-left max-w-2xl mx-auto lg:mx-0">
                {{-- Badge --}}
                <div class="inline-flex items-center gap-2 rounded-full bg-teal-50 border border-teal-200 px-4 py-1.5 mb-6">
                    <span class="w-1.5 h-1.5 rounded-full bg-teal-500 animate-pulse"></span>
                    <span class="text-teal-700 text-xs font-semibold uppercase tracking-wider">Trusted by 2,000+ Event Organizers</span>
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-[3.4rem] font-bold text-gray-900 leading-[1.12] tracking-tight mb-6">
                    Seat management
                    <span class="text-teal-600">built for</span>
                    event professionals.
                </h1>

                <p class="text-lg text-gray-500 leading-relaxed mb-8 max-w-xl mx-auto lg:mx-0">
                    Design floor plans, sell tickets, check in attendees, and track every seat — all from a single, beautiful platform. Built for conferences, galas, trade shows, and every event in between.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3">
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" style="background:var(--color-primary);color:#fff;padding:0.8rem 1.8rem;border-radius:10px;font-weight:700;font-size:1rem;transition:background 0.18s,box-shadow 0.18s;display:inline-flex;align-items:center;gap:0.5rem;"
                           onmouseover="this.style.background='var(--color-primary-hover)';this.style.boxShadow='0 6px 20px rgba(13,148,136,0.4)'"
                           onmouseout="this.style.background='var(--color-primary)';this.style.boxShadow='none'">
                            Get Started Free
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                    @endif
                    <a href="#how-it-works" style="border:1.5px solid #e5e7eb;color:#374151;padding:0.75rem 1.6rem;border-radius:10px;font-weight:600;font-size:1rem;transition:all 0.18s;display:inline-flex;align-items:center;gap:0.5rem;"
                       onmouseover="this.style.borderColor='var(--color-primary)';this.style.color='var(--color-primary)';this.style.background='#f0fdfa'"
                       onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#374151';this.style.background='transparent'">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M10 8l6 4-6 4V8z" fill="currentColor"/></svg>
                        See How It Works
                    </a>
                </div>

                {{-- Trust badges --}}
                <div class="mt-10 flex flex-wrap items-center justify-center lg:justify-start gap-6 text-sm text-gray-400">
                    <div class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-teal-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        No credit card required
                    </div>
                    <div class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-teal-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        Free plan available
                    </div>
                    <div class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-teal-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        Setup in under 5 minutes
                    </div>
                </div>
            </div>

            {{-- Right: Visual --}}
            <div class="flex-1 w-full max-w-xl lg:max-w-none">
                <div style="background:linear-gradient(135deg,#f0fdfa 0%,#e0f2fe 100%);border-radius:20px;padding:2px;box-shadow:0 24px 64px rgba(13,148,136,0.15),0 4px 16px rgba(0,0,0,0.06);">
                    <div style="background:#fff;border-radius:18px;overflow:hidden;">
                        {{-- Mock seat map UI --}}
                        <div style="background:linear-gradient(135deg,#0d9488,#0f766e);padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;">
                            <div style="display:flex;align-items:center;gap:0.6rem;">
                                <div style="width:10px;height:10px;border-radius:50%;background:#f87171;"></div>
                                <div style="width:10px;height:10px;border-radius:50%;background:#fbbf24;"></div>
                                <div style="width:10px;height:10px;border-radius:50%;background:#4ade80;"></div>
                                <span style="margin-left:0.75rem;color:rgba(255,255,255,0.9);font-size:0.8rem;font-weight:600;">Grand Ballroom — Floor Plan</span>
                            </div>
                            <span style="background:rgba(255,255,255,0.2);color:#fff;padding:0.25rem 0.75rem;border-radius:20px;font-size:0.7rem;font-weight:600;">LIVE</span>
                        </div>

                        {{-- Seat grid mock --}}
                        <div style="padding:1.5rem;background:#f8fafc;">
                            {{-- Stage indicator --}}
                            <div style="background:linear-gradient(90deg,#0d9488,#14b8a6);border-radius:10px;padding:0.6rem;text-align:center;color:white;font-size:0.75rem;font-weight:700;letter-spacing:0.1em;margin-bottom:1.25rem;opacity:0.9;">STAGE</div>

                            {{-- Seat rows --}}
                            @php
                                $rows = [
                                    ['label'=>'A','seats'=>['booked','booked','avail','avail','avail','booked','booked','avail','avail','avail']],
                                    ['label'=>'B','seats'=>['avail','booked','avail','vip','vip','vip','avail','booked','avail','avail']],
                                    ['label'=>'C','seats'=>['avail','avail','avail','vip','vip','vip','avail','avail','avail','booked']],
                                    ['label'=>'D','seats'=>['booked','avail','avail','avail','avail','avail','avail','avail','booked','booked']],
                                    ['label'=>'E','seats'=>['avail','avail','booked','avail','avail','avail','booked','avail','avail','avail']],
                                ];
                                $colors = ['avail'=>['bg'=>'#d1fae5','border'=>'#6ee7b7','dot'=>'#059669'],'booked'=>['bg'=>'#fee2e2','border'=>'#fca5a5','dot'=>'#dc2626'],'vip'=>['bg'=>'#fef3c7','border'=>'#fcd34d','dot'=>'#d97706']];
                            @endphp

                            <div style="display:flex;flex-direction:column;gap:0.4rem;">
                                @foreach($rows as $row)
                                <div style="display:flex;align-items:center;gap:0.35rem;">
                                    <span style="font-size:0.65rem;font-weight:700;color:#94a3b8;width:14px;text-align:right;">{{ $row['label'] }}</span>
                                    @foreach($row['seats'] as $i => $seat)
                                        <div title="{{ ucfirst($seat) }}" style="
                                            width:28px;height:26px;border-radius:5px;
                                            background:{{ $colors[$seat]['bg'] }};
                                            border:1.5px solid {{ $colors[$seat]['border'] }};
                                            display:flex;align-items:center;justify-content:center;
                                            cursor:pointer;transition:transform 0.1s;
                                            @if($i === 4 || $i === 5) margin-left:8px; @endif
                                        ">
                                            <div style="width:7px;height:7px;border-radius:2px;background:{{ $colors[$seat]['dot'] }};opacity:0.7;"></div>
                                        </div>
                                    @endforeach
                                </div>
                                @endforeach
                            </div>

                            {{-- Legend --}}
                            <div style="display:flex;gap:1rem;margin-top:1rem;padding-top:0.75rem;border-top:1px solid #e2e8f0;">
                                <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.68rem;color:#64748b;">
                                    <div style="width:10px;height:10px;border-radius:2px;background:#d1fae5;border:1.5px solid #6ee7b7;"></div> Available
                                </div>
                                <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.68rem;color:#64748b;">
                                    <div style="width:10px;height:10px;border-radius:2px;background:#fee2e2;border:1.5px solid #fca5a5;"></div> Booked
                                </div>
                                <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.68rem;color:#64748b;">
                                    <div style="width:10px;height:10px;border-radius:2px;background:#fef3c7;border:1.5px solid #fcd34d;"></div> VIP
                                </div>
                            </div>
                        </div>

                        {{-- Stats bar --}}
                        <div style="padding:0.75rem 1.25rem;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;background:#fff;">
                            <div style="text-align:center;">
                                <div style="font-size:1.1rem;font-weight:700;color:#0d9488;">350</div>
                                <div style="font-size:0.65rem;color:#94a3b8;font-weight:500;">Total Seats</div>
                            </div>
                            <div style="text-align:center;">
                                <div style="font-size:1.1rem;font-weight:700;color:#dc2626;">218</div>
                                <div style="font-size:0.65rem;color:#94a3b8;font-weight:500;">Booked</div>
                            </div>
                            <div style="text-align:center;">
                                <div style="font-size:1.1rem;font-weight:700;color:#059669;">132</div>
                                <div style="font-size:0.65rem;color:#94a3b8;font-weight:500;">Available</div>
                            </div>
                            <div style="text-align:center;">
                                <div style="font-size:1.1rem;font-weight:700;color:#d97706;">62%</div>
                                <div style="font-size:0.65rem;color:#94a3b8;font-weight:500;">Fill Rate</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ============================================================
     UPCOMING EVENTS (links to seat buyer flow)
     ============================================================ --}}
@if (isset($browseEvents) && $browseEvents->isNotEmpty())
<section id="events" class="py-20 bg-white border-b border-gray-100">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between mb-10">
            <div>
                <p class="text-teal-600 font-semibold text-sm uppercase tracking-widest mb-2">For attendees</p>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 tracking-tight">Upcoming events</h2>
                <p class="mt-2 text-gray-500 text-lg max-w-xl">Find a published event, view details, and select seats on the map when ticketing is open.</p>
            </div>
            <a href="{{ route('public.events.index') }}" class="inline-flex items-center justify-center rounded-lg border-2 border-teal-600 text-teal-700 font-semibold px-5 py-2.5 text-sm hover:bg-teal-50 transition-colors shrink-0">
                View all events
            </a>
        </div>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($browseEvents as $event)
                @include('public.partials.event-card', ['event' => $event])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============================================================
     LOGO BAR / SOCIAL PROOF
     ============================================================ --}}
<section class="py-10 border-y border-gray-100 bg-gray-50">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="text-center text-xs font-semibold text-gray-400 uppercase tracking-widest mb-8">Trusted by event teams at</p>
        <div class="flex flex-wrap items-center justify-center gap-8 lg:gap-14">
            @foreach(['TechSummit Global','EventPro Inc.','Gala Masters','ConferenceCo','BlueSky Events','Summit360'] as $brand)
            <span style="font-size:0.9rem;font-weight:700;color:#9ca3af;letter-spacing:-0.01em;">{{ $brand }}</span>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================
     FEATURES SECTION
     ============================================================ --}}
<section id="features" class="py-24 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {{-- Section header --}}
        <div class="text-center max-w-2xl mx-auto mb-16">
            <p class="text-teal-600 font-semibold text-sm uppercase tracking-widest mb-3">Everything You Need</p>
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">One platform. Every detail covered.</h2>
            <p class="text-gray-500 text-lg">From floor plan design to post-event analytics, SeatSync handles the entire lifecycle so you never need a second tool.</p>
        </div>

        {{-- Feature grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

            @php
            $features = [
                [
                    'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
                    'title' => 'Visual Seat Planner',
                    'desc' => 'Drag-and-drop floor plan designer with tables, rows, sections, and aisles. Build any venue layout in minutes.',
                    'tag' => 'Designer',
                ],
                [
                    'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 12V22H4V12"/><path d="M22 7H2v5h20V7z"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/></svg>',
                    'title' => 'Seat Categories & Pricing',
                    'desc' => 'Create VIP, standard, and custom tiers with individual pricing, colors, and attendee perks per category.',
                    'tag' => 'Ticketing',
                ],
                [
                    'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>',
                    'title' => 'Attendee Management',
                    'desc' => 'Import guest lists, assign seats individually or in bulk, send personalized e-tickets, and track RSVPs in real time.',
                    'tag' => 'Attendees',
                ],
                [
                    'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
                    'title' => 'Smart Check-In',
                    'desc' => 'QR-code scanning for instant check-in. Know who\'s arrived, who\'s seated, and flag no-shows — all from any device.',
                    'tag' => 'Check-In',
                ],
                [
                    'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
                    'title' => 'Real-Time Analytics',
                    'desc' => 'Live dashboards showing seat fill rates, revenue, ticket sales, and check-in velocity. Export reports in one click.',
                    'tag' => 'Analytics',
                ],
                [
                    'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93l-1.41 1.41M5.34 18.66l-1.41 1.41M12 2v2M12 20v2M4.93 4.93l1.41 1.41M18.66 18.66l1.41 1.41M2 12h2M20 12h2"/></svg>',
                    'title' => 'Discount Codes & Promotions',
                    'desc' => 'Generate promo codes, set usage limits, expiry dates, and discount types. Reward loyal guests and drive early sales.',
                    'tag' => 'Marketing',
                ],
            ];
            @endphp

            @foreach($features as $f)
            <div style="border:1.5px solid #e5e7eb;border-radius:14px;padding:1.75rem;background:#fff;transition:all 0.2s;cursor:default;"
                 onmouseover="this.style.borderColor='var(--color-primary)';this.style.boxShadow='0 8px 32px rgba(13,148,136,0.1)';this.style.transform='translateY(-2px)'"
                 onmouseout="this.style.borderColor='#e5e7eb';this.style.boxShadow='none';this.style.transform='translateY(0)'">
                <div style="width:48px;height:48px;border-radius:12px;background:var(--color-accent-soft);display:flex;align-items:center;justify-content:center;color:var(--color-primary);margin-bottom:1rem;">
                    {!! $f['icon'] !!}
                </div>
                <div style="margin-bottom:0.4rem;display:flex;align-items:center;gap:0.5rem;">
                    <h3 style="font-size:1rem;font-weight:700;color:#111827;">{{ $f['title'] }}</h3>
                    <span style="font-size:0.65rem;font-weight:600;background:var(--color-accent-mid);color:var(--color-accent-soft-text);padding:0.15rem 0.5rem;border-radius:20px;text-transform:uppercase;letter-spacing:0.05em;">{{ $f['tag'] }}</span>
                </div>
                <p style="font-size:0.875rem;color:#6b7280;line-height:1.6;">{{ $f['desc'] }}</p>
            </div>
            @endforeach

        </div>
    </div>
</section>

{{-- ============================================================
     HOW IT WORKS
     ============================================================ --}}
<section id="how-it-works" class="py-24 bg-gray-50">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16">
            <p class="text-teal-600 font-semibold text-sm uppercase tracking-widest mb-3">Simple Process</p>
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Up and running in minutes</h2>
            <p class="text-gray-500 text-lg">No training required. SeatSync is designed so your whole team can use it from day one.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 relative">
            {{-- Connector line (desktop) --}}
            <div class="hidden md:block absolute top-10 left-1/3 right-1/3 h-0.5 bg-teal-200" style="transform:translateX(0);"></div>

            @php
            $steps = [
                ['num'=>'01','title'=>'Create Your Event','desc'=>'Add your event details, set the date, upload a cover image, and configure registration in under 5 minutes.','icon'=>'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>'],
                ['num'=>'02','title'=>'Design Your Floor Plan','desc'=>'Use the drag-and-drop planner to build your venue layout, create seat categories, and set pricing tiers.','icon'=>'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>'],
                ['num'=>'03','title'=>'Go Live & Manage','desc'=>'Publish your event, watch bookings roll in, and manage check-in on event day — all from your organizer dashboard.','icon'=>'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'],
            ];
            @endphp

            @foreach($steps as $step)
            <div style="background:#fff;border-radius:16px;padding:2rem;border:1.5px solid #e5e7eb;position:relative;text-align:center;">
                <div style="width:56px;height:56px;border-radius:50%;background:var(--color-primary);color:#fff;display:flex;align-items:center;justify-content:center;margin:0 auto 1.25rem;box-shadow:0 8px 24px rgba(13,148,136,0.25);">
                    {!! $step['icon'] !!}
                </div>
                <div style="position:absolute;top:1.25rem;right:1.5rem;font-size:2.5rem;font-weight:900;color:#f1f5f9;line-height:1;font-family:'instrument sans',sans-serif;">{{ $step['num'] }}</div>
                <h3 style="font-size:1.05rem;font-weight:700;color:#111827;margin-bottom:0.6rem;">{{ $step['title'] }}</h3>
                <p style="font-size:0.875rem;color:#6b7280;line-height:1.6;">{{ $step['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================
     SOLUTIONS SECTION
     ============================================================ --}}
<section id="solutions" class="py-24 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row items-start gap-16">

            {{-- Left content --}}
            <div class="flex-1 max-w-xl">
                <p class="text-teal-600 font-semibold text-sm uppercase tracking-widest mb-3">Built for Every Format</p>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-6">A single platform for every type of event</h2>
                <p class="text-gray-500 text-lg mb-10 leading-relaxed">
                    Whether you're running an intimate corporate dinner or a 5,000-seat arena conference, SeatSync scales to your needs without the complexity.
                </p>

                @php
                $solutions = [
                    ['icon'=>'🏛️','title'=>'Conferences & Summits','desc'=>'Multi-session, multi-room seating with speaker management and sponsor tables.'],
                    ['icon'=>'🥂','title'=>'Galas & Banquets','desc'=>'Table-based seating with dietary preferences, name cards, and RSVP tracking.'],
                    ['icon'=>'🎓','title'=>'Graduation Ceremonies','desc'=>'Reserved seating for graduates and family sections with precise arrangement tools.'],
                    ['icon'=>'🏢','title'=>'Corporate Meetings','desc'=>'Boardroom and auditorium layouts with internal ticketing and access control.'],
                    ['icon'=>'🎪','title'=>'Trade Shows','desc'=>'Booth mapping, exhibitor assignments, and visitor flow optimization.'],
                ];
                @endphp

                <div class="space-y-4">
                    @foreach($solutions as $s)
                    <div style="display:flex;align-items:flex-start;gap:1rem;padding:1rem 1.25rem;border-radius:12px;border:1.5px solid #f1f5f9;transition:all 0.18s;cursor:default;"
                         onmouseover="this.style.borderColor='var(--color-primary)';this.style.background='var(--color-accent-soft)'"
                         onmouseout="this.style.borderColor='#f1f5f9';this.style.background='transparent'">
                        <span style="font-size:1.4rem;line-height:1;">{{ $s['icon'] }}</span>
                        <div>
                            <h4 style="font-size:0.9rem;font-weight:700;color:#111827;margin-bottom:0.2rem;">{{ $s['title'] }}</h4>
                            <p style="font-size:0.82rem;color:#6b7280;line-height:1.5;">{{ $s['desc'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Right: Stats dashboard mock --}}
            <div class="flex-1 w-full">
                <div style="background:#f8fafc;border-radius:20px;padding:1.5rem;border:1.5px solid #e2e8f0;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
                        <h4 style="font-size:0.875rem;font-weight:700;color:#374151;">Event Overview — TechSummit 2026</h4>
                        <span style="background:#dcfce7;color:#166534;font-size:0.7rem;font-weight:600;padding:0.2rem 0.6rem;border-radius:20px;">Live</span>
                    </div>

                    {{-- Stat cards --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:1rem;">
                        @php
                        $statCards = [
                            ['val'=>'1,248','label'=>'Registered','color'=>'#0d9488','bg'=>'#f0fdfa'],
                            ['val'=>'984','label'=>'Checked In','color'=>'#059669','bg'=>'#f0fdf4'],
                            ['val'=>'$47,320','label'=>'Revenue','color'=>'#2563eb','bg'=>'#eff6ff'],
                            ['val'=>'87%','label'=>'Fill Rate','color'=>'#d97706','bg'=>'#fffbeb'],
                        ];
                        @endphp
                        @foreach($statCards as $card)
                        <div style="background:{{ $card['bg'] }};border-radius:12px;padding:1rem 1.25rem;">
                            <div style="font-size:1.5rem;font-weight:800;color:{{ $card['color'] }};margin-bottom:0.2rem;">{{ $card['val'] }}</div>
                            <div style="font-size:0.75rem;color:#6b7280;font-weight:500;">{{ $card['label'] }}</div>
                        </div>
                        @endforeach
                    </div>

                    {{-- Progress bar --}}
                    <div style="background:#fff;border-radius:10px;padding:1rem 1.25rem;border:1px solid #e2e8f0;margin-bottom:0.75rem;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:0.5rem;">
                            <span style="font-size:0.78rem;font-weight:600;color:#374151;">Seat Occupancy</span>
                            <span style="font-size:0.78rem;font-weight:700;color:#0d9488;">87%</span>
                        </div>
                        <div style="background:#e2e8f0;border-radius:100px;height:8px;overflow:hidden;">
                            <div style="background:linear-gradient(90deg,#0d9488,#14b8a6);width:87%;height:100%;border-radius:100px;"></div>
                        </div>
                    </div>

                    {{-- Recent check-ins --}}
                    <div style="background:#fff;border-radius:10px;padding:1rem 1.25rem;border:1px solid #e2e8f0;">
                        <p style="font-size:0.75rem;font-weight:600;color:#374151;margin-bottom:0.75rem;">Recent Check-ins</p>
                        @php
                        $guests = [
                            ['name'=>'Sarah Chen','seat'=>'A-12','time'=>'2m ago'],
                            ['name'=>'Marcus Webb','seat'=>'VIP-03','time'=>'5m ago'],
                            ['name'=>'Priya Nair','seat'=>'B-07','time'=>'8m ago'],
                        ];
                        @endphp
                        <div style="display:flex;flex-direction:column;gap:0.5rem;">
                            @foreach($guests as $g)
                            <div style="display:flex;align-items:center;justify-content:space-between;">
                                <div style="display:flex;align-items:center;gap:0.6rem;">
                                    <div style="width:28px;height:28px;border-radius:50%;background:var(--color-accent-mid);display:flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:700;color:var(--color-primary);">{{ strtoupper(substr($g['name'],0,1)) }}</div>
                                    <div>
                                        <div style="font-size:0.78rem;font-weight:600;color:#1f2937;">{{ $g['name'] }}</div>
                                        <div style="font-size:0.7rem;color:#94a3b8;">Seat {{ $g['seat'] }}</div>
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:0.4rem;">
                                    <div style="width:6px;height:6px;border-radius:50%;background:#22c55e;"></div>
                                    <span style="font-size:0.7rem;color:#94a3b8;">{{ $g['time'] }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ============================================================
     PLATFORM STATS
     ============================================================ --}}
<section class="py-20" style="background:linear-gradient(135deg,#0f766e 0%,#0d9488 50%,#14b8a6 100%);">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-2xl sm:text-3xl font-bold text-white mb-2">The numbers speak for themselves</h2>
            <p class="text-teal-100 text-base">Platform performance you can rely on, every single event.</p>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8">
            @php
            $platformStats = [
                ['val'=>'2M+','label'=>'Seats Managed','sub'=>'across all events'],
                ['val'=>'99.97%','label'=>'Platform Uptime','sub'=>'in the last 12 months'],
                ['val'=>'< 2s','label'=>'Avg. Response Time','sub'=>'under peak load'],
                ['val'=>'98.4%','label'=>'Organizer Satisfaction','sub'=>'from post-event surveys'],
            ];
            @endphp
            @foreach($platformStats as $stat)
            <div style="text-align:center;padding:1.5rem;background:rgba(255,255,255,0.1);border-radius:16px;border:1px solid rgba(255,255,255,0.2);">
                <div style="font-size:2.2rem;font-weight:900;color:#fff;line-height:1;margin-bottom:0.4rem;">{{ $stat['val'] }}</div>
                <div style="font-size:0.9rem;font-weight:600;color:rgba(255,255,255,0.9);margin-bottom:0.2rem;">{{ $stat['label'] }}</div>
                <div style="font-size:0.75rem;color:rgba(255,255,255,0.6);">{{ $stat['sub'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================
     TESTIMONIALS
     ============================================================ --}}
<section id="testimonials" class="py-24 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16">
            <p class="text-teal-600 font-semibold text-sm uppercase tracking-widest mb-3">Loved by Organizers</p>
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">What event professionals are saying</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @php
            $testimonials = [
                [
                    'quote' => 'SeatSync completely transformed how we run our annual gala. What used to take 3 days of spreadsheet work now takes 20 minutes. The floor plan tool is genuinely brilliant.',
                    'name' => 'Amanda Rodriguez',
                    'role' => 'Director of Events',
                    'company' => 'Horizon Foundation',
                    'rating' => 5,
                    'avatar' => 'AR',
                ],
                [
                    'quote' => 'We manage 40+ conferences a year and SeatSync is the only platform that handles the complexity without collapsing. The real-time check-in is a game changer on event day.',
                    'name' => 'James Okafor',
                    'role' => 'Head of Operations',
                    'company' => 'EventForce Global',
                    'rating' => 5,
                    'avatar' => 'JO',
                ],
                [
                    'quote' => 'Finally, a seating tool that\'s actually beautiful to use. Our clients notice the professional touch in every guest\'s ticket and the seamless check-in experience. 10/10.',
                    'name' => 'Mei-Lin Zhao',
                    'role' => 'Senior Event Planner',
                    'company' => 'Prestige Events Co.',
                    'rating' => 5,
                    'avatar' => 'MZ',
                ],
                [
                    'quote' => 'The discount code system alone saved us thousands in manual processing. The whole platform just works — no surprises on event day, which is all we really need.',
                    'name' => 'Thomas Brennan',
                    'role' => 'VP Events',
                    'company' => 'TechSummit Group',
                    'rating' => 5,
                    'avatar' => 'TB',
                ],
                [
                    'quote' => 'I was skeptical at first but the setup was genuinely easy. Had our 800-seat conference fully planned and selling tickets within a single afternoon. Highly recommend.',
                    'name' => 'Fatima Al-Hassan',
                    'role' => 'Event Coordinator',
                    'company' => 'Gulf Business Forum',
                    'rating' => 5,
                    'avatar' => 'FA',
                ],
                [
                    'quote' => 'The analytics dashboard is exceptional. We can see exactly which sections are underperforming and run targeted promotions on the fly. Revenue is up 34% since switching.',
                    'name' => 'David Park',
                    'role' => 'Chief Experience Officer',
                    'company' => 'MeetingPoint HQ',
                    'rating' => 5,
                    'avatar' => 'DP',
                ],
            ];
            $colors = ['#0d9488','#2563eb','#7c3aed','#d97706','#dc2626','#059669'];
            @endphp

            @foreach($testimonials as $i => $t)
            <div style="background:#fff;border:1.5px solid #e5e7eb;border-radius:16px;padding:1.75rem;display:flex;flex-direction:column;gap:1rem;transition:all 0.2s;"
                 onmouseover="this.style.boxShadow='0 8px 32px rgba(13,148,136,0.1)';this.style.borderColor='var(--color-primary)'"
                 onmouseout="this.style.boxShadow='none';this.style.borderColor='#e5e7eb'">
                {{-- Stars --}}
                <div style="display:flex;gap:3px;">
                    @for($s=0;$s<5;$s++)
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="#f59e0b"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    @endfor
                </div>
                <p style="font-size:0.875rem;color:#374151;line-height:1.7;flex:1;font-style:italic;">"{{ $t['quote'] }}"</p>
                <div style="display:flex;align-items:center;gap:0.75rem;padding-top:0.75rem;border-top:1px solid #f1f5f9;">
                    <div style="width:38px;height:38px;border-radius:50%;background:{{ $colors[$i] }};display:flex;align-items:center;justify-content:center;color:#fff;font-size:0.75rem;font-weight:700;flex-shrink:0;">{{ $t['avatar'] }}</div>
                    <div>
                        <div style="font-size:0.85rem;font-weight:700;color:#111827;">{{ $t['name'] }}</div>
                        <div style="font-size:0.75rem;color:#6b7280;">{{ $t['role'] }}, {{ $t['company'] }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================
     FEATURE HIGHLIGHT — organizer dashboard
     ============================================================ --}}
<section class="py-24 bg-gray-50">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row-reverse items-center gap-16">
            <div class="flex-1 max-w-lg">
                <p class="text-teal-600 font-semibold text-sm uppercase tracking-widest mb-3">Organizer Dashboard</p>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-5">Your command center for every event</h2>
                <p class="text-gray-500 text-lg leading-relaxed mb-8">
                    Manage all your events from a single, unified dashboard. Track revenue, monitor registrations, handle refunds, and communicate with attendees — without switching tabs.
                </p>
                <ul class="space-y-3 mb-8">
                    @php
                    $points = [
                        'Centralized event management with multi-event support',
                        'Order management, refunds, and discount tracking',
                        'Attendee communication and email blast tools',
                        'Revenue reports with export to CSV and PDF',
                    ];
                    @endphp
                    @foreach($points as $pt)
                    <li style="display:flex;align-items:flex-start;gap:0.75rem;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" style="flex-shrink:0;margin-top:2px;color:var(--color-primary);" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
                        <span style="font-size:0.9rem;color:#374151;">{{ $pt }}</span>
                    </li>
                    @endforeach
                </ul>
                @auth
                    <a href="{{ route('organizer.dashboard') }}" style="display:inline-flex;align-items:center;gap:0.5rem;background:var(--color-primary);color:#fff;padding:0.75rem 1.5rem;border-radius:10px;font-weight:600;font-size:0.9rem;transition:all 0.18s;"
                       onmouseover="this.style.background='var(--color-primary-hover)'"
                       onmouseout="this.style.background='var(--color-primary)'">
                        Go to Organizer Dashboard
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                @else
                    <a href="{{ route('register') }}" style="display:inline-flex;align-items:center;gap:0.5rem;background:var(--color-primary);color:#fff;padding:0.75rem 1.5rem;border-radius:10px;font-weight:600;font-size:0.9rem;transition:all 0.18s;"
                       onmouseover="this.style.background='var(--color-primary-hover)'"
                       onmouseout="this.style.background='var(--color-primary)'">
                        Start for Free
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                @endauth
            </div>

            {{-- Dashboard preview card --}}
            <div class="flex-1 w-full">
                <div style="background:#fff;border-radius:20px;box-shadow:0 20px 60px rgba(0,0,0,0.08),0 4px 12px rgba(0,0,0,0.04);overflow:hidden;border:1px solid #e2e8f0;">
                    {{-- Header bar --}}
                    <div style="background:#f8fafc;padding:0.75rem 1.25rem;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;gap:0.75rem;">
                        <div style="display:flex;gap:6px;">
                            <div style="width:10px;height:10px;border-radius:50%;background:#f87171;"></div>
                            <div style="width:10px;height:10px;border-radius:50%;background:#fbbf24;"></div>
                            <div style="width:10px;height:10px;border-radius:50%;background:#4ade80;"></div>
                        </div>
                        <span style="font-size:0.75rem;color:#94a3b8;font-weight:600;margin-left:0.5rem;">Organizer Dashboard</span>
                    </div>
                    <div style="padding:1.25rem;display:flex;flex-direction:column;gap:1rem;">
                        {{-- My Events list --}}
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
                                <p style="font-size:0.8rem;font-weight:700;color:#374151;">My Events</p>
                                <span style="font-size:0.7rem;color:var(--color-primary);font-weight:600;cursor:pointer;">+ Create New</span>
                            </div>
                            @php
                            $events = [
                                ['name'=>'TechSummit 2026','date'=>'May 15, 2026','seats'=>'1,200','fill'=>'87','status'=>'live','sc'=>'#dcfce7','tc'=>'#166534'],
                                ['name'=>'Annual Gala Night','date'=>'Jun 3, 2026','seats'=>'350','fill'=>'62','status'=>'selling','sc'=>'#dbeafe','tc'=>'#1d4ed8'],
                                ['name'=>'DevConf Workshop','date'=>'Jul 22, 2026','seats'=>'80','fill'=>'15','status'=>'draft','sc'=>'#f1f5f9','tc'=>'#475569'],
                            ];
                            @endphp
                            <div style="display:flex;flex-direction:column;gap:0.5rem;">
                                @foreach($events as $ev)
                                <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem 1rem;border-radius:10px;border:1px solid #f1f5f9;background:#fafafa;">
                                    <div>
                                        <div style="font-size:0.82rem;font-weight:700;color:#1f2937;">{{ $ev['name'] }}</div>
                                        <div style="font-size:0.7rem;color:#94a3b8;">{{ $ev['date'] }} · {{ $ev['seats'] }} seats</div>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:0.5rem;">
                                        <span style="font-size:0.75rem;font-weight:700;color:#0d9488;">{{ $ev['fill'] }}%</span>
                                        <span style="background:{{ $ev['sc'] }};color:{{ $ev['tc'] }};font-size:0.65rem;font-weight:600;padding:0.2rem 0.5rem;border-radius:20px;text-transform:capitalize;">{{ $ev['status'] }}</span>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        {{-- Quick stats --}}
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.5rem;">
                            @foreach([['$12.4k','This Month'],['48','Orders Today'],['3','Events Live']] as $qs)
                            <div style="background:var(--color-accent-soft);border-radius:10px;padding:0.75rem;text-align:center;">
                                <div style="font-size:1rem;font-weight:800;color:var(--color-primary);">{{ $qs[0] }}</div>
                                <div style="font-size:0.65rem;color:#6b7280;margin-top:0.1rem;">{{ $qs[1] }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================
     CTA SECTION
     ============================================================ --}}
<section class="py-24 bg-white">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 text-center">
        <div style="background:linear-gradient(135deg,#f0fdfa,#e0f2fe);border-radius:24px;padding:4rem 2rem;border:1.5px solid var(--color-accent-mid);position:relative;overflow:hidden;">
            <div aria-hidden="true" style="position:absolute;top:-60px;right:-60px;width:200px;height:200px;background:radial-gradient(circle,rgba(13,148,136,0.12),transparent 70%);border-radius:50%;"></div>
            <div aria-hidden="true" style="position:absolute;bottom:-40px;left:-40px;width:160px;height:160px;background:radial-gradient(circle,rgba(20,184,166,0.1),transparent 70%);border-radius:50%;"></div>

            <p class="text-teal-600 font-semibold text-sm uppercase tracking-widest mb-3">Ready to Get Started?</p>
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-5">Run your next event with confidence</h2>
            <p class="text-gray-500 text-lg mb-8 max-w-xl mx-auto">
                Join thousands of event organizers who have made the switch to smarter seat management. Free plan available. No credit card required.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                @if(Route::has('register'))
                <a href="{{ route('register') }}" style="background:var(--color-primary);color:#fff;padding:0.85rem 2rem;border-radius:10px;font-weight:700;font-size:1rem;transition:all 0.18s;display:inline-flex;align-items:center;gap:0.5rem;"
                   onmouseover="this.style.background='var(--color-primary-hover)';this.style.boxShadow='0 6px 20px rgba(13,148,136,0.4)'"
                   onmouseout="this.style.background='var(--color-primary)';this.style.boxShadow='none'">
                    Create Free Account
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
                @endif
                @if(Route::has('login'))
                <a href="{{ route('login') }}" style="border:1.5px solid var(--color-border);color:var(--color-text);padding:0.8rem 1.8rem;border-radius:10px;font-weight:600;font-size:1rem;transition:all 0.18s;"
                   onmouseover="this.style.borderColor='var(--color-primary)';this.style.color='var(--color-primary)'"
                   onmouseout="this.style.borderColor='var(--color-border)';this.style.color='var(--color-text)'">
                    Sign In
                </a>
                @endif
            </div>
            <p class="text-xs text-gray-400 mt-5">Free plan includes up to 100 seats per event · No setup fees</p>
        </div>
    </div>
</section>

@endsection
