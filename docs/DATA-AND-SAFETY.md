# Data and safety notes

## What is included

The app source code, database steps, test source files, dependency lists, theme files and the made-up seed data. Course, room and group codes and scheduling rules are kept as examples only.

Staff are called Demo Lecturer 01 to Demo Lecturer 14. Their IDs are 9001 to 9014. Email addresses use `example.test`, a domain kept for examples. Student IDs are made up from the numbers 99, 98 and 97. Their names are demo labels or `Student <made-up ID>`. No real student list is copied.

Class sizes are made up too. The two DFT groups hold 20 students each. The other 12 groups hold 12 each. So a shared class of 40 students is too big for a 35-seat tutorial room. Smaller practical and shared classes fit their rooms.

The sample timetable has six new made-up classes that repeat each week. It was written from scratch, not made by shuffling the old timetable rows. The 14-week semester is set when the data is loaded, so the current campus week is Week 2. The Week 3 cancellation leaves its old slots free. The closure dates are made up and tied to the semester. Tests can freeze the campus clock so they give the same result every time.

## What is not included

- The old git history, remotes, settings files and passwords of the working app.
- The old timetable files, data exports, database dumps and the real-data loader.
- The old working notes, private handovers, prompts, session logs and problem screenshots.
- The database admin page (`public/adminer.php`).
- Existing packages, cache files, sessions, logs and browser login files.
- Uncommitted code changes from other work.

The old fake pages were replaced with short note pages. The shared fake-data script now holds only a small list, not the old weekly timetable. One live walkthrough was checked in a browser with the made-up data.

## Safety steps taken on purpose

Laravel startup and the made-up data seeder need an explicit switch to run. The project test setup needs a checked second database and a separate test switch. Composer hooks that would start Laravel or change a database by themselves were removed.

The local setup makes a private `.env` file for the separate `crs_portfolio` database through an owner-only socket. The app connects as `crs_portfolio_app`. This is a dedicated login with no superuser, database creation or role creation rights. Laravel writes mail to a log file. The project test suite uses a second, throwaway database. The [setup guide](SETUP.md) covers the local demo. You do not need the second test database to run the app.

These steps do not make every future database change safe by themselves. Check the second database and its target account before you allow any run or test.

## Still to review

Only the project's own tests are selected for this release. No pass result is claimed for the older test suites. The original photo, quote and logo files were removed. Text searches cannot find every possible kind of personal data, and they cannot settle the code licence.

The old public repository and its history were not changed. Creating this folder does not remove what is already public there.
