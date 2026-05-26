CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(160) NOT NULL,
    course_code VARCHAR(40) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    UNIQUE KEY unique_courses_name (course_name),
    UNIQUE KEY unique_courses_code (course_code),
    INDEX idx_courses_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO courses (course_name, course_code, status)
SELECT 'Information Technology', 'IT', 'active'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE course_name = 'Information Technology' OR course_code = 'IT');

INSERT INTO courses (course_name, course_code, status)
SELECT 'Engineering', 'ENGINEERING', 'active'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE course_name = 'Engineering' OR course_code = 'ENGINEERING');

INSERT INTO courses (course_name, course_code, status)
SELECT 'Education', 'EDUC', 'active'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE course_name = 'Education' OR course_code = 'EDUC');

INSERT INTO courses (course_name, course_code, status)
SELECT 'Bachelor of Industrial Technology', 'BIT', 'active'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE course_name = 'Bachelor of Industrial Technology' OR course_code = 'BIT');

INSERT INTO courses (course_name, course_code, status)
SELECT 'Faculty of Hospitality and Tourism Management', 'FHTM', 'active'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE course_name = 'Faculty of Hospitality and Tourism Management' OR course_code = 'FHTM');

INSERT INTO courses (course_name, course_code, status)
SELECT 'Criminology', 'CRIMINOLOGY', 'active'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE course_name = 'Criminology' OR course_code = 'CRIMINOLOGY');

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'student_id_image'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE users ADD COLUMN student_id_image VARCHAR(255) NULL', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'approved_at'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE users ADD COLUMN approved_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'approved_by'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE users ADD COLUMN approved_by INT NULL', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE users MODIFY status VARCHAR(20) DEFAULT 'pending';

SET @idx_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_approved_by'
);
SET @sql := IF(@idx_exists = 0, 'CREATE INDEX idx_users_approved_by ON users (approved_by)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
