<?php

namespace App\Mail;

use App\Enums\EmailTemplateType;
use App\Models\Booking;
use App\Models\EmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    protected ?EmailTemplate $template = null;

    protected array $parsedContent = [];

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Booking $booking,
        public string $locale = 'en'
    ) {
        $this->loadTemplate();
    }

    protected function loadTemplate(): void
    {
        $organizer = $this->booking->eventType->user;
        $this->template = $organizer->getEmailTemplate(EmailTemplateType::BOOKING_CONFIRMATION);

        if (! $this->template->is_active) {
            return;
        }

        $eventType = $this->booking->eventType;
        $startAt = $this->booking->start_at->setTimezone($this->booking->guest_timezone ?? 'UTC');

        $variables = [
            '{guest_name}' => $this->booking->customer_name,
            '{guest_email}' => $this->booking->customer_email,
            '{event_title}' => $eventType->title,
            '{date}' => $startAt->translatedFormat('l j F Y'),
            '{time}' => $startAt->format('H:i'),
            '{duration}' => $eventType->duration,
            '{organizer_name}' => $organizer->name,
            '{meeting_link}' => $this->booking->meeting_link ?? $eventType->meeting_url ?? '',
            '{meeting_instructions}' => $eventType->meeting_instructions ?? '',
            '{cancel_link}' => $this->booking->cancellation_token
                ? url('/booking/cancel/'.$this->booking->cancellation_token)
                : '',
            '{booking_link}' => url('/'.$eventType->slug),
            '{bookings_link}' => url('/app/bookings'),
            '{guest_fields}' => $this->formatGuestFields(),
        ];

        $this->parsedContent = $this->template->parse($variables);
    }

    protected function formatGuestFields(): string
    {
        $customFields = $this->booking->custom_fields ?? [];
        if (empty($customFields)) {
            return '';
        }

        $lines = [];
        foreach ($customFields as $key => $value) {
            $lines[] = "**{$key}:** {$value}";
        }

        return implode("\n", $lines);
    }

    /**
     * Determine if the message should be sent.
     */
    public function shouldSend($notifiable): bool
    {
        return $this->template && $this->template->is_active;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->parsedContent['subject'] ?? __('app.email_confirmation_subject', [
                'event' => $this->booking->eventType->title,
            ], $this->locale),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.booking.template',
            with: [
                'body' => $this->parsedContent['body'] ?? '',
                'booking' => $this->booking,
                'locale' => $this->locale,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
