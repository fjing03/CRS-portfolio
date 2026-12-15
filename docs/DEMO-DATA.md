# Change the demo data

## Change a name or email after setup

Log in as the demo user you want to change. Open **Settings → Profile**, edit **Name** or **Email**, and click **Save**. Use a fictional email address ending in `example.test` for ordinary local use. This changes that account only. For a private mail setup, see [Set up email](SETUP.md#5-set-up-email-optional).

## Change the data used on first setup

Before running setup on a new local demo copy, edit the file that supplies the sample data:

| To change | File |
|---|---|
| Lecturer, student and group details | [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php) |
| Rooms and their capacities | [VenuesSeeder.php](../database/seeders/VenuesSeeder.php) |
| Subjects | [ModulesSeeder.php](../database/seeders/ModulesSeeder.php) |
| Class times, rooms and lecturer assignments | [SyntheticScheduleSeeder.php](../database/seeders/SyntheticScheduleSeeder.php) |
| Semester dates and holidays | [SemestersSeeder.php](../database/seeders/SemestersSeeder.php) and [HolidaysSeeder.php](../database/seeders/HolidaysSeeder.php) |

For example, to rename `Demo Lecturer 11`, change its `name` in `DatabaseSeeder.php` and leave staff ID `9011` unchanged. The timetable uses that ID to link the lecturer to their classes. Room, subject and group codes are also used in the timetable. Keep those codes unchanged if you are only editing names.

Editing these files does not update an existing database. Do not rerun setup or reset the database just to change one record. If a change cannot be made through the website, back up the local demo database first and change only the records needed. Do not use real student or staff data in this demo copy.
