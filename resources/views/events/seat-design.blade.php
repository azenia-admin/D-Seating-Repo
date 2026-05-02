@extends('layouts.seat-planner-react')

@section('title', $event->name.' • Seat map')

@section('content')
    <script id="seat-planner-config" type="application/json">@json($seatPlannerConfig)</script>
    <div id="seat-planner-page-loader" class="seat-planner-loader" role="status" aria-live="polite" aria-label="{{ __('Loading seat designer') }}">
        <div class="seat-planner-loader__content">
            <div class="seat-planner-loader__brand">
                <span class="seat-planner-loader__brand-dot" aria-hidden="true"></span>
                <span class="seat-planner-loader__brand-text">{{ __('Seat Designer') }}</span>
            </div>
            <span class="seat-planner-loader__spinner" aria-hidden="true"></span>
            <p class="seat-planner-loader__text">{{ __('Preparing your venue workspace…') }}</p>
            <p class="seat-planner-loader__percent" data-seat-loader-percent>0%</p>
            <div class="seat-planner-loader__progress" aria-hidden="true">
                <span class="seat-planner-loader__progress-bar" data-seat-loader-progress></span>
            </div>
            <p class="seat-planner-loader__hint" data-seat-loader-hint>{{ __('Loading layout, tools, and interaction controls') }}</p>
        </div>
    </div>

    <div class="flex min-h-screen flex-col">
        <div class="flex flex-shrink-0 items-center justify-between gap-3 border-b border-gray-200 bg-slate-900 px-3 py-2">
            <a href="{{ route('events.dashboard', $event) }}" class="text-sm text-white no-underline hover:underline">
                ← {{ __('Back to event') }}
            </a>
            <a href="{{ route('events.seat-blocking', $event) }}" class="text-sm text-slate-100 no-underline hover:underline">
                {{ __('Block seats') }}
            </a>
            <span class="text-sm text-slate-100">
                {{ __('Seats in layout') }}: <strong>{{ (int) ($seatPlannerConfig['initialSeatCount'] ?? 0) }}</strong>
            </span>
        </div>

        @if (! empty($showSeatLayoutEditingUnlockedNotice))
            <div class="flex-shrink-0 border-b border-teal-200 bg-teal-50 px-3 py-3 text-center text-sm text-slate-800">
                {{ __('Editing is enabled. If tickets have already sold, changing or removing seats can cause booking conflicts—save and republish carefully.') }}
            </div>
        @elseif (! empty($showUnlockSeatLayoutEditing))
            <div class="flex flex-shrink-0 flex-col items-center justify-center gap-3 border-b border-amber-200 bg-amber-100 px-3 py-3 text-center sm:flex-row sm:text-left">
                <p class="text-sm font-semibold text-slate-900">
                    {{ __('This seat map is locked while your event is live. Enable editing to make changes (may affect existing bookings).') }}
                </p>
                <form method="POST" action="{{ $unlockSeatLayoutEditingUrl }}" class="inline shrink-0">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                        onclick="return confirm(@json(__('If guests have already booked seats, changing the layout can cause conflicts or invalid assignments. Continue?')));"
                    >
                        {{ __('Enable editing') }}
                    </button>
                </form>
            </div>
        @elseif (! empty($seatPlannerConfig['readOnly']))
            <div class="flex-shrink-0 border-b border-amber-200 bg-amber-100 px-3 py-3 text-center text-sm font-semibold text-slate-900">
                {{ __('This seat layout is published and locked. No changes can be made.') }}
            </div>
        @endif

        <div id="seat-planner-react-root" class="min-h-0 flex-1"></div>
    </div>

    <style>
        .seat-planner-loader {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            background:
                radial-gradient(circle at 15% 20%, rgba(20, 184, 166, 0.14), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(14, 116, 144, 0.12), transparent 40%),
                rgba(248, 250, 252, 0.95);
            backdrop-filter: blur(3px);
            transition: opacity 220ms ease, visibility 220ms ease;
        }
        .seat-planner-loader.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        .seat-planner-loader__content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.9rem;
            width: min(26rem, calc(100vw - 2rem));
            padding: 1.5rem 1.25rem;
            border: 1px solid rgba(203, 213, 225, 0.95);
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 18px 45px -28px rgba(2, 6, 23, 0.45);
            color: #334155;
        }
        .seat-planner-loader__brand {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #0f172a;
            font-size: 0.82rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .seat-planner-loader__brand-dot {
            width: 0.58rem;
            height: 0.58rem;
            border-radius: 9999px;
            background: #0f766e;
            box-shadow: 0 0 0 4px rgba(15, 118, 110, 0.2);
        }
        .seat-planner-loader__spinner {
            width: 2.8rem;
            height: 2.8rem;
            border-radius: 9999px;
            border: 4px solid #dbe3ec;
            border-top-color: #0f766e;
            border-right-color: #14b8a6;
            animation: seat-planner-spin 0.72s linear infinite;
        }
        .seat-planner-loader__text {
            margin: 0;
            color: #0f172a;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
        }
        .seat-planner-loader__progress {
            position: relative;
            width: 100%;
            height: 0.46rem;
            border-radius: 9999px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .seat-planner-loader__percent {
            margin: -0.1rem 0 0;
            color: #0f172a;
            font-size: 1.35rem;
            line-height: 1;
            font-weight: 700;
            letter-spacing: 0.01em;
            font-variant-numeric: tabular-nums;
        }
        .seat-planner-loader__progress-bar {
            display: block;
            width: 0%;
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, #0f766e, #14b8a6, #2dd4bf);
            transition: width 180ms ease;
        }
        .seat-planner-loader__hint {
            margin: 0;
            color: #64748b;
            font-size: 0.84rem;
            text-align: center;
        }
        @keyframes seat-planner-spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
    <script>
        (function () {
            var loader = document.getElementById('seat-planner-page-loader');
            var percentEl = document.querySelector('[data-seat-loader-percent]');
            var progressEl = document.querySelector('[data-seat-loader-progress]');
            var hintEl = document.querySelector('[data-seat-loader-hint]');
            var current = 0;
            var target = 8;
            var tick = null;

            function clamp(n) {
                if (n < 0) return 0;
                if (n > 100) return 100;
                return n;
            }
            function render() {
                if (percentEl) percentEl.textContent = String(current) + '%';
                if (progressEl) progressEl.style.width = String(current) + '%';
            }
            function setTarget(value) {
                target = clamp(value);
            }
            function ensureTicker() {
                if (tick) return;
                tick = window.setInterval(function () {
                    if (current < target) {
                        current += Math.max(1, Math.ceil((target - current) / 8));
                        current = Math.min(current, target);
                        render();
                        return;
                    }
                    if (current >= 100) {
                        window.clearInterval(tick);
                        tick = null;
                    }
                }, 90);
            }
            function updateProgress(ev) {
                var detail = ev && ev.detail ? ev.detail : {};
                if (typeof detail.percent === 'number') {
                    setTarget(detail.percent);
                    ensureTicker();
                }
                if (hintEl && typeof detail.message === 'string' && detail.message.trim() !== '') {
                    hintEl.textContent = detail.message;
                }
            }
            function hideSeatPlannerLoader() {
                if (!loader) return;
                setTarget(100);
                ensureTicker();
                window.setTimeout(function () {
                    loader.classList.add('is-hidden');
                }, 220);
            }

            // Baseline progress while scripts/components boot.
            setTarget(16);
            render();
            ensureTicker();

            window.addEventListener('seat-planner:progress', updateProgress);
            window.addEventListener('seat-planner:ready', function () {
                updateProgress({ detail: { percent: 100, message: 'Ready' } });
                hideSeatPlannerLoader();
            }, { once: true });
            window.addEventListener('beforeunload', function () {
                if (tick) {
                    window.clearInterval(tick);
                    tick = null;
                }
            });
        })();
    </script>
@endsection
