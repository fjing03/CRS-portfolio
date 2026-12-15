<?php

namespace App\Support\Notifications;

use App\Models\ClassSession;
use App\Models\Notification;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Write one in-app notification per recipient after the action commits.
 * The tile type controls its appearance; the recipient role controls the link.
 * Student links must point to their own timetable, not the staff cohort view.
 */
final class NotificationEmitter
{
    private const DAY_ABBRS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    /**
     * Notify all Programme Leaders. Give other proposers a separate confirmation
     * because they do not receive the approval queue notice.
     *
     * @param  Collection<int, User>  $pls
     */
    public function requestSubmitted(User $proposer, Collection $pls, string $moduleCode, string $moduleType, int $requestId, int $week): void
    {
        $this->commit(function () use ($proposer, $pls, $moduleCode, $moduleType, $requestId, $week): void {
            foreach ($pls as $pl) {
                $this->write(
                    $pl,
                    'pl',
                    'submitted',
                    'New replacement request',
                    $moduleCode.' ('.$moduleType.') · W'.$week.' · submitted by '.$proposer->name,
                    '/request-approval-ui',
                    $requestId,
                    null,
                    $week,
                );
            }

            if ($proposer->lecturer?->is_pl !== true) {
                $this->write(
                    $proposer,
                    'lecturer',
                    'update',
                    'Replacement request submitted',
                    $moduleCode.' ('.$moduleType.') · W'.$week.' · awaiting PL approval',
                    '/my-request-history-ui',
                    $requestId,
                    null,
                    $week,
                );
            }
        });
    }

    public function requestDecided(User $proposer, string $decision, string $moduleCode, string $moduleType, int $requestId, int $week, string $deciderName, ?string $reason = null): void
    {
        $this->commit(function () use ($proposer, $decision, $moduleCode, $moduleType, $requestId, $week, $deciderName, $reason): void {
            $decision === 'approved'
                ? $body = $moduleCode.' ('.$moduleType.') · W'.$week.' · approved by '.$deciderName
                : $body = $moduleCode.' ('.$moduleType.') · W'.$week.' · rejected by '.$deciderName.($reason !== null ? ' · '.$reason : '');
            $this->write(
                $proposer,
                'lecturer',
                $decision,
                $decision === 'approved' ? 'Replacement approved' : 'Replacement rejected',
                $body,
                '/my-request-history-ui',
                $requestId,
                null,
                $week,
            );
        });
    }

    /**
     * Send the class owner one timetable notice with the class and request IDs.
     * Calling this from the cohort loop would duplicate the notice.
     */
    public function replacementConfirmed(User $owner, ClassSession $session, int $requestId, int $week, string $deciderName): void
    {
        $this->commit(function () use ($owner, $session, $requestId, $week, $deciderName): void {
            $this->write(
                $owner,
                'lecturer',
                'approved',
                'Replacement class updated',
                $this->classFact($session, $week).' · approved by '.$deciderName.' · your timetable is updated',
                '/my-replacements',
                $requestId,
                (int) $session->id,
                $week,
            );
        });
    }

    /** @param  Collection<int, Student>  $students */
    public function approvalNotice(ClassSession $session, Collection $students, int $requestId, int $week): void
    {
        $this->commit(function () use ($session, $students, $requestId, $week): void {
            foreach ($students as $student) {
                $user = $student->user;
                if ($user === null) {
                    continue;
                }
                $this->write(
                    $user,
                    'student',
                    'approved',
                    'Replacement class updated',
                    $this->classFact($session, $week).' · your timetable is updated',
                    // Open the affected week rather than the current week.
                    '/student-my-timetable-ui?week='.(int) $week,
                    $requestId,
                    (int) $session->id,
                    $week,
                );
            }
        });
    }

    /**
     * Notify the class lecturer and cohort students of a cancellation. The notice
     * does not include private cancellation reasons.
     *
     * For an approved replacement, pass its request ID and week, and an unsaved
     * session with the actual day, time, and venue. Load the module, venue, and
     * cohorts before calling. A copied session ID could point at the original
     * class, so use the request ID to identify the cancelled replacement.
     */
    public function classCancelled(User $actor, ClassSession $session, int $weekNumber, ?int $requestId = null): void
    {
        $this->commit(function () use ($actor, $session, $weekNumber, $requestId): void {
            $title = 'Scheduled class cancelled';
            $body = $this->classFact($session, $weekNumber, $requestId !== null).' · cancelled';
            // An unsaved replacement projection has no session ID of its own.
            $sessionId = $requestId !== null ? null : (int) $session->id;

            $this->write($actor, 'lecturer', 'update', $title, $body, '/my-replacements', $requestId, $sessionId, $weekNumber);

            foreach ($session->cohorts as $cohort) {
                foreach ($cohort->students()->with('user')->get() as $student) {
                    $user = $student->user;
                    if ($user === null) {
                        continue;
                    }
                    $this->write($user, 'student', 'update', $title, $body, '/student-my-timetable-ui?week='.(int) $weekNumber, $requestId, $sessionId, $weekNumber);
                }
            }
        });
    }

    /**
     * Send reminders to Programme Leaders. An unread reminder for the same
     * request suppresses another one; a read reminder does not.
     *
     * @param  Collection<int, User>  $pls
     */
    public function pendingReminder(Collection $pls, string $moduleCode, string $moduleType, string $proposerName, int $requestId, int $week): void
    {
        $this->commit(function () use ($pls, $moduleCode, $moduleType, $proposerName, $requestId, $week): void {
            foreach ($pls as $pl) {
                $exists = Notification::query()
                    ->where('user_id', (int) $pl->id)
                    ->where('request_id', $requestId)
                    ->where('type', 'awaiting')
                    ->whereNull('read_at')
                    ->exists();
                if ($exists) {
                    continue;
                }
                $this->write(
                    $pl,
                    'pl',
                    'awaiting',
                    'Approval still pending',
                    $moduleCode.' ('.$moduleType.') · W'.$week.' · submitted by '.$proposerName.' · awaiting your decision',
                    '/request-approval-ui',
                    $requestId,
                    null,
                    $week,
                );
            }
        });
    }

    private function write(User $to, string $roleView, string $type, string $title, string $body, string $link, ?int $requestId, ?int $classSessionId, ?int $week): void
    {
        Notification::create([
            'user_id' => (int) $to->id,
            'role_view' => $roleView,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'request_id' => $requestId,
            'class_session_id' => $classSessionId,
            'week' => $week,
        ]);
    }

    private function commit(\Closure $rows): void
    {
        DB::afterCommit($rows);
    }

    private function classFact(ClassSession $session, int $weekNumber, bool $withSpan = false): string
    {
        $code = (string) ($session->module->module_code ?? '');
        $type = (string) $session->session_type;
        $venue = (string) ($session->venue->room_code ?? '');
        $abbr = self::DAY_ABBRS[(int) $session->day_of_week] ?? 'Day';

        $span = $withSpan && (string) $session->start_time !== '' && (string) $session->end_time !== ''
            ? ' · '.Carbon::parse((string) $session->start_time)->format('g:i A')
                .' ~ '.Carbon::parse((string) $session->end_time)->format('g:i A')
            : '';

        return $code.' ('.$type.') · W'.$weekNumber.' · '.$abbr.' · '.$venue.$span;
    }
}
