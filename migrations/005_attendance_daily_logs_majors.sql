SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'major'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE users ADD COLUMN major VARCHAR(160) NULL AFTER course', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'task_done'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN task_done TEXT NULL AFTER activity', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'rendered_minutes'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN rendered_minutes INT DEFAULT 0 AFTER hours_rendered', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'time_in'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN time_in TIME NULL AFTER rendered_minutes', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'time_out'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN time_out TIME NULL AFTER time_in', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS majors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    major_name VARCHAR(160) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    UNIQUE KEY unique_course_major (course_id, major_name),
    INDEX idx_majors_course (course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @index_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND INDEX_NAME = 'unique_user_log_date'
);
SET @duplicate_daily_logs := (
    SELECT COUNT(*) FROM (
        SELECT user_id, log_date
        FROM daily_logs
        WHERE user_id IS NOT NULL
        GROUP BY user_id, log_date
        HAVING COUNT(*) > 1
    ) duplicate_logs
);
SET @sql := IF(@index_exists = 0 AND @duplicate_daily_logs = 0,
    'CREATE UNIQUE INDEX unique_user_log_date ON daily_logs (user_id, log_date)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT INTO majors (course_id, major_name)
SELECT c.id, seed.major_name
FROM courses c
JOIN (
    SELECT 'IT' course_code, 'MAJOR IN NETWORKING' major_name
    UNION ALL SELECT 'IT', 'MAJOR IN PROGRAMMING'
    UNION ALL SELECT 'ENGINEERING', 'CIVIL ENGINEERING'
    UNION ALL SELECT 'ENGINEERING', 'COMPUTER ENGINEERING'
    UNION ALL SELECT 'ENGINEERING', 'MECHANICAL ENGINEERING'
    UNION ALL SELECT 'ENGINEERING', 'ELECTRICAL ENGINEERING'
    UNION ALL SELECT 'BIT', 'HVACR'
    UNION ALL SELECT 'BIT', 'ELECTRONICS'
    UNION ALL SELECT 'BIT', 'DRAFTING'
    UNION ALL SELECT 'BIT', 'FOODTECH'
    UNION ALL SELECT 'BIT', 'FOOD PREP'
    UNION ALL SELECT 'FHTM', 'HOTEL MANAGEMENT'
    UNION ALL SELECT 'FHTM', 'TOURISM'
    UNION ALL SELECT 'EDUC', 'BETLED'
    UNION ALL SELECT 'EDUC', 'BEED'
) seed ON seed.course_code = c.course_code
WHERE NOT EXISTS (
    SELECT 1 FROM majors m
    WHERE m.course_id = c.id AND m.major_name = seed.major_name
);

UPDATE daily_logs
SET rendered_minutes = ROUND(COALESCE(hours_rendered, 0) * 60)
WHERE COALESCE(rendered_minutes, 0) = 0 AND COALESCE(hours_rendered, 0) > 0;

UPDATE daily_logs
SET status = 'Approved',
    reviewed_at = COALESCE(reviewed_at, NOW())
WHERE status = 'Pending';
