# Data and safety notes

## Included

Application source, migrations, anonymised test source, dependency manifests, theme assets and fictional seed definitions. Course/room/cohort reference codes and scheduling policies are retained as technical examples.

Staff are labelled Demo Lecturer 01 to Demo Lecturer 14 and use synthetic IDs 9001 to 9014. Contact addresses use the reserved `example.test` domain. Student IDs are generated from fictional intake prefixes 99, 98 and 97; their names are demo labels or `Student <synthetic ID>`. No original student roster is copied.

Cohort sizes are synthetic: the two DFT cohorts hold 20 students each; the other 12 cohorts hold 12 each. These values make a 40-student shared class too large for a 35-seat tutorial room. Smaller practical and shared classes fit their intended venues.

The synthetic schedule consists of six newly authored recurring sessions. It was not produced by shuffling or relabelling the original CSV rows. The 14-week semester is anchored at seed time so the current campus week is Week 2. The Week 3 cancellation leaves its original cells free. Closures are fictional dates relative to the semester; tests can freeze the campus clock for repeatability.

## Excluded

- Git history, remotes, environment files and credentials from the working application.
- Original schedule CSVs, data exports, database dumps and the real-data importer.
- Original operational documentation, private handovers, prompts, session logs and issue screenshots.
- Database administration entry point (`public/adminer.php`).
- Existing dependencies, runtime caches, sessions, logs and browser authentication files.
- Uncommitted source changes belonging to other work.

Legacy frozen mock views were replaced with explanatory placeholders. The shared mock-data script contains a small registry shell rather than the original weekly timetable. One live browser walkthrough was checked against the fictional data.

## Deliberate preparation safeguards

Laravel bootstrap and the synthetic seeder require an explicit runtime opt-in. The dedicated PHPUnit configuration requires a verified second cluster and a separate test opt-in. Composer hooks that would automatically boot Laravel or migrate a database were removed.

The local setup creates a private `.env` for the isolated `crs_portfolio` database through an owner-only socket. The app connects as `crs_portfolio_app`, a dedicated role without superuser, database creation or role creation privileges. Laravel mail writes to a log. The dedicated PHPUnit suite uses a second, disposable cluster. The [setup guide](SETUP.md) covers the local demo. The separate test database is not needed to run the application.

These measures do not make future database writes automatically safe. A separate cluster and its target identity must be verified before any runtime opt-in or test is approved.

## Outstanding review

Only the dedicated portfolio tests are selected for the release; no pass result is claimed for the inherited suites. The original photo, quote and logo assets have been removed. Text-pattern checks cannot certify every possible personal-data format or clear the project's code licensing.

The existing public repository and its history have not been modified. Creating this folder does not remove information already published there.
