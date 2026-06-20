<x-mail::message>
@if($recipientName)
# Hello {{ $recipientName }},
@else
# Hello,
@endif

{!! nl2br(e($body)) !!}

<x-mail::subcopy>
This message was sent by the {{ config('app.name') }} platform administration team.
</x-mail::subcopy>
</x-mail::message>
