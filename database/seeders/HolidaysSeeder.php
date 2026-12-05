<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Fictional closures relative to the portfolio semester, not public holiday dates. */
class HolidaysSeeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            [8, 0, 'Demo Campus Holiday'],
            [14, 3, 'Demo Semester Break'],
            [14, 4, 'Demo Semester Break'],
        ];

        foreach ($holidays as [$week, $dayOfWeek, $label]) {
            DB::table('holidays')->insert([
                'semester_id' => 1,
                'week_number' => $week,
                'day_of_week' => $dayOfWeek,
                'label' => $label,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
