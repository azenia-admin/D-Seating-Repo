<?php

namespace App\Mail;

use App\Models\Attendee;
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

class AttendeeTicketIssued extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public Attendee $attendee) {}

    public function envelope(): Envelope
    {
        $eventName = $this->order->event?->name ?? 'Your Event';

        return new Envelope(
            subject: "Your Ticket QR Code — {$eventName}",
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing('event');
        $this->attendee->loadMissing(['seat.layout', 'orderLines.ticketType']);

        $seatLabels = app(SeatPlannerLayoutService::class)->buyerDisplayLabelsForSeats(
            collect([$this->attendee->seat])->filter(),
        );
        $line = $this->attendee->orderLines->firstWhere('status', 'active') ?? $this->attendee->orderLines->first();
        $qrInline = $this->qrCodeInlineForEmail();
        $qrImageUrl = URL::temporarySignedRoute('checkout.email-qr', now()->addDays(30), ['order' => $this->order->id]);

        return new Content(
            view: 'emails.attendee-ticket-issued',
            with: [
                'appName' => config('app.name', 'SeatSync'),
                'line' => $line,
                'seatLabels' => $seatLabels,
                'qrInline' => $qrInline,
                'qrImageUrl' => $qrImageUrl,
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

        if (extension_loaded('gd')) {
            $result = $builder->writer(new PngWriter())->build();

            return [
                'body' => $result->getString(),
                'filename' => 'ticket-qr.png',
                'mime' => 'image/png',
            ];
        }

        $result = $builder->writer(new SvgWriter())->build();

        return [
            'body' => $result->getString(),
            'filename' => 'ticket-qr.svg',
            'mime' => 'image/svg+xml',
        ];
    }
}

