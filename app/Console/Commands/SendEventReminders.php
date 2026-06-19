<?php

namespace App\Console\Commands;

use App\Mail\EventReminder;
use App\Models\EventAttendee;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders {--now= : Override the current time for testing}';

    protected $description = 'Send attendee reminders 3 days and 24 hours before published events.';

    public function handle(): int
    {
        $now = $this->option('now')
            ? CarbonImmutable::parse((string) $this->option('now'), 'UTC')
            : CarbonImmutable::now('UTC');

        $sent = $this->sendWindow($now, days: 3, column: 'reminder_3d_sent_at', label: '3 day');
        $sent += $this->sendWindow($now, days: 1, column: 'reminder_24h_sent_at', label: '24 hour');

        $this->info("Queued {$sent} event reminders.");

        return self::SUCCESS;
    }

    private function sendWindow(CarbonImmutable $now, int $days, string $column, string $label): int
    {
        $from = $now->addDays($days)->getTimestamp();
        $to = $now->addDays($days)->addHour()->getTimestamp();
        $sent = 0;

        EventAttendee::query()
            ->whereNull($column)
            ->whereHas('event', fn ($query) => $query
                ->where('status', 'published')
                ->whereBetween('created_time', [$from, $to]))
            ->with('event')
            ->chunkById(100, function ($attendees) use ($column, $label, &$sent) {
                foreach ($attendees as $attendee) {
                    Mail::to($attendee->email)->queue(new EventReminder($attendee->event, $attendee, $label));

                    $attendee->forceFill([$column => now()])->save();
                    $sent++;
                }
            });

        return $sent;
    }
}
