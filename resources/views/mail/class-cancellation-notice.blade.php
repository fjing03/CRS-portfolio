The following {{ count($classes) === 1 ? 'class has' : 'classes have' }} been cancelled:
@foreach ($classes as $class)

{{ $class['module'] }} ({{ $class['type'] }}) — {{ $class['replacement'] ? 'Approved replacement' : 'Original class' }}
Date: {{ $class['date'] }}
Time: {{ $class['time'] }}
Venue: {{ $class['venue'] }}
@endforeach

Check My Timetable for the latest schedule.
