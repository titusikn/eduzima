<x-mail::message>
# Application status update

Dear {{ $admission->fullName() }},

Your admission application **{{ $admission->application_number }}** at **{{ $school->name }}** has been updated.

**New status:** {{ $status->label() }}

@if($status->value === 'approved' && $admission->admission_number)
**Admission number:** {{ $admission->admission_number }}
@endif

@if($status->value === 'rejected' && $admission->rejection_reason)
**Reason:** {{ $admission->rejection_reason }}
@endif

@if($status->value === 'exam_scheduled' && $admission->entrance_exam_scheduled_at)
**Exam date:** {{ $admission->entrance_exam_scheduled_at->format('M d, Y H:i') }}
@endif

<x-mail::button :url="route('public.admission.track', $school)">
View application status
</x-mail::button>

Thanks,<br>
{{ $school->name }}
</x-mail::message>
