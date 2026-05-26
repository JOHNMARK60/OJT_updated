<?php

function course_defaults() {
    return [
        ['course_name' => 'Information Technology', 'course_code' => 'IT'],
        ['course_name' => 'Engineering', 'course_code' => 'ENGINEERING'],
        ['course_name' => 'Education', 'course_code' => 'EDUC'],
        ['course_name' => 'Bachelor of Industrial Technology', 'course_code' => 'BIT'],
        ['course_name' => 'Faculty of Hospitality and Tourism Management', 'course_code' => 'FHTM'],
        ['course_name' => 'Criminology', 'course_code' => 'CRIMINOLOGY'],
    ];
}

function course_add_column_if_missing(PDO $db, $table, $column, $definition) {
    $stmt = $db->prepare("SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column");
    $stmt->execute([
        ':table' => $table,
        ':column' => $column,
    ]);

    if ((int)$stmt->fetchColumn() === 0) {
        $db->exec("ALTER TABLE `" . str_replace("`", "``", $table) . "`
            ADD COLUMN `" . str_replace("`", "``", $column) . "` " . $definition);
    }
}

function ensure_courses_table(PDO $db) {
    $db->exec("CREATE TABLE IF NOT EXISTS courses (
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

    course_add_column_if_missing($db, 'courses', 'course_name', "VARCHAR(160) NOT NULL");
    course_add_column_if_missing($db, 'courses', 'course_code', "VARCHAR(40) NULL");
    course_add_column_if_missing($db, 'courses', 'status', "VARCHAR(20) NOT NULL DEFAULT 'active'");
    course_add_column_if_missing($db, 'courses', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    course_add_column_if_missing($db, 'courses', 'updated_at', "DATETIME NULL");

    foreach (course_defaults() as $course) {
        $code = $course['course_code'] ?: null;
        $checkSql = "SELECT COUNT(*) FROM courses WHERE course_name = :name";
        $params = [':name' => $course['course_name']];
        if ($code !== null) {
            $checkSql .= " OR course_code = :code";
            $params[':code'] = $code;
        }

        $check = $db->prepare($checkSql);
        $check->execute($params);
        if ((int)$check->fetchColumn() > 0) {
            continue;
        }

        $insert = $db->prepare("INSERT INTO courses (course_name, course_code, status)
            VALUES (:name, :code, 'active')");
        $insert->execute([
            ':name' => $course['course_name'],
            ':code' => $code,
        ]);
    }
}

function course_options(PDO $db, $activeOnly = true) {
    ensure_courses_table($db);
    $where = $activeOnly ? "WHERE status = 'active'" : '';
    $stmt = $db->query("SELECT * FROM courses $where ORDER BY status ASC, course_name ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function course_option_value(array $course) {
    return trim((string)($course['course_code'] ?? '')) !== ''
        ? (string)$course['course_code']
        : (string)$course['course_name'];
}

function course_display_label(array $course) {
    $name = (string)($course['course_name'] ?? '');
    $code = trim((string)($course['course_code'] ?? ''));
    return $code !== '' ? $name . ' (' . $code . ')' : $name;
}

function course_find_by_value(PDO $db, $value, $activeOnly = true) {
    ensure_courses_table($db);
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    $sql = "SELECT * FROM courses WHERE (course_code = :value OR course_name = :value)";
    if ($activeOnly) {
        $sql .= " AND status = 'active'";
    }
    $sql .= " LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->execute([':value' => $value]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function course_labels_by_value(PDO $db) {
    $labels = [];
    foreach (course_options($db, false) as $course) {
        $labels[course_option_value($course)] = course_display_label($course);
        $labels[(string)$course['course_name']] = course_display_label($course);
    }
    return $labels;
}

function course_duplicate_exists(PDO $db, $name, $code = '', $excludeId = null) {
    ensure_courses_table($db);
    $name = trim((string)$name);
    $code = trim((string)$code);
    $params = [':name' => $name];
    $where = ["course_name = :name"];

    if ($code !== '') {
        $where[] = "course_code = :code";
        $params[':code'] = $code;
    }

    $sql = "SELECT COUNT(*) FROM courses WHERE (" . implode(' OR ', $where) . ")";
    if ($excludeId !== null) {
        $sql .= " AND id != :id";
        $params[':id'] = (int)$excludeId;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() > 0;
}
