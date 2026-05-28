<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/course_helper.php";

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error_msg'] = "Invalid form token. Please try again.";
    header("Location: ../../views/admin/course_management.php");
    exit();
}

$db = (new Database())->getConnection();
ensure_courses_table($db);

$action = $_POST['action'] ?? '';
$courseId = (int)($_POST['id'] ?? 0);
$returnTo = '../../views/admin/course_management.php';

function redirect_course_management() {
    header("Location: ../../views/admin/course_management.php");
    exit();
}

try {
    if (in_array($action, ['create_major', 'update_major', 'delete_major'], true)) {
        $majorId = (int)($_POST['major_id'] ?? 0);
        $majorName = trim(preg_replace('/\s+/', ' ', (string)($_POST['major_name'] ?? '')));

        if ($action === 'create_major') {
            if ($courseId <= 0 || $majorName === '') {
                $_SESSION['error_msg'] = "Course and major name are required.";
                redirect_course_management();
            }

            $course = $db->prepare("SELECT id, course_name FROM courses WHERE id = :id LIMIT 1");
            $course->execute([':id' => $courseId]);
            $courseRow = $course->fetch(PDO::FETCH_ASSOC);
            if (!$courseRow) {
                $_SESSION['error_msg'] = "Course not found.";
                redirect_course_management();
            }

            if (course_major_duplicate_exists($db, $courseId, $majorName)) {
                $_SESSION['error_msg'] = "This major already exists under the selected course.";
                redirect_course_management();
            }

            $stmt = $db->prepare("INSERT INTO majors (course_id, major_name) VALUES (:course_id, :major_name)");
            $stmt->execute([
                ':course_id' => $courseId,
                ':major_name' => $majorName,
            ]);
            audit_log($db, $_SESSION['user_id'], 'create_major', 'Created major: ' . $majorName);
            $_SESSION['success_msg'] = "Major added successfully.";
            redirect_course_management();
        }

        if ($majorId <= 0) {
            $_SESSION['error_msg'] = "Major not found.";
            redirect_course_management();
        }

        $currentMajor = $db->prepare("SELECT m.*, c.course_name
            FROM majors m
            JOIN courses c ON c.id = m.course_id
            WHERE m.id = :id
            LIMIT 1");
        $currentMajor->execute([':id' => $majorId]);
        $major = $currentMajor->fetch(PDO::FETCH_ASSOC);
        if (!$major) {
            $_SESSION['error_msg'] = "Major not found.";
            redirect_course_management();
        }

        if ($action === 'update_major') {
            if ($majorName === '') {
                $_SESSION['error_msg'] = "Major name is required.";
                redirect_course_management();
            }

            if (course_major_duplicate_exists($db, (int)$major['course_id'], $majorName, $majorId)) {
                $_SESSION['error_msg'] = "This major already exists under the selected course.";
                redirect_course_management();
            }

            $stmt = $db->prepare("UPDATE majors SET major_name = :major_name, updated_at = NOW() WHERE id = :id");
            $stmt->execute([
                ':major_name' => $majorName,
                ':id' => $majorId,
            ]);

            $syncUsers = $db->prepare("UPDATE users
                SET major = :new_major, updated_at = NOW()
                WHERE course IN (
                    SELECT course_code FROM courses WHERE id = :course_id_code
                    UNION
                    SELECT course_name FROM courses WHERE id = :course_id_name
                )
                AND major = :old_major");
            $syncUsers->execute([
                ':new_major' => $majorName,
                ':course_id_code' => (int)$major['course_id'],
                ':course_id_name' => (int)$major['course_id'],
                ':old_major' => $major['major_name'],
            ]);

            audit_log($db, $_SESSION['user_id'], 'update_major', 'Updated major ID ' . $majorId);
            $_SESSION['success_msg'] = "Major updated successfully.";
            redirect_course_management();
        }

        if ($action === 'delete_major') {
            $delete = $db->prepare("DELETE FROM majors WHERE id = :id");
            $delete->execute([':id' => $majorId]);
            audit_log($db, $_SESSION['user_id'], 'delete_major', 'Deleted major ID ' . $majorId);
            $_SESSION['success_msg'] = "Major deleted successfully.";
            redirect_course_management();
        }
    }

    if (in_array($action, ['create', 'update'], true)) {
        $name = trim(preg_replace('/\s+/', ' ', (string)($_POST['course_name'] ?? '')));
        $code = strtoupper(trim(preg_replace('/\s+/', ' ', (string)($_POST['course_code'] ?? ''))));
        $status = $_POST['status'] ?? 'active';

        if ($name === '') {
            $_SESSION['error_msg'] = "Course name is required.";
            redirect_course_management();
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $_SESSION['error_msg'] = "Invalid course status.";
            redirect_course_management();
        }

        if ($code !== '' && !preg_match('/^[A-Z0-9 -]{2,40}$/', $code)) {
            $_SESSION['error_msg'] = "Course code can use letters, numbers, spaces, and hyphens only.";
            redirect_course_management();
        }

        if (course_duplicate_exists($db, $name, $code, $action === 'update' ? $courseId : null)) {
            $_SESSION['error_msg'] = "Course name or course code already exists.";
            redirect_course_management();
        }

        if ($action === 'create') {
            $stmt = $db->prepare("INSERT INTO courses (course_name, course_code, status)
                VALUES (:name, :code, :status)");
            $stmt->execute([
                ':name' => $name,
                ':code' => $code !== '' ? $code : null,
                ':status' => $status,
            ]);
            audit_log($db, $_SESSION['user_id'], 'create_course', 'Created course: ' . $name);
            $_SESSION['success_msg'] = "Course added successfully.";
            redirect_course_management();
        }

        if ($courseId <= 0) {
            $_SESSION['error_msg'] = "Course not found.";
            redirect_course_management();
        }

        $current = $db->prepare("SELECT * FROM courses WHERE id = :id LIMIT 1");
        $current->execute([':id' => $courseId]);
        $course = $current->fetch(PDO::FETCH_ASSOC);
        if (!$course) {
            $_SESSION['error_msg'] = "Course not found.";
            redirect_course_management();
        }

        $oldValue = course_option_value($course);
        $oldName = (string)$course['course_name'];
        $oldCode = (string)($course['course_code'] ?? '');
        $newValue = $code !== '' ? $code : $name;

        $db->beginTransaction();
        $stmt = $db->prepare("UPDATE courses
            SET course_name = :name,
                course_code = :code,
                status = :status,
                updated_at = NOW()
            WHERE id = :id");
        $stmt->execute([
            ':name' => $name,
            ':code' => $code !== '' ? $code : null,
            ':status' => $status,
            ':id' => $courseId,
        ]);

        if ($oldValue !== $newValue) {
            $syncValues = array_values(array_unique(array_filter([$oldValue, $oldName, $oldCode], fn($value) => trim((string)$value) !== '')));
            if ($syncValues) {
                $placeholders = implode(',', array_fill(0, count($syncValues), '?'));
                $syncUsers = $db->prepare("UPDATE users SET course = ?, updated_at = NOW() WHERE course IN ($placeholders)");
                $syncUsers->execute(array_merge([$newValue], $syncValues));
            }
        }

        $db->commit();
        audit_log($db, $_SESSION['user_id'], 'update_course', 'Updated course ID ' . $courseId);
        $_SESSION['success_msg'] = "Course updated successfully.";
        redirect_course_management();
    }

    if ($action === 'toggle') {
        if ($courseId <= 0) {
            $_SESSION['error_msg'] = "Course not found.";
            redirect_course_management();
        }

        $stmt = $db->prepare("SELECT status FROM courses WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $courseId]);
        $currentStatus = $stmt->fetchColumn();
        if (!$currentStatus) {
            $_SESSION['error_msg'] = "Course not found.";
            redirect_course_management();
        }

        $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
        $update = $db->prepare("UPDATE courses SET status = :status, updated_at = NOW() WHERE id = :id");
        $update->execute([
            ':status' => $newStatus,
            ':id' => $courseId,
        ]);

        audit_log($db, $_SESSION['user_id'], 'toggle_course', 'Set course ID ' . $courseId . ' to ' . $newStatus);
        $_SESSION['success_msg'] = $newStatus === 'active' ? "Course activated." : "Course deactivated.";
        redirect_course_management();
    }

    if ($action === 'delete') {
        if ($courseId <= 0) {
            $_SESSION['error_msg'] = "Course not found.";
            redirect_course_management();
        }

        $stmt = $db->prepare("SELECT * FROM courses WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $courseId]);
        $course = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$course) {
            $_SESSION['error_msg'] = "Course not found.";
            redirect_course_management();
        }

        $values = array_values(array_unique(array_filter([
            course_option_value($course),
            $course['course_name'],
            $course['course_code'] ?? '',
        ], fn($value) => trim((string)$value) !== '')));
        $placeholders = implode(',', array_fill(0, count($values), '?'));
        $usage = $db->prepare("SELECT COUNT(*) FROM users WHERE course IN ($placeholders)");
        $usage->execute($values);
        if ((int)$usage->fetchColumn() > 0) {
            $_SESSION['error_msg'] = "This course is assigned to users. Deactivate it instead of deleting.";
            redirect_course_management();
        }

        $deleteMajors = $db->prepare("DELETE FROM majors WHERE course_id = :id");
        $deleteMajors->execute([':id' => $courseId]);

        $delete = $db->prepare("DELETE FROM courses WHERE id = :id");
        $delete->execute([':id' => $courseId]);
        audit_log($db, $_SESSION['user_id'], 'delete_course', 'Deleted course ID ' . $courseId);
        $_SESSION['success_msg'] = "Course deleted successfully.";
        redirect_course_management();
    }

    $_SESSION['error_msg'] = "Invalid course action.";
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $_SESSION['error_msg'] = "Course action failed: " . $e->getMessage();
}

header("Location: " . $returnTo);
exit();
