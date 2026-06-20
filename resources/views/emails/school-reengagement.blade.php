<x-mail::message>
# Hello {{ $schoolName }},

{!! nl2br(e($messageBody)) !!}

<x-mail::button :url="$actionUrl">
{{ $actionLabel }}
</x-mail::button>

We are here to support your school every step of the way. Reply to this email if you need help getting started again.

Thanks,<br>
The {{ $appName }} Team
</x-mail::message>
