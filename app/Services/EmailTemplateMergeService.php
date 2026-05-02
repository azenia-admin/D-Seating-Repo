<?php

namespace App\Services;

use App\Models\Attendee;
use App\Models\Order;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class EmailTemplateMergeService
{
    /**
     * Replace {{placeholders}} in HTML; values are escaped for safe interpolation.
     */
    public function merge(string $content, Order $order, ?Attendee $attendee = null): string
    {
        $plain = $this->rawPlaceholderMap($order, $attendee);
        $escaped = [];
        foreach ($plain as $key => $value) {
            // Pre-built HTML fragments (URLs and text are already escaped in the builder).
            $escaped[$key] = in_array($key, ['{{order_virtual_join_links_html}}', '{{attendee_virtual_link_html}}'], true)
                ? $value
                : e($value);
        }

        return str_replace(array_keys($plain), $escaped, $content);
    }

    /**
     * Replace {{placeholders}} in subject lines (plain text, no HTML entities).
     */
    public function mergeSubject(string $subject, Order $order, ?Attendee $attendee = null): string
    {
        $plain = $this->rawPlaceholderMap($order, $attendee);
        unset($plain['{{order_virtual_join_links_html}}'], $plain['{{attendee_virtual_link_html}}']);

        return str_replace(array_keys($plain), array_values($plain), $subject);
    }

    public function renderWrappedHtml(string $rawBodyHtml, Order $order, ?Attendee $attendee, string $preheader): string
    {
        $merged = $this->merge($rawBodyHtml, $order, $attendee);
        $merged = $this->appendMissingAttendeeVirtualJoinHtml($merged, $attendee);
        $inner = $this->sanitizeEmailHtml($merged);

        return View::make('emails.templated-shell', [
            'innerHtml' => $inner,
            'appName' => config('app.name', 'SeatSync'),
            'preheader' => $preheader,
            'title' => $preheader,
        ])->render();
    }

    public function sanitizeEmailHtml(string $html): string
    {
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? '';
        $html = preg_replace('#\son\w+\s*=#i', ' data-removed=', $html) ?? '';

        return $html;
    }

    /**
     * @return array<string, string>
     */
    private function rawPlaceholderMap(Order $order, ?Attendee $attendee = null): array
    {
        $order->loadMissing(['event', 'buyer', 'lines.ticketType']);

        $due = max(0, (int) $order->total_cents - (int) $order->amount_paid_cents);

        $ticketName = '';
        if ($attendee !== null) {
            $attendee->loadMissing(['orderLines' => fn ($q) => $q->where('status', 'active')->with('ticketType')]);
            $line = $attendee->orderLines->first();
            $ticketName = (string) ($line?->ticketType?->name ?? '');
        }

        $order->loadMissing(['lines.attendee']);

        $attendeeVirtualUrl = trim((string) ($attendee?->virtual_link ?? ''));
        $attendeeVirtualLinkHtml = '';
        if ($attendeeVirtualUrl !== '') {
            $attendeeVirtualLinkHtml = '<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">'
                .'<strong>Join online</strong> — '
                .'<a href="'.e($attendeeVirtualUrl).'" style="color:#0d9488;font-weight:600;">'.e($attendeeVirtualUrl).'</a>'
                .'</p>';
        }

        $orderVirtualLinksHtml = $this->buildOrderVirtualJoinLinksHtml($order);

        return [
            '{{event_name}}' => (string) ($order->event?->name ?? 'Event'),
            '{{order_number}}' => (string) $order->order_number,
            '{{buyer_first_name}}' => trim((string) ($order->buyer?->first_name ?? '')),
            '{{buyer_email}}' => trim((string) ($order->buyer?->email ?? '')),
            '{{confirmation_url}}' => route('checkout.confirmation', $order->id),
            '{{order_status_label}}' => Str::headline((string) $order->status),
            '{{balance_due}}' => $this->money($due),
            '{{order_total}}' => $this->money((int) $order->total_cents),
            '{{attendee_first_name}}' => trim((string) ($attendee?->first_name ?? '')),
            '{{attendee_last_name}}' => trim((string) ($attendee?->last_name ?? '')),
            '{{ticket_type_name}}' => $ticketName,
            '{{virtual_join_link}}' => $attendeeVirtualUrl,
            '{{attendee_virtual_link_html}}' => $attendeeVirtualLinkHtml,
            '{{order_virtual_join_links}}' => $this->buildOrderVirtualJoinLinksPlain($order),
            '{{order_virtual_join_links_html}}' => $orderVirtualLinksHtml,
        ];
    }

    /**
     * Plain-text summary of virtual join URLs on the order (for buyer templates).
     */
    private function buildOrderVirtualJoinLinksPlain(Order $order): string
    {
        $lines = [];
        foreach ($order->lines->where('status', 'active') as $line) {
            $att = $line->attendee;
            if (! $att || ! $att->isVirtual()) {
                continue;
            }
            $url = trim((string) ($att->virtual_link ?? ''));
            if ($url === '') {
                continue;
            }
            $label = trim((string) ($line->ticket_name_snapshot ?? ''));
            if ($label === '') {
                $label = 'Online ticket';
            }
            $lines[] = $label.' — '.$url;
        }

        return implode("\n", $lines);
    }

    /**
     * HTML block listing virtual join links (buyer confirmation); empty string if none.
     */
    private function buildOrderVirtualJoinLinksHtml(Order $order): string
    {
        $blocks = [];
        foreach ($order->lines->where('status', 'active') as $line) {
            $att = $line->attendee;
            if (! $att || ! $att->isVirtual()) {
                continue;
            }
            $url = trim((string) ($att->virtual_link ?? ''));
            if ($url === '') {
                continue;
            }
            $label = trim((string) ($line->ticket_name_snapshot ?? ''));
            if ($label === '') {
                $label = 'Online ticket';
            }
            $holder = trim(trim((string) ($att->first_name ?? '')).' '.trim((string) ($att->last_name ?? '')));
            $who = $holder !== '' ? ' · '.e($holder) : '';
            $blocks[] =
                '<p style="margin:0 0 10px;font-size:15px;line-height:1.55;color:#111827;">'
                .'<strong>'.e($label).'</strong>'.$who.'<br>'
                .'<a href="'.e($url).'" style="color:#0d9488;font-weight:600;">'.e($url).'</a>'
                .'</p>';
        }

        return implode('', $blocks);
    }

    /**
     * Older provisioned attendee-ticket templates may omit {{attendee_virtual_link_html}}.
     * If this attendee is virtual with a link but the URL does not appear in the merged HTML, append the standard block.
     */
    private function appendMissingAttendeeVirtualJoinHtml(string $html, ?Attendee $attendee): string
    {
        if ($attendee === null || ! $attendee->isVirtual() || ! $attendee->hasVirtualLink()) {
            return $html;
        }

        $url = trim((string) $attendee->virtual_link);
        if ($url === '') {
            return $html;
        }

        if (str_contains($html, $url)) {
            return $html;
        }

        $fragment =
            '<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">'
            .'<strong>Join online</strong> — '
            .'<a href="'.e($url).'" style="color:#0d9488;font-weight:600;">'.e($url).'</a>'
            .'</p>';

        return $html.$fragment;
    }

    private function money(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
