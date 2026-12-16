# Change the demo data

## Change a name or email after setup

Log in as the demo user you want to change. Open **Settings → Profile**. Edit **Name** or **Email**, then click **Save**. For local use, use a made-up email address that ends in `example.test`. This changes that account only. For real email delivery, see [Set up email](SETUP.md#5-set-up-email-optional).

## Change the data used on first setup

You can change the sample data before you run setup on a new local demo copy. Edit the file that holds the data:

| To change | File |
|---|---|
| Lecturer, student and group details | [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php) |
| Rooms and their sizes | [VenuesSeeder.php](../database/seeders/VenuesSeeder.php) |
| Subjects | [ModulesSeeder.php](../database/seeders/ModulesSeeder.php) |
| Class times, rooms and lecturer assignments | [SyntheticScheduleSeeder.php](../database/seeders/SyntheticScheduleSeeder.php) |
| Semester dates and holidays | [SemestersSeeder.php](../database/seeders/SemestersSeeder.php) and [HolidaysSeeder.php](../database/seeders/HolidaysSeeder.php) |

For example, to rename `Demo Lecturer 11`, change its `name` in `DatabaseSeeder.php`. Leave staff ID `9011` as it is. The timetable uses that ID to link the lecturer to their classes. Room, subject and group codes are used in the timetable too. If you only change names, keep those codes the same.

Editing these files does not change a database that already exists. Do not run setup again or reset the database just to change one record. If the website cannot make the change, back up the local demo database first. Then change only the record you need. Do not put real student or staff data in this demo copy.
