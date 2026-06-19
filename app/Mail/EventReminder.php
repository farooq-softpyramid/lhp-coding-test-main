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

class EventReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Event $event,
        public EventAttendee $attendee,
        public string $window,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->window} reminder: ".$this->summary()['title'],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.events.reminder',
            with: [
                'summary' => $this->summary(),
                'window' => $this->window,
            ],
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
