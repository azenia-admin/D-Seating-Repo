@extends('layouts.organizer')

@section('title', 'Scan QR Check-in')
@section('page_title', 'Scan QR Check-in')

@section('page_actions_before_back')
    <a href="{{ $manualCheckinUrl }}" class="btn-secondary">Manual check-in</a>
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="reg-card">
                <div class="max-w-3xl space-y-4">
                    <p class="text-sm text-slate-600">
                        Allow camera access and point at attendee QR. Check-in happens automatically.
                    </p>

                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        <div id="qr-reader" class="overflow-hidden rounded-lg"></div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                        <div>
                            <label for="scan-qr-value" class="mb-1 block text-xs font-semibold text-slate-700">Scanned code</label>
                            <input
                                id="scan-qr-value"
                                type="text"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                placeholder="Scan result will appear here"
                                autocomplete="off"
                            />
                        </div>
                        <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                            Auto check-in enabled
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button id="scan-resume" type="button" class="reg-btn reg-btn-outline">Resume scanner</button>
                        <button id="scan-stop" type="button" class="reg-btn reg-btn-secondary">Stop camera</button>
                    </div>

                    <p id="scan-error" class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700"></p>
                </div>
            </div>
        </div>
    </div>

    <div id="scan-success-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/45 p-4">
        <div class="w-full max-w-sm rounded-xl border border-emerald-200 bg-white p-4 shadow-xl">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Checked in</p>
            <h3 id="scan-modal-name" class="mt-1 text-base font-semibold text-slate-900">Attendee</h3>
            <p id="scan-modal-order" class="mt-1 text-sm text-slate-600"></p>
            <p id="scan-modal-ticket" class="mt-1 text-sm text-slate-600"></p>
            <p id="scan-modal-seat" class="mt-1 text-sm text-slate-600"></p>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        (function () {
            'use strict';

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const checkinUrl = @json($checkinUrl);
            const qrInput = document.getElementById('scan-qr-value');
            const resumeBtn = document.getElementById('scan-resume');
            const stopBtn = document.getElementById('scan-stop');
            const errEl = document.getElementById('scan-error');
            const successModal = document.getElementById('scan-success-modal');
            const modalName = document.getElementById('scan-modal-name');
            const modalOrder = document.getElementById('scan-modal-order');
            const modalTicket = document.getElementById('scan-modal-ticket');
            const modalSeat = document.getElementById('scan-modal-seat');

            let scanner = null;
            let scannerRunning = false;
            let lastScan = '';
            let scanInFlight = false;

            const setError = (message) => {
                if (!errEl) return;
                if (!message) {
                    errEl.textContent = '';
                    errEl.classList.add('hidden');
                    return;
                }
                errEl.textContent = message;
                errEl.classList.remove('hidden');
            };

            const stopScanner = async () => {
                if (!scanner || !scannerRunning) return;
                try {
                    await scanner.stop();
                } catch (_) {
                    // no-op
                }
                scannerRunning = false;
            };

            const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

            const showSuccessModal = async (data) => {
                if (!successModal) return;
                const attendee = data?.attendee || {};
                if (modalName) {
                    modalName.textContent = attendee?.name || 'Attendee checked in';
                }
                if (modalOrder) {
                    const orderNum = data?.order_number ? `Order #${data.order_number}` : 'Order updated';
                    modalOrder.textContent = orderNum;
                }
                if (modalTicket) {
                    modalTicket.textContent = attendee?.ticket ? `Ticket: ${attendee.ticket}` : '';
                }
                if (modalSeat) {
                    modalSeat.textContent = attendee?.seat ? `Seat: ${attendee.seat}` : '';
                }
                successModal.classList.remove('hidden');
                successModal.classList.add('flex');
                await sleep(2000);
                successModal.classList.add('hidden');
                successModal.classList.remove('flex');
            };

            const processQrCheckin = async (qr) => {
                if (scanInFlight) return;
                scanInFlight = true;
                setError('');

                try {
                    const fd = new FormData();
                    fd.append('_token', csrf);
                    fd.append('qr', qr);
                    fd.append('qty', '1');

                    const res = await fetch(checkinUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        const msg = data?.message || 'Check-in failed.';
                        setError(msg);
                        window.showToast?.(msg, 'error');
                        await sleep(1100);
                        lastScan = '';
                        await startScanner();
                        return;
                    }

                    window.showToast?.(data?.message || 'Checked in.', 'success');
                    await showSuccessModal(data);
                    if (qrInput) qrInput.value = '';
                    lastScan = '';
                    await startScanner();
                } catch (_) {
                    setError('Network error. Please try again.');
                    window.showToast?.('Network error.', 'error');
                    await sleep(1100);
                    lastScan = '';
                    await startScanner();
                } finally {
                    scanInFlight = false;
                }
            };

            const startScanner = async () => {
                setError('');
                if (typeof Html5Qrcode === 'undefined') {
                    setError('Scanner library failed to load. Please refresh and try again.');
                    return;
                }

                if (!scanner) {
                    scanner = new Html5Qrcode('qr-reader');
                }
                if (scannerRunning) return;

                try {
                    await scanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 280, height: 280 } },
                        async (decodedText) => {
                            const code = String(decodedText || '').trim();
                            if (!code || code === lastScan) return;
                            lastScan = code;
                            if (qrInput) qrInput.value = code;
                            await stopScanner();
                            await processQrCheckin(code);
                        }
                    );
                    scannerRunning = true;
                } catch (err) {
                    setError('Could not open camera. Allow permission and use HTTPS on production.');
                }
            };

            resumeBtn?.addEventListener('click', () => {
                lastScan = '';
                void startScanner();
            });
            stopBtn?.addEventListener('click', () => void stopScanner());

            window.addEventListener('beforeunload', () => {
                void stopScanner();
            });

            void startScanner();
        })();
    </script>
@endpush

