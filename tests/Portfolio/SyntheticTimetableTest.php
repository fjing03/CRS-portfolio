<?php

namespace Tests\Portfolio;

use App\Models\ClassSession;
use App\Models\Semester;
use App\Models\Venue;
use App\Services\MatrixIntersectionEngine;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SyntheticTimetableTest extends TestCase
{
    use DatabaseTransactions;

    public function createApplication(): Application
    {
        DatabaseTarget::assertConfigured();

        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->loadEnvironmentFrom('.env.portfolio-suite');
        $this->traitsUsedByTest = class_uses_recursive(static::class);
        $app->make(Kernel::class)->bootstrap();

        $config = $app->make('config');
        DatabaseTarget::verifyConfiguration($config->get('database.default'), $config->get('database.connections.pgsql'));
        DatabaseTarget::verify($app->make('db')->connection()->getPdo());

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The suite requires a migrated but unseeded schema. Never rebuild it here.
        foreach (['users', 'semesters', 'class_sessions', 'time_slots', 'replacement_requests'] as $table) {
            self::assertFalse(DB::table($table)->exists(), "Suite requires an empty {$table} table.");
        }

        $this->seed();
    }

    public function test_fictional_schedule_counts_and_cancelled_cells(): void
    {
        self::assertSame(14, DB::table('lecturers')->count());
        self::assertSame(2, DB::table('lecturers')->where('is_pl', true)->count());
        self::assertSame(184, DB::table('students')->count());
        self::assertSame(6, DB::table('class_sessions')->count());
        self::assertSame(10, DB::table('session_cohorts')->count());
        self::assertSame(3, DB::table('holidays')->count());
        self::assertSame(0, DB::table('replacement_requests')->count());
        self::assertSame(290, DB::table('time_slots')->where('status', 'occupied')->count());
        self::assertSame(0, DB::table('users')
            ->whereRaw("split_part(email, '@', 2) NOT IN (?, ?)", ['example.test', 'student.example.test'])
            ->count());

        $semester = Semester::query()->where('semester_code', 'PORTFOLIO')->firstOrFail();
        self::assertSame(14, (int) $semester->week_count);

        $lecture = $this->sharedLecture();
        self::assertSame(1, DB::table('class_exceptions')
            ->where('class_session_id', $lecture->id)->where('week_number', 3)->count());

        $cells = DB::table('time_slots')->where('semester_id', $semester->id)
            ->where('venue_id', $lecture->venue_id)->where('week_number', 3)->where('day_of_week', 0)
            ->where('start_time', '>=', '09:00:00')->where('start_time', '<', '11:00:00');

        self::assertSame(4, (clone $cells)->count());
        self::assertSame(4, $cells->where('status', 'available')->whereNull('class_session_id')->count());
        self::assertSame(0, DB::table('time_slots')->where('semester_id', $semester->id)
            ->where('week_number', 8)->where('day_of_week', 0)->where('status', 'occupied')->count());
    }

    public function test_shared_lecture_window_respects_capacity_and_busy_time(): void
    {
        $lecture = $this->sharedLecture();
        $cohortIds = $lecture->cohorts->modelKeys();
        self::assertCount(2, $cohortIds);
        self::assertSame(40, DB::table('students')->whereIn('cohort_id', $cohortIds)->count());

        $engine = new MatrixIntersectionEngine;
        $fits = Venue::query()->where('room_code', 'B110')->firstOrFail();
        $tooSmall = Venue::query()->where('room_code', 'B014')->firstOrFail();
        self::assertSame(80, (int) $fits->capacity);
        self::assertSame(35, (int) $tooSmall->capacity);

        $find = fn (Venue $venue, int $week): array => $engine->findAvailableSlots(
            (int) $lecture->lecturer_id, $cohortIds, (int) $lecture->semester_id, $week, 'L', 120, (int) $venue->id,
        );

        $ordinaryWeek = collect($find($fits, 2));
        self::assertTrue($ordinaryWeek->contains(fn (array $run): bool => $run['day'] === 4
            && $run['run_start'] <= '12:00:00' && $run['run_end'] >= '14:00:00'));
        self::assertFalse($ordinaryWeek->contains(fn (array $run): bool => $run['day'] === 0
            && $run['run_start'] < '11:00:00' && $run['run_end'] > '09:00:00'));
        self::assertSame([], $find($tooSmall, 2));
        self::assertFalse(collect($find($fits, 8))->contains('day', 0));
    }

    private function sharedLecture(): ClassSession
    {
        $module = DB::table('modules')->where('module_code', 'BMIT1010')->first();
        self::assertNotNull($module);

        return ClassSession::query()->with('cohorts')->where('module_id', $module->id)->firstOrFail();
    }
}
