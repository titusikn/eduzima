<x-mail::message>
# Application received

Dear {{ $admission->fullName() }},

Thank you for applying to **{{ $school->name }}**.

**Application number:** {{ $admission->application_number }}  
**Class applied:** {{ $admission->schoolClass?->name ?? '—' }}  
**Submitted:** {{ $admission->submitted_at?->format('M d, Y H:i') ?? now()->format('M d, Y H:i') }}

You can track your application status using your application number and email on our admission portal.

<x-mail::button :url="route('public.admission.track', $school)">
Track application
</x-mail::button>

Thanks,<br>
{{ $school->name }}
</x-mail::message>
