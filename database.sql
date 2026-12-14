CREATE DATABASE IF NOT EXISTS schooleventease CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE schooleventease;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 student_no VARCHAR(50) NULL,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','student') NOT NULL DEFAULT 'student',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE events (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 category VARCHAR(80) NOT NULL,
 description TEXT,
 event_date DATE NOT NULL,
 event_time TIME NOT NULL,
 event_end_time TIME NOT NULL,
 venue VARCHAR(180) NOT NULL,
 registration_deadline DATE NULL,
 status ENUM('draft','published') NOT NULL DEFAULT 'draft',
 created_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE registrations (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 event_id INT UNSIGNED NOT NULL,
 status ENUM('registered','attended','absent') NOT NULL DEFAULT 'registered',
 time_in_at DATETIME NULL,
 time_out_at DATETIME NULL,
 registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_registration (user_id,event_id),
 CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- Create the first administrator through the setup instructions in README.md.

CREATE TABLE attendance_codes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 registration_id INT UNSIGNED NOT NULL,
 event_id INT UNSIGNED NOT NULL,
 student_id INT UNSIGNED NOT NULL,
 action ENUM('time_in','time_out') NOT NULL,
 code_hash CHAR(64) NOT NULL UNIQUE,
 valid_from DATETIME NOT NULL,
 expires_at DATETIME NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 used_at DATETIME NULL,
 verified_by INT UNSIGNED NULL,
 KEY idx_attendance_owner (registration_id, action),
 KEY idx_attendance_event (event_id, student_id),
 CONSTRAINT fk_attendance_registration FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE,
 CONSTRAINT fk_attendance_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
 CONSTRAINT fk_attendance_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_attendance_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
