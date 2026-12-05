<?php

namespace Database\Seeders;

use App\Models\Cohort;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const DEFAULT_PASSWORD = 'PortfolioDemo!2026';

    // Fictional cohort sizes for this portfolio; not university enrolment records.
    private const STUDENT_COUNTS = [
        'DFT1(S1)G1' => 20,
        'DFT2(S1)G1' => 20,
        'DSF1(S1)G1' => 12,
        'DSF2(S1)G1' => 12,
        'RSD1(S1)G1' => 12,
        'RSD2(S1)G1' => 12,
        'RSD2(S1)G2' => 12,
        'RSD2(S1)G3' => 12,
        'RSD3(S1)G1' => 12,
        'RSD3(S1)G2' => 12,
        'RSD3(S1)G3' => 12,
        'RAF2(S3)G2' => 12,
        'RAF2(S3)G4' => 12,
        'RBU1(S1)G1' => 12,
    ];

    /** Synthetic student labels, not a roster. */
    private const RSD3G2_STUDENT_NAMES = [
        'Demo Student 01',
        'Demo Student 02',
        'Demo Student 03',
        'Demo Student 04',
        'Demo Student 05',
        'Demo Student 06',
        'Demo Student 07',
        'Demo Student 08',
        'Demo Student 09',
        'Demo Student 10',
        'Demo Student 11',
        'Demo Student 12',
        'Demo Student 13',
        'Demo Student 14',
    ];

    public function run(): void
    {
        if (getenv('CRS_PORTFOLIO_ENABLE_RUNTIME') !== '1') {
            throw new \RuntimeException('Portfolio seeding is locked pending isolated database approval.');
        }

        $this->seedReferenceData();
        $this->seedUsers();

        $this->call([
            SemestersSeeder::class,
            VenuesSeeder::class,
            ModulesSeeder::class,
            TimeSlotsSeeder::class,
            HolidaysSeeder::class,
            SyntheticScheduleSeeder::class,
        ]);
    }

    private function seedReferenceData(): void
    {
        $focs = Faculty::create(['faculty_code' => 'FOCS', 'faculty_name' => 'Faculty of Computer Science and Information Technology']);
        $fafb = Faculty::create(['faculty_code' => 'FAFB', 'faculty_name' => 'Faculty of Accountancy, Finance and Business']);

        $dcit = Department::create(['dept_code' => 'DCIT', 'dept_name' => 'Department of Computing and Information Technology', 'faculty_id' => $focs->id]);
        $dssh = Department::create(['dept_code' => 'DSSH', 'dept_name' => 'Department of Social Sciences and Humanities', 'faculty_id' => $fafb->id]);
        $dacb = Department::create(['dept_code' => 'DACB', 'dept_name' => 'Department of Accounting and Business', 'faculty_id' => $fafb->id]);

        $dft = Programme::create(['programme_code' => 'DFT', 'programme_name' => 'Diploma in Information Technology', 'faculty_id' => $focs->id]);
        $dsf = Programme::create(['programme_code' => 'DSF', 'programme_name' => 'Diploma in Software Engineering', 'faculty_id' => $focs->id]);
        $rsd = Programme::create(['programme_code' => 'RSD', 'programme_name' => 'Bachelor in IT (Hons) Software Systems Development', 'faculty_id' => $focs->id]);
        $raf = Programme::create(['programme_code' => 'RAF', 'programme_name' => 'Bachelor in Accountancy (Hons)', 'faculty_id' => $fafb->id]);
        $rbu = Programme::create(['programme_code' => 'RBU', 'programme_name' => 'Bachelor in Business Administration (Hons)', 'faculty_id' => $fafb->id]);

        $cohortsData = [
            ['programme' => $dft, 'year' => 1, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2025'],
            ['programme' => $dft, 'year' => 2, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2024'],
            ['programme' => $dsf, 'year' => 1, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2025'],
            ['programme' => $dsf, 'year' => 2, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2024'],
            ['programme' => $rsd, 'year' => 1, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2025'],
            ['programme' => $rsd, 'year' => 2, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2024'],
            ['programme' => $rsd, 'year' => 2, 'sem' => 1, 'group' => 2, 'academic_year' => '2025/26', 'intake' => 'June 2024'],
            ['programme' => $rsd, 'year' => 2, 'sem' => 1, 'group' => 3, 'academic_year' => '2025/26', 'intake' => 'June 2024'],
            ['programme' => $rsd, 'year' => 3, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2023'],
            ['programme' => $rsd, 'year' => 3, 'sem' => 1, 'group' => 2, 'academic_year' => '2025/26', 'intake' => 'June 2023'],
            ['programme' => $rsd, 'year' => 3, 'sem' => 1, 'group' => 3, 'academic_year' => '2025/26', 'intake' => 'June 2023'],
            ['programme' => $raf, 'year' => 2, 'sem' => 3, 'group' => 2, 'academic_year' => '2025/26', 'intake' => 'June 2024'],
            ['programme' => $raf, 'year' => 2, 'sem' => 3, 'group' => 4, 'academic_year' => '2025/26', 'intake' => 'June 2024'],
            ['programme' => $rbu, 'year' => 1, 'sem' => 1, 'group' => 1, 'academic_year' => '2025/26', 'intake' => 'June 2025'],
        ];

        foreach ($cohortsData as $c) {
            Cohort::create([
                'programme_id' => $c['programme']->id,
                'current_year' => $c['year'],
                'semester' => $c['sem'],
                'tutorial_group' => $c['group'],
                'academic_year' => $c['academic_year'],
                'intake' => $c['intake'],
                'student_count' => self::STUDENT_COUNTS[sprintf('%s%d(S%d)G%d', $c['programme']->programme_code, $c['year'], $c['sem'], $c['group'])] ?? 10,
            ]);
        }
    }

    private function seedUsers(): void
    {
        $this->seedLecturers();
        $this->seedStudents();
    }

    private function seedLecturers(): void
    {
        $dcit = Department::where('dept_code', 'DCIT')->first();
        $dssh = Department::where('dept_code', 'DSSH')->first();
        $dacb = Department::where('dept_code', 'DACB')->first();

        $lecturersData = [
            ['staff_id' => '9001', 'honorific' => 'Pn.', 'name' => 'Demo Lecturer 01', 'email' => 'lecturer01@example.test', 'is_pl' => true, 'dept' => $dcit],
            ['staff_id' => '9002', 'honorific' => 'En.', 'name' => 'Demo Lecturer 02', 'email' => 'lecturer02@example.test', 'is_pl' => true, 'dept' => $dcit],
            ['staff_id' => '9003', 'honorific' => 'Dr.', 'name' => 'Demo Lecturer 03', 'email' => 'lecturer03@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9004', 'honorific' => 'Pn.', 'name' => 'Demo Lecturer 04', 'email' => 'lecturer04@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9005', 'honorific' => 'Pn.', 'name' => 'Demo Lecturer 05', 'email' => 'lecturer05@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9006', 'honorific' => 'Pn.', 'name' => 'Demo Lecturer 06', 'email' => 'lecturer06@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9007', 'honorific' => 'Cik', 'name' => 'Demo Lecturer 07', 'email' => 'lecturer07@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9008', 'honorific' => 'Ts.', 'name' => 'Demo Lecturer 08', 'email' => 'lecturer08@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9009', 'honorific' => 'En.', 'name' => 'Demo Lecturer 09', 'email' => 'lecturer09@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9010', 'honorific' => 'En.', 'name' => 'Demo Lecturer 10', 'email' => 'lecturer10@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9011', 'honorific' => 'En.', 'name' => 'Demo Lecturer 11', 'email' => 'lecturer11@example.test', 'is_pl' => false, 'dept' => $dcit],
            ['staff_id' => '9012', 'honorific' => 'En.', 'name' => 'Demo Lecturer 12', 'email' => 'lecturer12@example.test', 'is_pl' => false, 'dept' => $dssh],
            ['staff_id' => '9013', 'honorific' => 'Pn.', 'name' => 'Demo Lecturer 13', 'email' => 'lecturer13@example.test', 'is_pl' => false, 'dept' => $dacb],
            ['staff_id' => '9014', 'honorific' => 'Dr.', 'name' => 'Demo Lecturer 14', 'email' => 'lecturer14@example.test', 'is_pl' => false, 'dept' => $dacb],
        ];

        foreach ($lecturersData as $l) {
            $user = User::create([
                'honorific' => $l['honorific'],
                'name' => $l['name'],
                'email' => $l['email'],
                'password' => Hash::make(self::DEFAULT_PASSWORD),
                'role' => 'lecturer',
            ]);

            Lecturer::create([
                'user_id' => $user->id,
                'staff_id' => $l['staff_id'],
                'dept_id' => $l['dept']->id,
                'is_pl' => $l['is_pl'],
            ]);
        }
    }

    private function seedStudents(): void
    {
        $cohorts = Cohort::with('programme')->get();

        $counters = [];

        foreach ($cohorts as $cohort) {
            $cohortKey = $this->cohortCode($cohort);
            $studentCount = self::STUDENT_COUNTS[$cohortKey] ?? 10;
            $yy = $this->intakeYearShort($cohort->intake);
            $progCode = $cohort->programme->programme_code;
            $key = $yy.$progCode;

            if (! isset($counters[$key])) {
                $counters[$key] = 1;
            }

            for ($i = 0; $i < $studentCount; $i++) {
                $seq = $counters[$key];
                $studentId = sprintf('%s%s%04d', $yy, $progCode, $seq);
                $counters[$key]++;

                $name = $cohortKey === 'RSD3(S1)G2' && $i < count(self::RSD3G2_STUDENT_NAMES)
                    ? self::RSD3G2_STUDENT_NAMES[$i]
                    : 'Student '.$studentId;

                $user = User::create([
                    'name' => $name,
                    'email' => strtolower($studentId).'@student.example.test',
                    'password' => Hash::make(self::DEFAULT_PASSWORD),
                    'role' => 'student',
                ]);

                Student::create([
                    'user_id' => $user->id,
                    'student_id' => $studentId,
                    'cohort_id' => $cohort->id,
                ]);
            }
        }
    }

    private function intakeYearShort(string $intake): string
    {
        if (preg_match('/(\d{4})/', $intake, $matches) !== 1) {
            throw new \InvalidArgumentException("Intake without a year: {$intake}");
        }

        // Fictional login prefixes: 2025 -> 99, 2024 -> 98, 2023 -> 97.
        return str_pad((string) (((int) substr($matches[1], -2) + 74) % 100), 2, '0', STR_PAD_LEFT);
    }

    private function cohortCode(Cohort $cohort): string
    {
        return sprintf(
            '%s%d(S%d)G%d',
            $cohort->programme->programme_code,
            $cohort->current_year,
            $cohort->semester,
            $cohort->tutorial_group
        );
    }
}
