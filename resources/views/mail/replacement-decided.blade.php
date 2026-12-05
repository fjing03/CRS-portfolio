Your replacement request [CRS#{{ $requestId }}] was {{ $decision }} — {{ $moduleCode }}

Decision by:   {{ $decidedBy }}
Requested slot:  {{ $replacementSchedule }} @ {{ $replacementVenue }}
@if($reason)
Reason (rejected): {{ $reason }}
@endif
{{ $decision === 'approved' ? 'Your requested class is now on the timetable at its new slot.' : 'You may submit a new request for that occurrence.' }}
