<?php

namespace Database\Seeders;

use App\Support\LocalTime;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SemestersSeeder extends Seeder
{
    public function run(): void
    {
        // At seed time, the current campus week is Week 2. Tests can freeze the campus clock.
        $weeks = 14;
        $start = LocalTime::today()->startOfWeek(CarbonInterface::MONDAY)->subWeek();

        DB::table('semesters')->insert([
            'id' => 1,
            'semester_code' => 'PORTFOLIO',
            'label' => 'Demo Semester',
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addWeeks($weeks)->subDay()->toDateString(),
            'week_count' => $weeks,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
