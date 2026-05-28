<?php
require_once __DIR__ . '/network_guard.php';

$appTimezone = getenv('APP_TIMEZONE') ?: 'Asia/Singapore';
if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set($appTimezone);
}

class Database {
    private $host = "localhost";
    private $db_name = "ojt_final";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $server = new PDO("mysql:host=" . $this->host, $this->username, $this->password);
            $server->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $server->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace("`", "``", $this->db_name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->configureConnectionTimezone();
            $this->ensureSchema();
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }

    private function configureConnectionTimezone() {
        if (!$this->conn instanceof PDO) {
            return;
        }

        $timezoneName = getenv('APP_TIMEZONE') ?: 'Asia/Singapore';
        try {
            $timezone = new DateTimeZone($timezoneName);
            $now = new DateTime('now', $timezone);
            $offset = $timezone->getOffset($now);
            $hours = intdiv(abs($offset), 3600);
            $minutes = intdiv(abs($offset) % 3600, 60);
            $sign = $offset >= 0 ? '+' : '-';
            $this->conn->exec("SET time_zone = " . $this->conn->quote(sprintf('%s%02d:%02d', $sign, $hours, $minutes)));
        } catch (Throwable $e) {
            $this->conn->exec("SET time_zone = '+08:00'");
        }
    }

    private function ensureSchema() {
        if (!$this->conn instanceof PDO) {
            return;
        }

        $this->conn->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20) DEFAULT 'student',
            student_id VARCHAR(80) NULL,
            contact VARCHAR(30) NULL,
            gender VARCHAR(20) NULL,
            dob DATE NULL,
            age INT NULL,
            course VARCHAR(120) NULL,
            major VARCHAR(160) NULL,
            student_id_image VARCHAR(255) NULL,
            profile_pic VARCHAR(255) NULL,
            rendered_seconds INT DEFAULT 0,
            status VARCHAR(20) DEFAULT 'pending',
            approved_at DATETIME NULL,
            approved_by INT NULL,
            deleted_at DATETIME NULL,
            archived_at DATETIME NULL,
            archived_by INT NULL,
            archive_reason TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_users_role (role),
            INDEX idx_users_status (status),
            INDEX idx_users_student_id (student_id),
            INDEX idx_users_approved_by (approved_by),
            INDEX idx_users_deleted (deleted_at),
            INDEX idx_users_archived (archived_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS daily_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            student_id INT NULL,
            log_date DATE NOT NULL,
            activity TEXT NULL,
            task_done TEXT NULL,
            hours_rendered DECIMAL(8,2) DEFAULT 0,
            rendered_minutes INT DEFAULT 0,
            time_in TIME NULL,
            time_out TIME NULL,
            morning_time_in TIME NULL,
            morning_time_out TIME NULL,
            afternoon_time_in TIME NULL,
            afternoon_time_out TIME NULL,
            am_in TIME NULL,
            am_out TIME NULL,
            pm_in TIME NULL,
            pm_out TIME NULL,
            status VARCHAR(20) DEFAULT 'Pending',
            admin_comment TEXT NULL,
            reviewed_by INT NULL,
            reviewed_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_log_date (user_id, log_date),
            INDEX idx_logs_user (user_id),
            INDEX idx_logs_student (student_id),
            INDEX idx_logs_date (log_date),
            INDEX idx_logs_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            action VARCHAR(80) NOT NULL,
            details TEXT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_user (user_id),
            INDEX idx_audit_action (action)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS activity_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            login_time DATETIME NOT NULL,
            logout_time DATETIME NULL,
            duration_seconds INT DEFAULT 0,
            pause_time DATETIME NULL,
            resume_time DATETIME NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            status VARCHAR(30) DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_activity_user (user_id),
            INDEX idx_activity_status (status),
            INDEX idx_activity_open (user_id, logout_time, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_reset_user (user_id),
            INDEX idx_reset_token (token_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_name VARCHAR(160) NOT NULL,
            course_code VARCHAR(40) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            UNIQUE KEY unique_courses_name (course_name),
            UNIQUE KEY unique_courses_code (course_code),
            INDEX idx_courses_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS majors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            major_name VARCHAR(160) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            UNIQUE KEY unique_course_major (course_id, major_name),
            INDEX idx_majors_course (course_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->conn->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            role_target VARCHAR(20) NULL,
            type VARCHAR(80) NOT NULL,
            title VARCHAR(160) NOT NULL,
            message TEXT NOT NULL,
            link VARCHAR(255) NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME NULL,
            INDEX idx_notifications_user_read (user_id, is_read),
            INDEX idx_notifications_role_read (role_target, is_read),
            INDEX idx_notifications_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->addColumnIfMissing('users', 'student_id', "VARCHAR(80) NULL");
        $this->addColumnIfMissing('users', 'contact', "VARCHAR(30) NULL");
        $this->addColumnIfMissing('users', 'gender', "VARCHAR(20) NULL");
        $this->addColumnIfMissing('users', 'dob', "DATE NULL");
        $this->addColumnIfMissing('users', 'age', "INT NULL");
        $this->addColumnIfMissing('users', 'course', "VARCHAR(120) NULL");
        $this->addColumnIfMissing('users', 'major', "VARCHAR(160) NULL");
        $this->addColumnIfMissing('users', 'student_id_image', "VARCHAR(255) NULL");
        $this->addColumnIfMissing('users', 'profile_pic', "VARCHAR(255) NULL");
        $this->addColumnIfMissing('users', 'rendered_seconds', "INT DEFAULT 0");
        $this->addColumnIfMissing('users', 'status', "VARCHAR(20) DEFAULT 'pending'");
        $this->conn->exec("ALTER TABLE users MODIFY status VARCHAR(20) DEFAULT 'pending'");
        $this->addColumnIfMissing('users', 'approved_at', "DATETIME NULL");
        $this->addColumnIfMissing('users', 'approved_by', "INT NULL");
        $this->addColumnIfMissing('users', 'deleted_at', "DATETIME NULL");
        $this->addColumnIfMissing('users', 'archived_at', "DATETIME NULL");
        $this->addColumnIfMissing('users', 'archived_by', "INT NULL");
        $this->addColumnIfMissing('users', 'archive_reason', "TEXT NULL");
        $this->addColumnIfMissing('users', 'updated_at', "DATETIME NULL");

        $this->addColumnIfMissing('courses', 'course_name', "VARCHAR(160) NOT NULL");
        $this->addColumnIfMissing('courses', 'course_code', "VARCHAR(40) NULL");
        $this->addColumnIfMissing('courses', 'status', "VARCHAR(20) NOT NULL DEFAULT 'active'");
        $this->addColumnIfMissing('courses', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        $this->addColumnIfMissing('courses', 'updated_at', "DATETIME NULL");

        $this->addColumnIfMissing('majors', 'course_id', "INT NOT NULL");
        $this->addColumnIfMissing('majors', 'major_name', "VARCHAR(160) NOT NULL");
        $this->addColumnIfMissing('majors', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        $this->addColumnIfMissing('majors', 'updated_at', "DATETIME NULL");

        $this->addColumnIfMissing('daily_logs', 'user_id', "INT NULL");
        $this->addColumnIfMissing('daily_logs', 'student_id', "INT NULL");
        $this->addColumnIfMissing('daily_logs', 'activity', "TEXT NULL");
        $this->addColumnIfMissing('daily_logs', 'task_done', "TEXT NULL");
        $this->addColumnIfMissing('daily_logs', 'hours_rendered', "DECIMAL(8,2) DEFAULT 0");
        $this->addColumnIfMissing('daily_logs', 'rendered_minutes', "INT DEFAULT 0");
        $this->addColumnIfMissing('daily_logs', 'time_in', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'time_out', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'morning_time_in', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'morning_time_out', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'afternoon_time_in', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'afternoon_time_out', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'am_in', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'am_out', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'pm_in', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'pm_out', "TIME NULL");
        $this->addColumnIfMissing('daily_logs', 'status', "VARCHAR(20) DEFAULT 'Pending'");
        $this->addColumnIfMissing('daily_logs', 'admin_comment', "TEXT NULL");
        $this->addColumnIfMissing('daily_logs', 'reviewed_by', "INT NULL");
        $this->addColumnIfMissing('daily_logs', 'reviewed_at', "DATETIME NULL");
        $this->addColumnIfMissing('daily_logs', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

        $this->addColumnIfMissing('activity_sessions', 'login_time', "DATETIME NULL");
        $this->addColumnIfMissing('activity_sessions', 'logout_time', "DATETIME NULL");
        $this->addColumnIfMissing('activity_sessions', 'duration_seconds', "INT DEFAULT 0");
        $this->addColumnIfMissing('activity_sessions', 'pause_time', "DATETIME NULL");
        $this->addColumnIfMissing('activity_sessions', 'resume_time', "DATETIME NULL");
        $this->addColumnIfMissing('activity_sessions', 'ip_address', "VARCHAR(45) NULL");
        $this->addColumnIfMissing('activity_sessions', 'user_agent', "TEXT NULL");
        $this->addColumnIfMissing('activity_sessions', 'status', "VARCHAR(30) DEFAULT 'active'");
        $this->addColumnIfMissing('activity_sessions', 'updated_at', "DATETIME NULL");

        foreach (['users', 'daily_logs', 'activity_sessions', 'audit_logs', 'notifications', 'password_resets', 'courses', 'majors'] as $table) {
            $this->ensureInnoDb($table);
        }

        $this->addIndexIfMissing('daily_logs', 'idx_logs_user', "user_id");
        $this->addIndexIfMissing('daily_logs', 'idx_logs_reviewed_by', "reviewed_by");
        $this->addIndexIfMissing('activity_sessions', 'idx_activity_user', "user_id");
        $this->addIndexIfMissing('audit_logs', 'idx_audit_user', "user_id");
        $this->addIndexIfMissing('notifications', 'idx_notifications_user_read', "user_id, is_read");
        $this->addIndexIfMissing('password_resets', 'idx_reset_user', "user_id");
        $this->addIndexIfMissing('users', 'idx_users_deleted', "deleted_at");
        $this->addIndexIfMissing('users', 'idx_users_archived', "archived_at");
        $this->addIndexIfMissing('users', 'idx_users_archived_by', "archived_by");
        $this->addIndexIfMissing('users', 'idx_users_approved_by', "approved_by");
        $this->addIndexIfMissing('activity_sessions', 'idx_activity_open', "user_id, logout_time, status");
        $this->addIndexIfMissing('courses', 'idx_courses_status', "status");
        $this->addIndexIfMissing('majors', 'idx_majors_course', "course_id");
        $this->addDailyLogsUniqueUserDateIfMissing();
        $this->addCourseMajorUniqueIfMissing();
        $this->backfillRenderedMinutes();
        $this->backfillFourPartAttendance();
        $this->approvePendingDailyLogs();
        $this->seedDefaultCourses();
        $this->seedDefaultMajors();
        $this->addForeignKeysIfSafe();
    }

    private function addColumnIfMissing($table, $column, $definition) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND COLUMN_NAME = :column");
        $stmt->execute([
            ':db' => $this->db_name,
            ':table' => $table,
            ':column' => $column,
        ]);

        if ((int)$stmt->fetchColumn() === 0) {
            $this->conn->exec("ALTER TABLE `" . str_replace("`", "``", $table) . "` ADD COLUMN `" . str_replace("`", "``", $column) . "` " . $definition);
        }
    }

    private function addIndexIfMissing($table, $index, $columns) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND INDEX_NAME = :index_name");
        $stmt->execute([
            ':db' => $this->db_name,
            ':table' => $table,
            ':index_name' => $index,
        ]);

        if ((int)$stmt->fetchColumn() === 0) {
            $this->conn->exec("CREATE INDEX `" . str_replace("`", "``", $index) . "` ON `" . str_replace("`", "``", $table) . "` (" . $columns . ")");
        }
    }

    private function quoteIdentifier($identifier) {
        return "`" . str_replace("`", "``", $identifier) . "`";
    }

    private function indexExists($table, $index) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND INDEX_NAME = :index_name");
        $stmt->execute([
            ':db' => $this->db_name,
            ':table' => $table,
            ':index_name' => $index,
        ]);

        return (int)$stmt->fetchColumn() > 0;
    }

    private function constraintExists($constraint) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = :db AND CONSTRAINT_NAME = :constraint_name");
        $stmt->execute([
            ':db' => $this->db_name,
            ':constraint_name' => $constraint,
        ]);

        return (int)$stmt->fetchColumn() > 0;
    }

    private function ensureInnoDb($table) {
        $stmt = $this->conn->prepare("SELECT ENGINE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table");
        $stmt->execute([
            ':db' => $this->db_name,
            ':table' => $table,
        ]);

        $engine = $stmt->fetchColumn();
        if ($engine && strtoupper((string)$engine) !== 'INNODB') {
            $this->conn->exec("ALTER TABLE " . $this->quoteIdentifier($table) . " ENGINE=InnoDB");
        }
    }

    private function addDailyLogsUniqueUserDateIfMissing() {
        if ($this->indexExists('daily_logs', 'unique_user_log_date')) {
            return;
        }

        if ($this->indexExists('daily_logs', 'unique_user_date')) {
            try {
                $this->conn->exec("ALTER TABLE `daily_logs` RENAME INDEX `unique_user_date` TO `unique_user_log_date`");
            } catch (Throwable $e) {
                // The existing unique index still enforces the required user/date rule.
            }
            return;
        }

        $duplicateStmt = $this->conn->query("SELECT COUNT(*) FROM (
            SELECT user_id, log_date
            FROM daily_logs
            WHERE user_id IS NOT NULL
            GROUP BY user_id, log_date
            HAVING COUNT(*) > 1
        ) duplicate_daily_logs");

        if ((int)$duplicateStmt->fetchColumn() > 0) {
            return;
        }

        $this->conn->exec("CREATE UNIQUE INDEX `unique_user_log_date` ON `daily_logs` (`user_id`, `log_date`)");
    }

    private function seedDefaultCourses() {
        $defaults = [
            ['course_name' => 'Information Technology', 'course_code' => 'IT'],
            ['course_name' => 'Engineering', 'course_code' => 'ENGINEERING'],
            ['course_name' => 'Education', 'course_code' => 'EDUC'],
            ['course_name' => 'Bachelor of Industrial Technology', 'course_code' => 'BIT'],
            ['course_name' => 'Faculty of Hospitality and Tourism Management', 'course_code' => 'FHTM'],
            ['course_name' => 'Criminology', 'course_code' => 'CRIMINOLOGY'],
        ];

        foreach ($defaults as $course) {
            $check = $this->conn->prepare("SELECT COUNT(*) FROM courses WHERE course_name = :name OR course_code = :code");
            $check->execute([
                ':name' => $course['course_name'],
                ':code' => $course['course_code'],
            ]);

            if ((int)$check->fetchColumn() > 0) {
                continue;
            }

            $insert = $this->conn->prepare("INSERT INTO courses (course_name, course_code, status)
                VALUES (:name, :code, 'active')");
            $insert->execute([
                ':name' => $course['course_name'],
                ':code' => $course['course_code'],
            ]);
        }
    }

    private function addCourseMajorUniqueIfMissing() {
        if ($this->indexExists('majors', 'unique_course_major')) {
            return;
        }

        $duplicateStmt = $this->conn->query("SELECT COUNT(*) FROM (
            SELECT course_id, major_name
            FROM majors
            GROUP BY course_id, major_name
            HAVING COUNT(*) > 1
        ) duplicate_majors");

        if ((int)$duplicateStmt->fetchColumn() > 0) {
            return;
        }

        $this->conn->exec("CREATE UNIQUE INDEX `unique_course_major` ON `majors` (`course_id`, `major_name`)");
    }

    private function approvePendingDailyLogs() {
        $this->conn->exec("UPDATE daily_logs
            SET status = 'Approved',
                reviewed_at = COALESCE(reviewed_at, NOW())
            WHERE status = 'Pending'");
    }

    private function backfillRenderedMinutes() {
        $this->conn->exec("UPDATE daily_logs
            SET rendered_minutes = ROUND(COALESCE(hours_rendered, 0) * 60)
            WHERE COALESCE(rendered_minutes, 0) = 0
                AND COALESCE(hours_rendered, 0) > 0");
    }

    private function backfillFourPartAttendance() {
        $this->conn->exec("UPDATE daily_logs
            SET morning_time_in = COALESCE(morning_time_in, am_in),
                morning_time_out = COALESCE(morning_time_out, am_out),
                afternoon_time_in = COALESCE(afternoon_time_in, pm_in),
                afternoon_time_out = COALESCE(afternoon_time_out, pm_out)");

        $this->conn->exec("UPDATE daily_logs
            SET morning_time_in = COALESCE(morning_time_in, time_in),
                morning_time_out = COALESCE(morning_time_out, time_out),
                am_in = COALESCE(am_in, time_in),
                am_out = COALESCE(am_out, time_out)
            WHERE time_in IS NOT NULL
                AND time_out IS NOT NULL
                AND TIME_TO_SEC(time_in) < 43200
                AND TIME_TO_SEC(time_out) < 43200");

        $this->conn->exec("UPDATE daily_logs
            SET afternoon_time_in = COALESCE(afternoon_time_in, time_in),
                afternoon_time_out = COALESCE(afternoon_time_out, time_out),
                pm_in = COALESCE(pm_in, time_in),
                pm_out = COALESCE(pm_out, time_out)
            WHERE time_in IS NOT NULL
                AND time_out IS NOT NULL
                AND TIME_TO_SEC(time_in) >= 43200
                AND TIME_TO_SEC(time_out) >= 43200");

        $this->conn->exec("UPDATE daily_logs
            SET am_in = COALESCE(am_in, morning_time_in),
                am_out = COALESCE(am_out, morning_time_out),
                pm_in = COALESCE(pm_in, afternoon_time_in),
                pm_out = COALESCE(pm_out, afternoon_time_out),
                time_in = COALESCE(time_in, morning_time_in, afternoon_time_in),
                time_out = COALESCE(time_out, afternoon_time_out, morning_time_out)");

        $segmentExpression = "GREATEST(0,
            CASE
                WHEN morning_time_in IS NOT NULL
                    AND morning_time_out IS NOT NULL
                    AND morning_time_out > morning_time_in
                THEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(log_date, morning_time_in), TIMESTAMP(log_date, morning_time_out))
                ELSE 0
            END
            +
            CASE
                WHEN afternoon_time_in IS NOT NULL
                    AND afternoon_time_out IS NOT NULL
                    AND afternoon_time_out > afternoon_time_in
                THEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(log_date, afternoon_time_in), TIMESTAMP(log_date, afternoon_time_out))
                ELSE 0
            END)";

        $this->conn->exec("UPDATE daily_logs
            SET rendered_minutes = $segmentExpression,
                hours_rendered = ROUND(($segmentExpression) / 60, 2)
            WHERE (morning_time_in IS NOT NULL AND morning_time_out IS NOT NULL)
                OR (afternoon_time_in IS NOT NULL AND afternoon_time_out IS NOT NULL)");
    }

    private function seedDefaultMajors() {
        $defaults = [
            'IT' => ['MAJOR IN NETWORKING', 'MAJOR IN PROGRAMMING'],
            'ENGINEERING' => ['CIVIL ENGINEERING', 'COMPUTER ENGINEERING', 'MECHANICAL ENGINEERING', 'ELECTRICAL ENGINEERING'],
            'BIT' => ['HVACR', 'ELECTRONICS', 'DRAFTING', 'FOODTECH', 'FOOD PREP'],
            'FHTM' => ['HOTEL MANAGEMENT', 'TOURISM'],
            'EDUC' => ['BETLED', 'BEED'],
        ];

        foreach ($defaults as $courseCode => $majors) {
            $courseStmt = $this->conn->prepare("SELECT id FROM courses WHERE course_code = :code LIMIT 1");
            $courseStmt->execute([':code' => $courseCode]);
            $courseId = (int)$courseStmt->fetchColumn();
            if ($courseId <= 0) {
                continue;
            }

            foreach ($majors as $majorName) {
                $check = $this->conn->prepare("SELECT COUNT(*) FROM majors WHERE course_id = :course_id AND major_name = :major_name");
                $check->execute([
                    ':course_id' => $courseId,
                    ':major_name' => $majorName,
                ]);

                if ((int)$check->fetchColumn() > 0) {
                    continue;
                }

                $insert = $this->conn->prepare("INSERT INTO majors (course_id, major_name)
                    VALUES (:course_id, :major_name)");
                $insert->execute([
                    ':course_id' => $courseId,
                    ':major_name' => $majorName,
                ]);
            }
        }
    }

    private function addForeignKeysIfSafe() {
        $this->addForeignKeyIfSafe('fk_daily_logs_user', 'daily_logs', 'user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_daily_logs_reviewed_by', 'daily_logs', 'reviewed_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_activity_sessions_user', 'activity_sessions', 'user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_audit_logs_user', 'audit_logs', 'user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_notifications_user', 'notifications', 'user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_password_resets_user', 'password_resets', 'user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_users_approved_by', 'users', 'approved_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_users_archived_by', 'users', 'archived_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->addForeignKeyIfSafe('fk_majors_course', 'majors', 'course_id', 'courses', 'id', 'CASCADE', 'CASCADE');
    }

    private function addForeignKeyIfSafe($constraint, $table, $column, $referencedTable, $referencedColumn, $onDelete, $onUpdate) {
        if ($this->constraintExists($constraint)) {
            return;
        }

        if (!$this->foreignKeyColumnsCompatible($table, $column, $referencedTable, $referencedColumn)) {
            return;
        }

        if ($this->orphanCount($table, $column, $referencedTable, $referencedColumn) > 0) {
            return;
        }

        $allowedActions = ['CASCADE', 'SET NULL', 'RESTRICT', 'NO ACTION'];
        if (!in_array($onDelete, $allowedActions, true) || !in_array($onUpdate, $allowedActions, true)) {
            return;
        }

        $this->conn->exec("ALTER TABLE " . $this->quoteIdentifier($table) . "
            ADD CONSTRAINT " . $this->quoteIdentifier($constraint) . "
            FOREIGN KEY (" . $this->quoteIdentifier($column) . ") REFERENCES " . $this->quoteIdentifier($referencedTable) . "(" . $this->quoteIdentifier($referencedColumn) . ")
            ON DELETE $onDelete
            ON UPDATE $onUpdate");
    }

    private function foreignKeyColumnsCompatible($table, $column, $referencedTable, $referencedColumn) {
        $child = $this->columnMetadata($table, $column);
        $parent = $this->columnMetadata($referencedTable, $referencedColumn);

        return $child
            && $parent
            && strtolower($child['COLUMN_TYPE']) === strtolower($parent['COLUMN_TYPE']);
    }

    private function columnMetadata($table, $column) {
        $stmt = $this->conn->prepare("SELECT COLUMN_TYPE, IS_NULLABLE
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND COLUMN_NAME = :column");
        $stmt->execute([
            ':db' => $this->db_name,
            ':table' => $table,
            ':column' => $column,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function orphanCount($table, $column, $referencedTable, $referencedColumn) {
        $sql = "SELECT COUNT(*)
            FROM " . $this->quoteIdentifier($table) . " child_table
            LEFT JOIN " . $this->quoteIdentifier($referencedTable) . " parent_table
                ON child_table." . $this->quoteIdentifier($column) . " = parent_table." . $this->quoteIdentifier($referencedColumn) . "
            WHERE child_table." . $this->quoteIdentifier($column) . " IS NOT NULL
                AND parent_table." . $this->quoteIdentifier($referencedColumn) . " IS NULL";

        return (int)$this->conn->query($sql)->fetchColumn();
    }
}
?>
