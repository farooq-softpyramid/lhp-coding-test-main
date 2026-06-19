<x-mail::message>
# {{ $window }} reminder

Hi {{ $attendee->name }},

**{{ $summary['title'] }}** is coming up soon.

**When:** {{ $summary['starts_at']['label'] }}

**Where:** {{ $summary['location']['label'] }}

<x-mail::button :url="route('events.show', $event)">
Review details
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
