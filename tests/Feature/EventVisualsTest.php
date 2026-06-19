<?php

use App\Mail\EventAttendanceConfirmed;
use App\Mail\EventReminder;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('returns visual event cards with local images and human readable locations', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => strtotime('2026-07-01 18:00:00 UTC'),
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => [
            'name' => 'Rooftop Synthwave Night',
            'description' => 'A city concert under the lights.',
            'venue' => ['name' => 'The Grand Hall'],
            'schedule' => ['starts_at' => strtotime('2026-07-01 18:00:00 UTC')],
            'pricing' => ['currency' => 'USD', 'min_price' => 20],
        ],
    ]);

    EventAttendee::factory()->for($event)->count(2)->create();

    $this->getJson(route('events.visuals.data', [
        'from' => '2026-07-01',
        'to' => '2026-07-02',
        'location' => 'New York',
    ]))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.title', 'Rooftop Synthwave Night')
        ->assertJsonPath('data.0.location.city', 'New York')
        ->assertJsonPath('data.0.images.0.src', '/images/events/concert-stage.svg')
        ->assertJsonPath('data.0.attendees_count', 2);
});

it('filters visual events by type and excludes unpublished events', function () {
    $user = User::factory()->create();

    Event::factory()->for($user)->create([
        'type' => 'workshop',
        'status' => 'published',
        'created_time' => strtotime('2026-08-10 10:00:00 UTC'),
    ]);
    Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => strtotime('2026-08-10 10:00:00 UTC'),
    ]);
    Event::factory()->for($user)->create([
        'type' => 'workshop',
        'status' => 'draft',
        'created_time' => strtotime('2026-08-10 10:00:00 UTC'),
    ]);

    $this->getJson(route('events.visuals.data', [
        'from' => '2026-08-01',
        'to' => '2026-08-31',
        'type' => 'workshop',
    ]))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.type', 'workshop');
});

it('adds attendees and queues confirmation email once per event email', function () {
    Mail::fake();

    $event = Event::factory()->create(['status' => 'published']);

    $this->postJson(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ])
        ->assertCreated()
        ->assertJsonPath('attendees_count', 1);

    $this->postJson(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ])
        ->assertOk()
        ->assertJsonPath('attendees_count', 1);

    expect(EventAttendee::query()->count())->toBe(1);
    Mail::assertQueued(EventAttendanceConfirmed::class, 1);
});

it('queues three day and twenty four hour reminders once', function () {
    Mail::fake();

    $threeDayEvent = Event::factory()->create([
        'status' => 'published',
        'created_time' => strtotime('2026-07-04 12:30:00 UTC'),
    ]);
    $oneDayEvent = Event::factory()->create([
        'status' => 'published',
        'created_time' => strtotime('2026-07-02 12:30:00 UTC'),
    ]);
    $draftEvent = Event::factory()->create([
        'status' => 'draft',
        'created_time' => strtotime('2026-07-04 12:30:00 UTC'),
    ]);

    EventAttendee::factory()->for($threeDayEvent)->create(['email' => 'three@example.com']);
    EventAttendee::factory()->for($oneDayEvent)->create(['email' => 'one@example.com']);
    EventAttendee::factory()->for($draftEvent)->create(['email' => 'draft@example.com']);

    $this->artisan('events:send-reminders', ['--now' => '2026-07-01 12:00:00'])
        ->assertSuccessful();

    Mail::assertQueued(EventReminder::class, 2);
    expect(EventAttendee::whereNotNull('reminder_3d_sent_at')->count())->toBe(1);
    expect(EventAttendee::whereNotNull('reminder_24h_sent_at')->count())->toBe(1);

    $this->artisan('events:send-reminders', ['--now' => '2026-07-01 12:00:00'])
        ->assertSuccessful();

    Mail::assertQueued(EventReminder::class, 2);
});
