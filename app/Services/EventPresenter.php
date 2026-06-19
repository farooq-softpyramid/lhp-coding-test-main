<?php

namespace App\Services;

use App\Models\Event;
use Carbon\CarbonImmutable;

class EventPresenter
{
    private const IMAGE_BY_TYPE = [
        'concert' => ['concert-stage.svg', 'festival-lights.svg'],
        'conference' => ['conference-hall.svg', 'design-studio.svg'],
        'meetup' => ['city-meetup.svg', 'design-studio.svg'],
        'workshop' => ['design-studio.svg', 'conference-hall.svg'],
        'festival' => ['festival-lights.svg', 'concert-stage.svg'],
        'sports' => ['stadium-night.svg', 'city-meetup.svg'],
        'networking' => ['city-meetup.svg', 'conference-hall.svg'],
        'exhibition' => ['gallery-opening.svg', 'design-studio.svg'],
    ];

    public function __construct(private readonly EventLocationResolver $locations) {}

    /**
     * @return array<string, mixed>
     */
    public function forListing(Event $event): array
    {
        $payload = is_array($event->payload) ? $event->payload : [];
        $location = $this->locations->nearest($event->latitude, $event->longitude);
        $venue = data_get($payload, 'venue.name', 'Local venue');
        $startsAt = (int) data_get($payload, 'schedule.starts_at', $event->created_time ?? time());
        $timezone = $location['timezone'];
        $localStartsAt = CarbonImmutable::createFromTimestamp($startsAt, 'UTC')->setTimezone($timezone);

        return [
            'id' => $event->id,
            'type' => $event->type,
            'status' => $event->status,
            'title' => (string) data_get($payload, 'name', str($event->type)->headline().' Event'),
            'description' => (string) data_get($payload, 'description', 'A live event with a curated audience and local programming.'),
            'venue' => $venue,
            'location' => [
                'label' => "{$venue}, {$location['name']}, {$location['country']}",
                'city' => $location['name'],
                'country' => $location['country'],
                'timezone' => $timezone,
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
            ],
            'starts_at' => [
                'timestamp' => $startsAt,
                'iso' => $localStartsAt->toIso8601String(),
                'date' => $localStartsAt->format('M j, Y'),
                'time' => $localStartsAt->format('g:i A T'),
                'label' => $localStartsAt->format('D, M j').' at '.$localStartsAt->format('g:i A T'),
            ],
            'images' => $this->imagesFor($event),
            'price' => [
                'currency' => (string) data_get($payload, 'pricing.currency', 'USD'),
                'min' => (float) data_get($payload, 'pricing.min_price', 0),
            ],
            'attendees_count' => (int) ($event->attendees_count ?? 0),
        ];
    }

    /**
     * @return array<int, array{src: string, alt: string}>
     */
    private function imagesFor(Event $event): array
    {
        $files = self::IMAGE_BY_TYPE[$event->type] ?? ['city-meetup.svg', 'festival-lights.svg'];

        return collect($files)->map(fn (string $file, int $index) => [
            'src' => "/images/events/{$file}",
            'alt' => str($event->type)->headline().($index === 0 ? ' primary visual' : ' alternate visual'),
        ])->all();
    }
}
