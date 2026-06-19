<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventAttendee;
use App\Services\EventPresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventAttendanceConfirmed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Event $event,
        public EventAttendee $attendee,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You are on the list for '.$this->summary()['title'],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.events.attendance-confirmed',
            with: ['summary' => $this->summary()],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(): array
    {
        return app(EventPresenter::class)->forListing($this->event);
    }
}
