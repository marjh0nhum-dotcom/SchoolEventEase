# GitHub and online hosting checklist

## GitHub
1. Create a repository named `SchoolEventEase`.
2. Upload the contents of this project folder, not the enclosing ZIP.
3. Confirm no `.env`, real passwords, student data, or database backups are committed.
4. Use a private repository if source access should be limited to your team/instructor.

## PHP/MySQL hosting
GitHub Pages cannot run PHP or MySQL. Choose a host that supports PHP 8+, MySQL/MariaDB, HTTPS, and environment variables (or protected configuration outside the public web root).
1. Create a database and a dedicated database user with a strong password.
2. Import `database.sql` into the new empty database. For an existing database, follow the migration notes in README instead.
3. Upload the project files to the web root. Set `APP_BASE_URL` to an empty value at the domain root, or `/schooleventease` when deployed in that subfolder.
4. Set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `APP_TIMEZONE=Asia/Manila` in hosting environment variables.
5. Enable HTTPS. Create the first admin using the README one-time procedure, then immediately delete the temporary setup script.
6. Test student registration/login, admin login, event create/edit/publish/delete, event registration, code generation, code verification, time-out, and logout.
7. Configure regular database backups and test restoring one.

## External API
The homepage uses Open-Meteo Geocoding and Forecast APIs. No API key is required; the browser needs internet access. Weather is informational and not an official safety alert.


## Automatic attendance status
- A verified time-in code marks the registration `attended`. Time-out verification only records the time-out timestamp.
- A registration with no verified time-in is marked `absent` after the 20-minute time-in window closes (event start + 20 minutes).
- For true background automation, configure a hosting cron/scheduled task to run `php /full/path/to/schooleventease/cron/mark_absent.php` every 5 minutes. The admin and student dashboards also refresh expired statuses when opened.
- The admin attendance table is read-only for status; administrators verify codes instead of manually choosing Attended/Absent.

## Event-day weather
- Each event detail page geocodes the event's Venue/Location field and requests the forecast for the event date from Open-Meteo. Include a town/city in the venue field (for example, `Mian Campus, Hilongos, Leyte`) for better location matching.
- Forecasts are only requested within Open-Meteo's available 16-day forecast horizon. For farther dates, the page explains that a forecast is not yet available.
