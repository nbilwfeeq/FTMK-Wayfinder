-- FTMK Wayfinder: per-student search history
CREATE TABLE IF NOT EXISTS wayfinder_student_search_history (
    search_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT(10) UNSIGNED NOT NULL,
    search_term VARCHAR(150) NOT NULL,
    searched_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (search_id),
    KEY idx_student_search_recent (student_id, searched_at, search_id),
    CONSTRAINT fk_wayfinder_student_search_student
        FOREIGN KEY (student_id)
        REFERENCES students (student_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
