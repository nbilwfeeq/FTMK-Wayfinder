-- FTMK Wayfinder: student class timetable (My Next Class)
CREATE TABLE IF NOT EXISTS student_timetable (
    timetable_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT(10) UNSIGNED NOT NULL,
    subject_code VARCHAR(20) NOT NULL,
    subject_name VARCHAR(150) DEFAULT NULL,
    class_type ENUM('lecture','lab','other') NOT NULL DEFAULT 'lecture',
    day_of_week TINYINT UNSIGNED NOT NULL COMMENT '1=Monday ... 7=Sunday',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    facility_id INT(10) UNSIGNED DEFAULT NULL,
    location_text VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (timetable_id),
    KEY idx_timetable_student (student_id, day_of_week, start_time),
    CONSTRAINT fk_timetable_student FOREIGN KEY (student_id)
        REFERENCES students (student_id) ON DELETE CASCADE,
    CONSTRAINT fk_timetable_facility FOREIGN KEY (facility_id)
        REFERENCES facilities (facility_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
