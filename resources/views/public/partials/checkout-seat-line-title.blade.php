{{--
  Seat line title for checkout: category · buyer-facing seat title (snapshot from map) or category · row · seat.
  Expects: $line (OrderLine with seat), $seatLabels (array id => string)
--}}
@php
    $seat = $line->seat;
    $snapshot = trim((string) ($line->seat_title_snapshot ?? ''));
    $category = $seat?->ticketType?->name;
    $lbl = $seat ? trim((string) ($seatLabels[$seat->id] ?? '')) : '';
    $styleCompact = false;
    try {
        $ev = $line->order?->event ?? $line->order?->event()->first();
        $styleCompact = (string) ($ev?->setting?->seat_label_style ?? '') === 'compact';
    } catch (\Throwable $e) {
        $styleCompact = false;
    }
    $rowPart = null;
    $seatPart = null;

    $split = function (string $s): array {
        $s = trim($s);
        if ($s === '') return [null, null];
        if (str_contains($s, '·')) {
            $parts = array_map('trim', explode('·', $s, 2));
            return [$parts[0] ?? null, $parts[1] ?? null];
        }
        if (preg_match('/^(.+?)\.\s*(.+)$/', $s, $m)) {
            return [trim((string) $m[1]), trim((string) $m[2])];
        }
        return [null, $s];
    };

    if ($snapshot === '' && $lbl !== '') {
        [$rowPart, $seatPart] = $split($lbl);
    } elseif ($snapshot === '' && $lbl !== '' && preg_match('/^Seat\s+(.+)$/i', $lbl, $m)) {
        $seatPart = trim((string) ($m[1] ?? ''));
    } elseif ($snapshot === '' && $lbl !== '') {
        $seatPart = $lbl;
    } elseif ($snapshot === '' && $seat) {
        $sn = trim((string) ($seat->seat_number ?? ''));
        if ($sn !== '') {
            $seatPart = $sn;
        } else {
            $ref = (string) ($seat->seat_ref ?? '');
            if (preg_match('/-(\d+)$/', $ref, $m)) {
                $seatPart = (string) ((int) $m[1] + 1);
            }
        }
    }
@endphp
@if ($snapshot !== '')
    @if ($category)
        <span class="font-semibold text-app-ink">{{ $category }}</span>
        <span class="text-app-muted"> · </span>
    @endif
    <span class="text-app-ink">{{ $snapshot }}</span>
@else
    @if ($category)
        <span class="font-semibold text-app-ink">{{ $category }}</span>
    @endif
    @php
        $rowPartTxt = $rowPart ? trim((string) $rowPart) : '';
        $seatPartTxt = $seatPart ? trim((string) $seatPart) : '';
        $alphaCompact = $rowPartTxt !== '' && preg_match('/^[A-Z]+$/', $rowPartTxt) === 1;
        $seatNum = null;
        if ($seatPartTxt !== '') {
            if (preg_match('/^\d+$/', $seatPartTxt) === 1) {
                $seatNum = $seatPartTxt;
            } elseif (preg_match('/^Seat\s+(\d+)$/i', $seatPartTxt, $m) === 1) {
                $seatNum = (string) $m[1];
            }
        }
    @endphp

    @if ($alphaCompact && $seatNum)
        @if ($category)<span class="text-app-muted"> · </span>@endif
        <span class="text-app-ink">{{ $rowPartTxt }}.{{ $seatNum }}</span>
    @else
        @if ($rowPart)
            @if ($category)<span class="text-app-muted"> · </span>@endif
            <span class="text-app-ink">Row {{ $rowPart }}</span>
        @endif
        @if ($seatPart)
            @if ($category || $rowPart)<span class="text-app-muted"> · </span>@endif
            <span class="text-app-ink">Seat {{ $seatPart }}</span>
        @elseif ($seat && ! $category && ! $rowPart)
            <span class="text-app-ink">{{ $seat->seat_ref }}</span>
        @endif
    @endif
@endif
