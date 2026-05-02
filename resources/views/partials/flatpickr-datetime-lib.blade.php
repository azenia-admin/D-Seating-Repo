{{-- Shared Flatpickr (calendar + 24h time). Mobiscroll full build is not on public CDNs; lite has no datepicker. --}}
@once('event-datetime-flatpickr-lib')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <style>
        .event-dt-pick { cursor: pointer; }
        .flatpickr-calendar {
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(15, 23, 42, 0.12);
        }
        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange {
            background: #0d9488;
            border-color: #0d9488;
        }
        .flatpickr-day.selected:hover,
        .flatpickr-day.startRange:hover,
        .flatpickr-day.endRange:hover {
            background: #0f766e;
            border-color: #0f766e;
        }
        .flatpickr-time input:hover,
        .flatpickr-time input:focus {
            background: rgba(13, 148, 136, 0.08);
        }
    </style>
@endonce
