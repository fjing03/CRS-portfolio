<p align="center">
  <img src="public/images/portfolio-wordmark.svg" width="318" alt="Class Replacement System logo">
</p>

# TAR UMT Class Replacement System

A solo final-year project by **Poong Foo Jing** that helps lecturers find a suitable replacement class slot, obtain Programme Leader approval and keep students informed.

**Laravel 13 · Livewire 4 · PostgreSQL · Tailwind CSS**  
**Testing:** PHPUnit · Playwright

> **Portfolio preparation draft:** this copy contains fictional identities and a newly authored synthetic schedule. The fictional data has been loaded into a separate local database. One local browser walkthrough passed. Screenshots and a local setup guide are below. Publication review is still pending.

## Why I built it

A replacement class must fit the lecturer's schedule, every affected cohort and an available room. Checking these separately in spreadsheets creates repeated work and makes simultaneous booking requests difficult to coordinate.

I built the system to bring slot finding, reservation and approval into one workflow.

## Technical highlights

| Feature | Implementation |
|---|---|
| **Multi-cohort slot finder** | Intersects lecturer, cohort and venue availability, then applies capacity, duration, holiday and venue-type checks. |
| **Double-booking protection** | Optimistic concurrency control uses version checks and database transactions to validate and reserve the full requested span. A losing submission receives conflict feedback. |
| **Approval workflow** | First-come-first-served request queue, batch decisions, mandatory rejection reasons and an audit trail. |
| **Access and notifications** | Role checks for students, lecturers and Programme Leaders, time-based request rejection, in-app notifications and database-backed queued email. |

The interface also supports responsive timetable views, light and dark themes, and printing.

## A replacement request, end to end

```text
Lecturer                     Programme Leader                 Student
   |                                |                            |
Find a common slot                  |                            |
   |                                |                            |
Submit -> validate and reserve -> review request                  |
                                    |                            |
                              approve or reject                  |
                                    |                            |
                         record decision and notify -> view update
```

Students have read-only access. Programme Leaders retain lecturer capabilities alongside approval rights.

## Agile development

I organised the solo implementation into **three sprints**, delivering the scheduling engine, concurrency protection and approval workflow incrementally. Requirements and tests were refined between iterations as scheduling rules and edge cases were clarified.

## Explore the code

The application separates Livewire page components from request actions and scheduling services.

| Responsibility | Source |
|---|---|
| Common-slot calculation | [MatrixIntersectionEngine](app/Services/MatrixIntersectionEngine.php) |
| Transactional concurrency validation | [OCCValidator](app/Services/OCCValidator.php) |
| Submission, decisions and cancellation | [Application actions](app/Actions/) |
| Working-day and working-hour rules | [WorkingHours](app/Support/WorkingHours.php) |
| Page components and payloads | [Livewire components](app/Livewire/) |
| Database schema | [Migrations](database/migrations/) |
| Portfolio integration tests | [Synthetic timetable and slot matching](tests/Portfolio/SyntheticTimetableTest.php) |

## Portfolio data

Staff identities are fictional, contact addresses use the reserved `example.test` domain, and student accounts are generated demo records. The original imported timetable CSVs, operational logs and old screenshot collections are excluded.

[SyntheticScheduleSeeder](database/seeders/SyntheticScheduleSeeder.php) defines **six invented recurring classes**, including shared cohorts, a practical lab session and a cancellation scenario. Reference course codes, room codes and scheduling policies are retained as technical examples, not records of actual occupancy.

A documented demo-only password is included in the seed definitions. It must never be reused for a real account. These accounts only exist in the isolated portfolio database.

[Data provenance and safety notes](docs/DATA-AND-SAFETY.md)

## Verification status

| Check | Status in this copy |
|---|---|
| PHP syntax | 273 files checked; no syntax errors |
| Portfolio seeder formatting | Both seeders passed Pint checks |
| Replacement mock-data JavaScript syntax | Passed |
| Targeted privacy and secret-pattern checks | No matches for the checked patterns; not a full security certification |
| Isolated database setup | 33 migrations applied; six invented classes and fictional accounts loaded |
| Application workflow | One local browser walkthrough: lecturer submitted, Programme Leader approved, and student saw the replacement |
| Dedicated PHPUnit suite | 2 tests passed (34 assertions) on a separate disposable database |
| Inherited PHPUnit and Playwright suites | Not run; dataset-dependent fixtures and target settings need adaptation |
| Dependency-aware type analysis | Pending |
| PHP dependencies | Installed with scripts and plugins disabled; lock file valid, platform checks passed, and Composer reported no known advisories |
| Frontend build | `npm ci --ignore-scripts` and `npm run build` passed with the updated lock file; npm reported no known advisories |

No passing-suite, response-time or workload-saving figure is claimed for this portfolio copy.

## Screenshots and local setup

These screenshots show the same fictional BMIT1010 request from three perspectives. They were captured from the isolated portfolio instance, not reused from the original project.

1. [Lecturer: My Replacements](docs/screenshots/01-lecturer-request.png) shows the approved request next to a separate cancelled class that still needs arranging.
2. [Programme Leader: Request Details](docs/screenshots/02-approval-details.png) shows the approved room, date and time.
3. [Student: Week 9 timetable](docs/screenshots/03-student-timetable.png) shows the resulting Friday replacement in blue.

[Install and run the project](docs/SETUP.md) · [Change the demo data](docs/DEMO-DATA.md)

### Windows 11 setup

The [setup guide](docs/SETUP.md) installs Debian 13 in WSL 2 and runs the project from there. Once the website is running, open it in Edge or Chrome on Windows. The release includes fictional demo data, so no copy of the university database is needed.

Where this has been run: the install, database and start steps were exercised on Linux. The Windows 11 steps have not been run on a Windows machine. The guide names Debian 13 packages that release does provide (PHP 8.4, Node.js 20.19, Composer 2.8, PostgreSQL 17), but the WSL steps themselves are unverified. If a step fails, stop there and send the command and its message rather than working around it.

Use the demo only on your own machine with the private PostgreSQL instances described in the guide. Do not share the generated `.env` or use another application's database.
