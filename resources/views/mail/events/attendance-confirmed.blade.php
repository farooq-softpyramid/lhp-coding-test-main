<x-mail::message>
# You're on the list

Hi {{ $attendee->name }},

Your spot for **{{ $summary['title'] }}** is confirmed.

**When:** {{ $summary['starts_at']['label'] }}

**Where:** {{ $summary['location']['label'] }}

<x-mail::button :url="route('events.show', $event)">
View event
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
