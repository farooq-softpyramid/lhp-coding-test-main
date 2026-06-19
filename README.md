# LHP Event Discovery Challenge

A production-minded Laravel, Inertia, and Vue implementation of two event-discovery experiences. The work is organized as small, focused commits and keeps the existing starter-kit conventions intact.

## What is included

- Two event browsing experiences:
  - **Visual 1**: image-led cards for fast discovery.
  - **Visual 2**: a chronological agenda grouped by date with city navigation.
- Shared filtering for date range, city, and event type.
- Event detail pages with locally hosted event imagery and attendee summaries.
- Event registration backed by a dedicated attendee table and duplicate protection per event/email pair.
- Queued confirmation emails and an idempotent hourly reminder command for the three-day and one-day windows before an event.
- Query indexes for the primary browsing paths: status/date, type/date, and event coordinates.
- Feature coverage for visual data filtering, attendance registration, and reminder delivery.

## Design and architecture

The seeded data contains event coordinates rather than presentation-ready location fields. `EventLocationResolver` resolves each event to its nearest supported city, including a timezone and map bounds for filtering. `EventPresenter` derives display-ready event data and selects deterministic local images by event type. This avoids inserting presentation data for every row in a potentially very large seed set.

The visual pages consume one JSON endpoint, `GET /events/visuals/data`, so the filtering rules and event presentation stay consistent. The controller owns HTTP concerns; location and presentation rules live in small services; attendee persistence and mail remain conventional Laravel models, migrations, mailables, queues, and scheduled commands.

## Routes

| Route | Purpose |
| --- | --- |
| `/events-visual-1` | Image-led event browsing experience |
| `/events-visual-2` | Chronological agenda experience |
| `/events/visuals/data` | Shared filtered visual-event data endpoint |
| `/events/{event}` | Event detail page |
| `POST /events/{event}/attendees` | Event registration endpoint |

## Local setup

Requirements: PHP 8.3+, Composer, and Node 20.19+ (Node 24 is used in this workspace).

```bash
cd lhp-coding-test-main

# Optional: use the project-local Node runtime created for this workspace.
. bin/use-local-node

# Use Homebrew PHP 8.3 on this machine.
export PATH=/usr/local/opt/php@8.3/bin:$PATH

COMPOSER_CACHE_DIR=.composer-cache composer install
npm install

cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan wayfinder:generate --with-form

# The original seeder supports 1.25m rows. Use a smaller number locally.
SEED_ROWS=200 php artisan migrate:fresh --seed
```

Build assets and run the application:

```bash
PATH=.local/node/bin:/usr/local/opt/php@8.3/bin:$PATH npm run build
php artisan serve
```

Visit `http://127.0.0.1:8000/events-visual-1` or `http://127.0.0.1:8000/events-visual-2`.

For iterative frontend work, run `npm run dev` in a second terminal instead of building assets.

## Background work

The reminder command is scheduled hourly in `routes/console.php`:

```bash
php artisan events:send-reminders
```

Run `php artisan schedule:work` locally, or configure the usual Laravel scheduler entry in production. A queue worker is also needed to deliver confirmation and reminder emails:

```bash
php artisan queue:work
```

The default local mailer is `log`, so email output is written to the Laravel log rather than sent externally.

## Verification

```bash
php artisan test --compact
PATH=.local/node/bin:/usr/local/opt/php@8.3/bin:$PATH npm run build
```

Completed in this workspace:

- `46` passing tests
- `198` assertions
- successful production Vite build

## AI-assisted workflow

AI was used as an implementation and review accelerator, not as a substitute for engineering judgment. The work was broken into bounded backend, frontend, and verification tasks; generated suggestions were checked against the repository's existing Laravel and Inertia patterns; and implementation choices were validated with focused feature tests, the full test suite, and a production build.

The resulting commits separate schema and background-work changes, API and filtering changes, UI work, documentation, and local developer tooling so each review step remains understandable.

## Walkthrough

A short walkthrough should demonstrate the two visual routes, change the filters, register for an event, then briefly show the attendee migration, reminder command, focused feature tests, and commit history.
