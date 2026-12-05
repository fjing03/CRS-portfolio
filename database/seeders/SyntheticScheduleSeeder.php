<?php

namespace Database\Seeders;

use App\Models\ClassSession;
use App\Models\Cohort;
use App\Models\Lecturer;
use App\Models\Module;
use App\Models\Semester;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Six invented recurring classes, not a transformed university timetable.
 * This preparation draft has not been seeded or integration-tested.
 */
class SyntheticScheduleSeeder extends Seeder
{
    public function run(): void
    {
        if (getenv('CRS_PORTFOLIO_ENABLE_RUNTIME') !== '1') {
            throw new RuntimeException('Portfolio runtime is locked pending isolated database approval.');
        }

        DB::transaction(function (): void {
            if (ClassSession::query()->exists()) {
                throw new RuntimeException('Synthetic schedule requires an empty class-session table; nothing is deleted.');
            }

            $semester = Semester::query()->firstOrFail();
            $classes = [
                ['BMIT1010', '9011', 0, '09:00:00', '11:00:00', 'B110', 'L', ['DFT1(S1)G1', 'DFT2(S1)G1']],
                ['BMIT4040', '9003', 0, '09:00:00', '11:00:00', 'B002', 'L', ['RSD1(S1)G1']],
                ['BMIT7074', '9011', 1, '10:00:00', '12:00:00', 'B010', 'P', ['RSD3(S1)G2']],
                ['BMIT5555', '9001', 2, '13:00:00', '15:00:00', 'B014', 'L', ['DSF1(S1)G1', 'DSF2(S1)G1']],
                ['MPU-3133', '9002', 3, '09:00:00', '11:00:00', 'B015', 'T', ['RAF2(S3)G2', 'RBU1(S1)G1']],
                ['BMIT6060', '9004', 4, '09:00:00', '10:00:00', 'B016', 'L', ['RSD2(S1)G2', 'RSD2(S1)G3']],
            ];

            $cohorts = Cohort::with('programme')->get()->keyBy(
                fn (Cohort $cohort): string => sprintf(
                    '%s%d(S%d)G%d', $cohort->programme->programme_code,
                    $cohort->current_year, $cohort->semester, $cohort->tutorial_group,
                ),
            );

            foreach ($classes as [$module, $staff, $day, $start, $end, $room, $type, $labels]) {
                $venue = Venue::where('room_code', $room)->firstOrFail();
                $session = ClassSession::create([
                    'semester_id' => $semester->id,
                    'module_id' => Module::where('module_code', $module)->firstOrFail()->id,
                    'lecturer_id' => Lecturer::where('staff_id', $staff)->firstOrFail()->user_id,
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'venue_id' => $venue->id,
                    'session_type' => $type,
                ]);

                $session->cohorts()->attach(array_map(function (string $label) use ($cohorts): int {
                    $cohort = $cohorts->get($label);
                    if ($cohort === null) {
                        throw new RuntimeException('Missing synthetic cohort reference.');
                    }

                    return (int) $cohort->id;
                }, $labels));

                $cancelledWeek = $module === 'BMIT1010' ? 3 : null;
                if ($cancelledWeek !== null) {
                    DB::table('class_exceptions')->insert([
                        'class_session_id' => $session->id,
                        'week_number' => $cancelledWeek,
                        'reason' => 'medical_leave',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                for ($week = 1; $week <= (int) $semester->week_count; $week++) {
                    // Keep the pre-cancelled occurrence's original cells free and unlinked.
                    if ($week === $cancelledWeek) {
                        continue;
                    }

                    $holiday = DB::table('holidays')->where('semester_id', $semester->id)
                        ->where('week_number', $week)->where('day_of_week', $day)->exists();
                    if ($holiday) {
                        continue;
                    }

                    DB::table('time_slots')->where('semester_id', $semester->id)
                        ->where('venue_id', $venue->id)->where('week_number', $week)
                        ->where('day_of_week', $day)->where('start_time', '>=', $start)
                        ->where('start_time', '<', $end)
                        ->update(['class_session_id' => $session->id, 'status' => 'occupied']);
                }

            }
        });
    }
}
