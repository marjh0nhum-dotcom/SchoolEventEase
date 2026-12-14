# SchoolEventEase — School Event Management System

A starter full-stack school event management website built with HTML, CSS, JavaScript, PHP (PDO), and MySQL.

## Requirements
- XAMPP (Apache + PHP + MySQL) or equivalent
- A modern browser

## Installation with XAMPP
1. Copy the `schooleventease` folder into `C:/xampp/htdocs/`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Choose **Import**, select `database.sql` from this project, and import it. (The SQL creates the database.)
5. Open `config/database.php`. The default XAMPP settings are host `localhost`, database `schooleventease`, username `root`, and an empty password. Change these if your MySQL setup differs.
6. Create an administrator account. In phpMyAdmin, select the `schooleventease` database, open the SQL tab, and run the following after replacing the sample details. Generate the password hash using the one-time PHP script below; do not store a plain-text password.

### Create the first admin safely
Create a temporary file named `make_admin.php` in the project folder with this content:

```php
<?php
require_once __DIR__ . '/config/app.php';
$name = 'System Administrator';
$email = 'admin@school.edu';
$password = 'ChangeThisPassword123!'; // Change this before running.
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'admin')");
$stmt->execute([$name,$email,$hash]);
echo 'Admin created. Delete make_admin.php immediately.';
```

Visit `http://localhost/schooleventease/make_admin.php` once, then **delete `make_admin.php` immediately**. Log in at `http://localhost/schooleventease/login.php` using the email and password you set. Change the sample password in the script before running it.

## Main pages
- `index.php` — homepage
- `events.php` / `event.php` — public event list and details
- `register.php` / `login.php` / `logout.php` — authentication
- `user/dashboard.php` — student dashboard
- `user/register_event.php` — student event registration action
- `admin/dashboard.php` — admin overview
- `admin/events.php` / `admin/event_form.php` — event management
- `admin/registrations.php` — participant list and attendance
- `admin/users.php` — student account list

## Folder structure
```text
schooleventease/
├── admin/
│   ├── dashboard.php
│   ├── event_form.php
│   ├── events.php
│   ├── registrations.php
│   └── users.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── auth/                 (reserved for future authentication actions)
├── config/
│   ├── app.php
│   └── database.php
├── includes/
│   ├── header.php
│   └── footer.php
├── user/
│   ├── dashboard.php
│   └── register_event.php
├── database.sql
├── event.php
├── events.php
├── index.php
├── login.php
├── logout.php
└── register.php
```

## Important notes
- This is a classroom project starter. Test it locally before presenting or deploying it.
- Use HTTPS, secure database credentials, backups, and additional rate-limiting/security review before public deployment.
- The app uses password hashing, prepared SQL statements, session role checks, and CSRF tokens for POST actions.
- Event venue should include a town/city (for example, `Mian Campus, Hilongos, Leyte`) so the weather service can identify the location.


## New features: confirmation dialogs and attendance OTP
- Important actions such as deleting events, saving event details, generating codes, and updating attendance display an on-page confirmation modal.
- Events now require a start and end time. Update/import the revised `database.sql` for a fresh database.
- Students who are registered for an event generate their own separate 8-digit time-in and time-out codes from their dashboard. Code generation opens 30 minutes before the attendance window; verification is accepted from the scheduled start/end time until 20 minutes later.
- The student shows the personal code to the administrator. After checking the student's identity, the administrator enters the code in Registrations & Attendance to verify it.
- A successful time-in verification automatically changes the registration status to `attended`. Time-out verification only records the time-out timestamp.
- If the student has no verified time-in by 20 minutes after the event start time, the registration status changes to `absent`. The admin page and student dashboard refresh expired statuses when opened; for background automation, schedule `php /full/path/to/schooleventease/cron/mark_absent.php` every five minutes in the hosting control panel.
- Admins no longer manually select Attended/Absent in the registration table; status is controlled by code verification and the time-in deadline.
- Each code is single-use, linked to one student and event, and stored as a SHA-256 hash. Time-in and time-out timestamps are saved separately.
- For an existing database that already has `event_end_time`, `time_in_at`, `time_out_at`, and the earlier shared attendance-code table, import `upgrade_student_generated_codes.sql` in phpMyAdmin. If you have not yet imported `upgrade_existing_database.sql`, import that file first, then import `upgrade_student_generated_codes.sql`. The second migration replaces the old shared-code table and invalidates previously generated codes. Do not run either migration twice.

```sql
ALTER TABLE events ADD COLUMN event_end_time TIME NOT NULL DEFAULT '10:00:00' AFTER event_time;
ALTER TABLE registrations ADD COLUMN time_in_at DATETIME NULL AFTER status;
ALTER TABLE registrations ADD COLUMN time_out_at DATETIME NULL AFTER time_in_at;
CREATE TABLE attendance_codes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_id INT UNSIGNED NOT NULL,action ENUM('time_in','time_out') NOT NULL,code_hash VARCHAR(255) NOT NULL,valid_from DATETIME NOT NULL,expires_at DATETIME NOT NULL,created_by INT UNSIGNED NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY unique_event_action(event_id,action),CONSTRAINT fk_code_event FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE,CONSTRAINT fk_code_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB;
```


## External API: Open-Meteo Weather
Each event detail page includes an event-day forecast using the Open-Meteo Geocoding and Forecast APIs. The system uses the event's saved venue and date, and displays the forecast when the event falls within the available 16-day forecast horizon. For farther dates, it asks users to check again closer to the event. No API key is required. This is informational only; check official PAGASA/local advisories for safety decisions.

## GitHub and online deployment
See `DEPLOYMENT.md`. GitHub stores source code but does not execute PHP or host MySQL. Use a PHP 8+ host with MySQL/MariaDB and HTTPS. Configure `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `APP_BASE_URL` as hosting environment variables. Never commit real credentials, `.env` files, student records, or database backups.
