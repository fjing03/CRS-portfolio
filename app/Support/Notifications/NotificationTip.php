<?php

namespace App\Support\Notifications;

use App\Models\ClassSession;
use App\Models\Notification;
use App\Models\ReplacementRequest;
use App\Models\Venue;
use App\Support\ClassTypeLabel;
use App\Support\TitleCase;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Format notification tooltips from data the panel has already loaded. Do not
 * query per row. Omit missing facts and return null for fewer than two lines,
 * so the panel can show the title and body instead. Tooltips are plain text.
 */
final class NotificationTip
{
    public const AUTO_REJECT_LABEL = 'Automatically Rejected by System';

    private const DAY_NAMES = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    /**
     * Match the stored tile type and title. Unknown rows keep the title and body.
     */
    public static function kind(string $type, string $title): string
    {
        $same = static fn (string $a, string $b): bool => strcasecmp(trim($a), trim($b)) === 0;

        return match (true) {
            $type === 'submitted' => 'new_request',
            $type === 'awaiting' => 'awaiting',
            $type === 'rejected' => 'rejected',
            $type === 'approved' && $same($title, 'Replacement approved') => 'approval_notice',
            $type === 'approved' => 'class_updated',
            $same($title, 'Replacement request submitted') => 'submitted_copy',
            $same($title, 'Scheduled class cancelled') => 'class_cancelled',
            default => 'unknown',
        };
    }

    public static function wantsRequestedAt(string $kind): bool
    {
        return in_array($kind, ['new_request', 'awaiting', 'submitted_copy'], true);
    }

    /**
     * The composed tip, or null when the facts cannot make two lines.
     *
     * @param  array{week: int, day: int, venue_id: int, start: string, end: string, count: int}|null  $span
     * @param  string|null  $reason  Cause of the original occurrence, such as a public holiday or annual leave.
     * @param  string  $audience  Student tooltips omit the staff line.
     */
    public function compose(
        string $kind,
        ?ReplacementRequest $request,
        ?ClassSession $session,
        ?array $span,
        ?Venue $venue,
        ?CarbonInterface $semesterStart,
        ?string $reason,
        string $audience = 'lecturer',
        ?int $rowWeek = null,
    ): ?string {
        $lines = [];

        if ($kind === 'unknown') {
            return null;
        }

        $module = $session?->module;
        $code = $module !== null ? (string) $module->module_code : '';
        $name = $module !== null ? (string) $module->module_name : '';
        $typeLabel = $session !== null ? ClassTypeLabel::of((string) $session->session_type) : '';

        if ($audience !== 'student' && in_array($kind, ['new_request', 'awaiting'], true) && $request?->proposer !== null) {
            $staffId = $request->proposer->lecturer !== null ? (string) $request->proposer->lecturer->staff_id : '';
            $lines[] = 'Staff (Proposer): '.(string) $request->proposer->name
                .($staffId !== '' ? ' ('.$staffId.')' : '');
        }

        $subjectPrefix = match ($kind) {
            'new_request', 'awaiting', 'submitted_copy' => 'Subject & Cohort: ',
            default => 'Subject: ',
        };
        if ($code !== '') {
            $subject = $code.($typeLabel !== '' ? ' ('.$typeLabel.')' : '')
                .($name !== '' && ! self::sameCodeAndName($code, $name) ? ' — '.$name : '');
            if ($subjectPrefix === 'Subject & Cohort: ') {
                $cohorts = $this->cohortLabels($session);
                if ($cohorts !== []) {
                    $subject .= ' · '.implode(' & ', $cohorts);
                }
            }
            $lines[] = $subjectPrefix.$subject;
        }

        $originalWeek = $request?->week_number;
        $originalReason = $reason;

        if ($kind === 'class_cancelled') {
            if ($request !== null) {
                // Show the replacement schedule only when its span is known. The
                // original schedule and exception reason describe a different class
                // occurrence; the replacement cancellation reason stays in the audit.
                $line = $span !== null
                    ? $this->spanLine('Cancelled Class Schedule', $span, $venue, $semesterStart)
                    : null;
                if ($line !== null) {
                    $lines[] = $line;
                }
            } else {
                $week = $rowWeek;
                $line = $this->scheduleLine('Cancelled Class Schedule', $week, $session, $semesterStart);
                if ($line !== null) {
                    $lines[] = $line;
                }
                if ($reason !== null) {
                    $lines[] = 'Reason: '.$reason;
                }
            }
        } else {
            if ($originalWeek !== null && $session !== null) {
                $lines[] = $this->scheduleLine(
                    'Original Slot Schedule',
                    (int) $originalWeek,
                    $session,
                    $semesterStart,
                    $originalReason,
                );
            }
            if ($span !== null) {
                $lines[] = $this->spanLine(
                    in_array($kind, ['approval_notice', 'class_updated'], true)
                        ? 'Approved Slot Schedule'
                        : 'Requested Slot Schedule',
                    $span,
                    $venue,
                    $semesterStart,
                );
            }
        }

        if ($kind === 'rejected' && $request !== null) {
            $autoRejected = (string) $request->status === 'rejected' && $request->approver_id === null;
            $reasonText = $autoRejected
                ? self::AUTO_REJECT_LABEL
                : TitleCase::of($request->rejection_reason);
            if ($reasonText !== '') {
                $insertAt = 1;   /* after the Subject line */
                array_splice($lines, $insertAt, 0, ['Rejection Reason: '.$reasonText]);
            }
        }

        if ($request !== null) {
            $lines[] = 'Request ID: #'.(int) $request->id;
        }

        $lines = array_values(array_filter($lines, static fn (?string $line): bool => $line !== null && $line !== ''));

        return count($lines) >= 2 ? implode("\n", $lines) : null;
    }

    /** Show the module code once when the name is the same. */
    private static function sameCodeAndName(string $code, string $name): bool
    {
        return strcasecmp(trim($code), trim($name)) === 0;
    }

    /**
     * Show unique cohort labels as programme code plus year, such as DFT2.
     *
     * @return list<string>
     */
    private function cohortLabels(?ClassSession $session): array
    {
        if ($session === null) {
            return [];
        }

        /** @var list<string> $labels */
        $labels = $session->cohorts
            ->map(fn ($c): ?string => $c->programme !== null
                ? (string) $c->programme->programme_code.(int) $c->current_year
                : null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $labels;
    }

    /** `Week 8 · Mon, 9 Nov 2026 · 11:00 AM ~ 1:00 PM @ B110` (+ the reason in parentheses). */
    private function scheduleLine(
        string $label,
        ?int $week,
        ?ClassSession $session,
        ?CarbonInterface $semesterStart,
        ?string $reason = null,
    ): ?string {
        if ($week === null || $week < 1 || $session === null || $semesterStart === null) {
            return null;
        }

        $day = (int) $session->day_of_week;
        $date = $semesterStart->copy()->addWeeks($week - 1)->addDays($day);
        $venue = $session->venue !== null ? (string) $session->venue->room_code : '';

        return $label.': '.$this->weekDayDate($week, $day, $date)
            .' · '.$this->times((string) $session->start_time, (string) $session->end_time)
            .($venue !== '' ? ' @ '.$venue : '')
            .($reason !== null && $reason !== '' ? ' ('.$reason.')' : '');
    }

    /**
     * @param  array{week: int, day: int, venue_id: int, start: string, end: string, count: int}  $span
     */
    private function spanLine(string $label, array $span, ?Venue $venue, ?CarbonInterface $semesterStart): ?string
    {
        $week = (int) $span['week'];
        $day = (int) $span['day'];

        if ($week < 1 || $semesterStart === null) {
            return null;
        }

        $date = $semesterStart->copy()->addWeeks($week - 1)->addDays($day);
        $code = $venue !== null ? (string) $venue->room_code : '';

        return $label.': '.$this->weekDayDate($week, $day, $date)
            .' · '.$this->times((string) $span['start'], (string) $span['end'])
            .($code !== '' ? ' @ '.$code : '');
    }

    private function weekDayDate(int $week, int $day, CarbonInterface $date): string
    {
        $dayName = self::DAY_NAMES[$day] ?? '';

        return 'Week '.$week.' · '.($dayName !== '' ? $dayName.', ' : '').$date->format('j M Y');
    }

    /** Format the time range as `11:00 AM ~ 1:00 PM`. */
    private function times(string $start, string $end): string
    {
        return Carbon::parse($start)->format('g:i A').' ~ '.Carbon::parse($end)->format('g:i A');
    }
}
