<x-mail::message>
@if($recipientName)
# Hello {{ $recipientName }},
@else
# Hello,
@endif

{!! nl2br(e($announcement->body)) !!}

@if($announcement->type->value === 'event' && $announcement->event_starts_at)
**When:** {{ $announcement->event_starts_at->format('l, M j, Y g:i A') }}

@if($announcement->event_location)
**Where:** {{ $announcement->event_location }}
@endif
@endif

<x-mail::subcopy>
This message was sent by your school administration team via {{ config('app.name') }}.
</x-mail::subcopy>
</x-mail::message>
