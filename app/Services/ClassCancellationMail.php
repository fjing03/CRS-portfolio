<?php

namespace App\Services;

use App\Mail\ClassCancellationNotice;
use App\Models\ClassSession;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class ClassCancellationMail
{
    public function __construct(private readonly ReplacementRequestMapper $mapper) {}

    /**
     * Called after commit with the original occurrences and the approved landing projections.
     *
     * @param  list<array{session: ClassSession, week: int, requestId: int|null}>  $occurrences
     */
    public function queue(array $occurrences): void
    {
        $semesterStarts = [];
        $students = [];

        foreach ($occurrences as ['session' => $session, 'week' => $week, 'requestId' => $requestId]) {
            $semesterStart = $semesterStarts[$session->semester_id] ??= Carbon::parse(
                (string) Semester::query()->findOrFail($session->semester_id)->start_date,
            );
            $occurrenceKey = $requestId === null
                ? 'original:'.$session->id.':'.$week
                : 'replacement:'.$requestId;

            $span = [
                'week' => $week,
                'day' => $session->day_of_week,
                'start' => $session->start_time,
                'end' => $session->end_time,
            ];
            $class = [
                'module' => (string) ($session->module->module_code ?? ''),
                'type' => $session->session_type,
                'date' => $this->mapper->mailDate($span, $semesterStart),
                'time' => $this->mapper->mailTime($span),
                'venue' => (string) ($session->venue->room_code ?? '—'),
                'replacement' => $requestId !== null,
            ];

            // Landing projections already have their source cohorts set explicitly.
            $session->loadMissing('cohorts.students.user');

            foreach ($session->cohorts as $cohort) {
                foreach ($cohort->students as $student) {
                    $user = $student->user;
                    $email = trim((string) ($user->email ?? ''));

                    if ($user === null || $user->role !== 'student' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        continue;
                    }

                    $students[$user->id]['email'] = $email;
                    $students[$user->id]['classes'][$occurrenceKey] = $class;
                }
            }
        }

        foreach ($students as ['email' => $email, 'classes' => $classes]) {
            try {
                // Live delivery is a separate decision; never inherit the default SMTP mailer.
                Mail::mailer('log')->to($email)->queue(new ClassCancellationNotice(array_values($classes)));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
