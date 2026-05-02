<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\SeatPlannerLayoutService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class OrderConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        $eventName = $this->order->event?->name ?? 'Your Event';
        $orderNumber = $this->order->order_number;
        $prefix = $this->order->status === 'pending_payment' ? 'Booking Pending Payment' : 'Booking Confirmed';

        return new Envelope(
            subject: "{$prefix} — {$eventName} #{$orderNumber}",
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing(['lines.seat.layout', 'lines.seat.ticketType', 'lines.attendee', 'event.setting']);

        $seatLabels = app(SeatPlannerLayoutService::class)->buyerDisplayLabelsForSeats(
            $this->order->lines->pluck('seat')->filter(),
        );

        $qrInline = $this->qrCodeInlineForEmail();
        $qrImageUrl = URL::temporarySignedRoute('checkout.email-qr', now()->addDays(30), ['order' => $this->order->id]);

        $organizerTaxId = $this->order->event?->setting?->tax_id;
        $organizerTaxId = is_string($organizerTaxId) ? trim($organizerTaxId) : '';
        $organizerTaxId = $organizerTaxId !== '' ? $organizerTaxId : null;

        return new Content(
            view: 'emails.order-confirmed',
            with: [
                'seatLabels' => $seatLabels,
                'appName' => config('app.name', 'SeatSync'),
                'qrInline' => $qrInline,
                'qrImageUrl' => $qrImageUrl,
                'organizerTaxId' => $organizerTaxId,
            ],
        );
    }

    /**
     * @return array{body: string, filename: string, mime: string}|null
     */
    private function qrCodeInlineForEmail(): ?array
    {
        if (! filled($this->order->qr_code)) {
            return null;
        }

        $builder = Builder::create()
            ->data((string) $this->order->qr_code)
            ->size(220)
            ->margin(8);

        // PngWriter requires ext-gd; many Windows PHP builds omit it and would throw here.
        if (extension_loaded('gd')) {
            $result = $builder->writer(new PngWriter)->build();

            return [
                'body' => $result->getString(),
                'filename' => 'check-in-qr.png',
                'mime' => 'image/png',
            ];
        }

        $result = $builder->writer(new SvgWriter)->build();

        return [
            'body' => $result->getString(),
            'filename' => 'check-in-qr.svg',
            'mime' => 'image/svg+xml',
        ];
    }
}
