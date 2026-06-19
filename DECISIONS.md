# Event Visuals Decisions

## Implementation approach

The challenge dataset can be very large, so the solution keeps per-event writes focused on data that must be user-generated. Attendees are stored in `event_attendees`; presentation fields such as local image choices, readable location labels, and timezone-aware display strings are derived through small service classes.

## Images

Events receive two local images through `EventPresenter`, selected deterministically from the event type. The assets live in `public/images/events`, so there are no external image dependencies and the approach works for the full seeded dataset without inserting millions of image rows.

## Locations and timezones

Seeded events only include latitude and longitude. `EventLocationResolver` maps coordinates to the nearest known city and returns a city, country, and timezone. The visual endpoint can filter by location using a bounding box around the selected city, and `EventPresenter` renders event times in the resolved event timezone.

## Filtering and indexes

The visual endpoint filters published events by date range, city, and type. Additional indexes support the expected browsing paths: status/date, type/date, and latitude/longitude.

## Attendees and email

Attendance is handled through a unique `event_id + email` attendee record, so repeated submissions do not duplicate people on the list. New attendees queue an `EventAttendanceConfirmed` mailable. The event detail page shows the latest attendees, and both visual pages allow registration directly from the browsing experience.

## Reminders

`events:send-reminders` sends queued reminder mail for the 3-day and 24-hour windows before published events. It marks each reminder timestamp after queueing so the command can run hourly without resending the same reminder.

## Frontend

Visual 1 is an image-led card grid for fast browsing. Visual 2 is a chronological agenda grouped by event date with active-city navigation. Both use Tailwind styling, local images, light hover/transition animation, and the same JSON endpoint so behavior stays consistent.

## Verification notes

The project was verified with Homebrew PHP 8.3.30 and a project-local Node 24.14.0 runtime. The full Pest suite passes with 46 tests and 198 assertions. A production Vite build also completes successfully.
