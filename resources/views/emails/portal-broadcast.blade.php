<x-mail::message>
@if($recipientName)
# Hello {{ $recipientName }},
@else
# Hello,
@endif

{!! nl2br(e($body)) !!}

@if($actionUrl)
<x-mail::button :url="$actionUrl">
Open in {{ $portalName }}
</x-mail::button>
@endif

<x-mail::subcopy>
This message was sent by the {{ $portalName }} administration team. You received it because you have a registered account on the learning portal.
</x-mail::subcopy>
</x-mail::message>
