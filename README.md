<p align="center">
  <img src="public/images/portfolio-wordmark.svg" width="318" alt="Class Replacement System logo">
</p>

# TAR UMT Class Replacement System

This is a final-year project by **Poong Foo Jing**, built alone.

The system helps a lecturer find a new slot for a cancelled class. It also gets the new slot approved by the Programme Leader, and lets the students see the change.

**Made with:** Laravel 13, Livewire 4, PostgreSQL and Tailwind CSS.
**Tested with:** PHPUnit in this copy. Playwright was used for browser checks while building the full project.

> **About this copy:** the staff and student names are made up, the timetable is invented, and both live in a local database this copy creates for itself. The guide below runs it on your own computer.

## Why I built it

A replacement class must fit three things at once: the lecturer's timetable, the students' timetable and a free room. Checking these one by one in spreadsheets takes a lot of work. It is also hard when two people send a request at the same time.

This system puts all the steps in one place: finding a slot, holding it and getting it approved.

## What the system does

| Feature | How it works, in plain words |
|---|---|
| **Find a free slot** | It looks at the lecturer, the student groups and the rooms. Then it picks a time that fits everyone. It also checks the room size, the lesson length, public holidays and the room type. |
| **Stop double booking** | Two people may try to book the same slot at the same time. Only one gets it. The other one is told that the slot has gone. |
| **Approval by the Programme Leader** | Requests are shown in the order they arrive. The Programme Leader can approve or reject them in groups. A reason must be given to reject a request, and every step is recorded. |
| **Who sees what, and alerts** | Students, lecturers and Programme Leaders each see only the pages they need. Old requests that are too late are rejected on time. Users get alerts inside the app and by email. |

The screens also fit phones and tablets. There is a light and a dark theme, and pages can be printed.

## How a request works

```text
Lecturer                     Programme Leader                 Student
   |                                |                            |
Look for a free slot                |                            |
   |                                |                            |
Send it -> check and hold it -> read the request                 |
                                    |                            |
                              approve or reject                  |
                                    |                            |
                         save the answer and alert -> see the change
```

Students can only view their timetable. Programme Leaders can do all the things a lecturer can do, and they also approve requests.

## How I worked

I built the project alone in **three short rounds**. Each round added one part: the slot finder, then the double-booking guard, then the approval step. I changed the rules and tests between rounds when edge cases turned up.

## Where the code is

The page parts and the main logic are kept in separate files.

| What it does | Where it is |
|---|---|
| Find a time that fits everyone | [MatrixIntersectionEngine](app/Services/MatrixIntersectionEngine.php) |
| Check two bookings at the same time | [OCCValidator](app/Services/OCCValidator.php) |
| Send, decide and cancel a request | [Application actions](app/Actions/) |
| Working-day and working-hour rules | [WorkingHours](app/Support/WorkingHours.php) |
| Web pages and their data | [Livewire components](app/Livewire/) |
| Database tables | [Migrations](database/migrations/) |
| Project tests | [Synthetic timetable and slot matching](tests/Portfolio/SyntheticTimetableTest.php) |

## The sample data

Staff names are made up. Email addresses use `example.test`, which is kept for examples. Student accounts are demo records too. The real timetable files, old logs and old picture sets are not included.

[SyntheticScheduleSeeder](database/seeders/SyntheticScheduleSeeder.php) sets up **six made-up classes**. They cover classes shared by more than one group, a lab lesson and a cancelled class. Course, room and group codes are kept only as examples. They do not show real class bookings.

The seed files include a demo-only password. Never use it for a real account. These accounts only exist in the private demo database.

If TAR UMT staff need the real staff details instead of the made-up names, use the separate `portfolio-real-staff` folder in the same submission. Its `docs/GUIDE.md` shows the two commands.

[See the data and safety notes](docs/DATA-AND-SAFETY.md)

## What has been checked

| Check | Result in this copy |
|---|---|
| PHP file syntax | 179 PHP files checked, no errors |
| Blade templates | 111 templates compiled, no errors |
| Code format (Pint) | Passed for the whole project |
| Syntax of the mock-data script | Passed |
| Search for private data and secrets | No match for the patterns checked. This is not a full security audit. |
| Local database setup | 33 migrations ran. Six made-up classes and made-up accounts were loaded. |
| One run through the app | Done in a browser: a lecturer sent a request, the Programme Leader approved it, and the student saw the change. |
| Project test suite | 2 tests passed (34 checks) on a separate throwaway database |
| Older test suites | Not run. They need changes to the test data and settings. |
| Type check | Passed at level 0, the lightest setting |
| GitHub checks | Format and project tests run on every push |
| PHP packages | Installed with scripts and plugins off. The lock file is valid, the platform checks passed, and Composer found no known security alerts. |
| Front-end build | `npm ci --ignore-scripts` and `npm run build` passed with the updated lock file. npm found no known security alerts. |

This portfolio copy does not claim a passed full test suite, a response time figure or a time saved figure.

## Pictures and local setup

These three pictures show the same made-up BMIT1010 request from three points of view. They were taken from the private demo copy, not reused from the old project.

1. [Lecturer: My Replacements](docs/screenshots/01-lecturer-request.png) shows the approved request, next to a separate cancelled class that still needs a new slot.
2. [Programme Leader: Request Details](docs/screenshots/02-approval-details.png) shows the room, date and time that were approved.
3. [Student: Week 9 timetable](docs/screenshots/03-student-timetable.png) shows the new Friday class in blue.

[How to set it up and run it](docs/SETUP.md) · [How to change the demo data](docs/DEMO-DATA.md)

### Set-up on Windows 11

The [setup guide](docs/SETUP.md) installs Debian 13 inside WSL 2 and runs the project from there. WSL 2 is a small Linux space that runs inside Windows. When the website is running, open it in Edge or Chrome on Windows. The demo data is made up, so you do not need the university database.

Where it has been run: the install, database and start steps were run on Linux. The Windows 11 steps have not been run on a Windows computer yet. The guide lists the Debian 13 software versions (PHP 8.4, Node.js 20.19, Composer 2.8 and PostgreSQL 17), but the WSL steps themselves are untested. If a step fails, stop there and send the command and its message. Do not try to work around it.

Use this demo only on your own computer, with the private PostgreSQL set-up described in the guide. Do not share the generated `.env` file, and do not connect this copy to another app's database.
