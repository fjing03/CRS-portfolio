<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VenuesSeeder extends Seeder
{
    /**
     * Venue groups.
     *
     * `$names` carries a room's short name when the real room has one, such as the
     * computer labs, which are numbered independently of their codes. Rooms without
     * an entry keep a name built from their label and code.
     */
    private function insertGroup(array $codes, string $label, string $type, string $allowed, int $capacity, array $names = [], ?string $description = null): void
    {
        foreach ($codes as $code) {
            DB::table('venues')->insert([
                'room_code' => $code,
                'room_name' => $names[$code] ?? "{$label} {$code}",
                'room_type' => $type,
                'allowed_session_types' => $allowed,
                'capacity' => $capacity,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function run(): void
    {
        // Tutorial rooms, with descriptions that state what each room admits.
        $this->insertGroup(
            ['B002', 'B014', 'B015', 'B016', 'B017', 'B018', 'B100', 'B101', 'B102', 'B103', 'B104', 'B105', 'B106', 'B107', 'B108', 'B109'],
            'Tutorial Room', 'tutorial', 'L,T', 35,
            [],
            'Tutorial Room For LECTURE and TUTORIAL.',
        );

        // Lecture Halls (capacity 80, allowed L only)
        $this->insertGroup(['B110', 'B111'], 'Lecture Hall', 'lecture_hall', 'L', 80,
            [],
            'Lecture Hall. For LECTURE.');

        // Computer labs are named in full, numbered from five down to one for
        // B005, B009, B010, and B011.
        $this->insertGroup(
            ['B005', 'B009', 'B010', 'B011'], 'Computer Lab', 'lab', 'P', 28,
            [
                'B005' => 'Computer Laboratory 5',
                'B009' => 'Computer Laboratory 1',
                'B010' => 'Computer Laboratory 2',
                'B011' => 'Computer Laboratory 3',
            ],
            'Computer Lab. For PRACTICAL.',
        );

        // B005's own admission sentence overrides the shared lab text
        // (R2's no-Diploma display data — the DEGREE-only wording).
        DB::table('venues')->where('room_code', 'B005')->update([
            // b005-diploma-allowed (2026-10-27): the DEGREE-only claim is a
            // lie post-repeal — ONE convergent string across seeder/DB/mock.
            'description' => 'Computer Lab. For PRACTICAL Class.',
        ]);

        // Cisco Lab (capacity 32, allowed P only) — full title carries the lab number
        $this->insertGroup(
            ['B006'], 'Cisco Lab', 'cisco_lab', 'P', 32,
            ['B006' => 'Computer Laboratory 4: CISCO Lab'],
            'Cisco Lab. Networking & IoT equipment room. For FOCS cohorts only.',
        );
    }
}
