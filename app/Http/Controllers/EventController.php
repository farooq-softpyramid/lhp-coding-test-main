<?php

namespace App\Http\Controllers;

use App\Mail\EventAttendanceConfirmed;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Services\EventLocationResolver;
use App\Services\EventPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class EventController extends Controller
{
    public function __construct(
        private readonly EventLocationResolver $locations,
        private readonly EventPresenter $presenter,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $request->status,
                'from' => $request->input('from', '2023-01-01'),
            ],
            'statuses' => ['draft', 'published', 'cancelled', 'sold_out'],
        ]);
    }

    public function visualOne(Request $request): Response
    {
        return $this->visualPage('Events/VisualOne');
    }

    public function visualTwo(Request $request): Response
    {
        return $this->visualPage('Events/VisualTwo');
    }

    public function data(Request $request): JsonResponse
    {
        [$events, $stats] = $this->loadListing($request);

        return response()->json([
            'data' => $events->items(),
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
            'stats' => $stats,
        ]);
    }

    public function show(Event $event): Response
    {
        $event->load([
            'user',
            'attendees' => fn ($query) => $query->latest()->limit(20),
        ])->loadCount('attendees');

        return Inertia::render('Events/Show', [
            'event' => $event,
            'summary' => $this->presenter->forListing($event),
        ]);
    }

    public function visualData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'location' => ['nullable', 'string', Rule::in($this->locations->cityOptions())],
            'type' => ['nullable', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $events = Event::query()
            ->withCount('attendees')
            ->where('status', 'published')
            ->when($validated['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($this->timestampFromDate($validated['from'] ?? null, startOfDay: true), fn ($query, int $timestamp) => $query->where('created_time', '>=', $timestamp))
            ->when($this->timestampFromDate($validated['to'] ?? null, startOfDay: false), fn ($query, int $timestamp) => $query->where('created_time', '<=', $timestamp))
            ->when($this->locations->boundsForCity($validated['location'] ?? null), function ($query, array $bounds) {
                $query->whereBetween('latitude', [$bounds['min_lat'], $bounds['max_lat']])
                    ->whereBetween('longitude', [$bounds['min_lng'], $bounds['max_lng']]);
            })
            ->orderBy('created_time')
            ->paginate(24)
            ->withQueryString();

        return response()->json([
            'data' => collect($events->items())
                ->map(fn (Event $event) => $this->presenter->forListing($event))
                ->values(),
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
        ]);
    }

    public function attend(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);

        try {
            $attendee = EventAttendee::query()->firstOrCreate(
                [
                    'event_id' => $event->id,
                    'email' => strtolower($validated['email']),
                ],
                ['name' => $validated['name']],
            );

            if ($attendee->wasRecentlyCreated) {
                Mail::to($attendee->email)->queue(new EventAttendanceConfirmed($event, $attendee));
            }

            return response()->json([
                'message' => $attendee->wasRecentlyCreated
                    ? 'You are on the attendee list. Confirmation email queued.'
                    : 'You are already on the attendee list.',
                'attendees_count' => $event->attendees()->count(),
            ], $attendee->wasRecentlyCreated ? 201 : 200);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'We could not add you to the attendee list. Please try again.',
            ], 500);
        }
    }

    /**
     * @return array{0: LengthAwarePaginator, 1: array{ms: int, bytes: int}}
     */
    private function loadListing(Request $request): array
    {
        $start = microtime(true);

        $events = Event::with('user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_time')
            ->paginate(50)
            ->withQueryString();

        $stats = [
            'ms' => (int) round((microtime(true) - $start) * 1000),
            'bytes' => strlen((string) json_encode($events->items())),
        ];

        return [$events, $stats];
    }

    private function visualPage(string $component): Response
    {
        return Inertia::render($component, [
            'filters' => [
                'from' => now()->subMonth()->toDateString(),
                'to' => now()->addMonths(6)->toDateString(),
                'location' => '',
                'type' => '',
            ],
            'locations' => $this->locations->cityOptions(),
            'types' => ['concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition'],
        ]);
    }

    private function timestampFromDate(?string $date, bool $startOfDay): ?int
    {
        if (! $date) {
            return null;
        }

        $carbon = CarbonImmutable::parse($date, 'UTC');

        return ($startOfDay ? $carbon->startOfDay() : $carbon->endOfDay())->getTimestamp();
    }
}
