<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/ui_helper.php";
require_role('admin');

$db = (new Database())->getConnection();
$search = trim($_GET['search'] ?? '');
$course = $_GET['course'] ?? 'All';
$courses = [
    'All' => 'All Courses',
    'IT' => 'Information Technology',
    'ENGINEERING' => 'Engineering',
    'EDUC' => 'Education',
    'BIT' => 'BIT',
    'FHTM' => 'FHTM',
    'CRIMINOLOGY' => 'Criminology',
];
if (!array_key_exists($course, $courses)) {
    $course = 'All';
}

$where = [];
$params = [];
if ($search !== '') {
    $where[] = "(a.action LIKE :search OR a.details LIKE :search OR u.name LIKE :search OR u.email LIKE :search OR u.student_id LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($course !== 'All') {
    $where[] = "(u.course = :course OR u.course = :course_label)";
    $params[':course'] = $course;
    $params[':course_label'] = $courses[$course];
}

$sql = "SELECT a.*, u.name, u.email, u.student_id, u.course
        FROM audit_logs a
        LEFT JOIN users u ON u.id = a.user_id";
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY a.created_at DESC LIMIT 200";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

layout_head('Audit Logs | Admin');
dashboard_shell_start('admin', 'audit', 'Audit Logs', 'Review and filter recent important system actions.', $_SESSION['name'] ?? 'Administrator');
?>

<form method="GET" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[260px_150px]">
    <input type="hidden" name="search" value="<?= h($search); ?>">
    <select name="course" class="rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        <?php foreach ($courses as $value => $label): ?>
            <option value="<?= h($value); ?>" <?= $course === $value ? 'selected' : ''; ?>><?= h($label); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('filter', 'Filter'); ?></button>
</form>

<section class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('shield', 'h-5 w-5 text-green-600'); ?>System Activity</h2>
            <p class="text-sm text-slate-500">Showing <?= count($logs); ?> audit entr<?= count($logs) === 1 ? 'y' : 'ies'; ?><?= $course !== 'All' ? ' for ' . h($courses[$course]) : ''; ?>.</p>
        </div>
        <a href="admin_dashboard.php" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('dashboard', 'Dashboard'); ?></a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-4">Time</th>
                    <th class="px-5 py-4">User</th>
                    <th class="px-5 py-4">Course</th>
                    <th class="px-5 py-4">Action</th>
                    <th class="px-5 py-4">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$logs): ?>
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No audit records found.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="px-5 py-4 text-slate-600"><?= h($log['created_at']); ?></td>
                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-800"><?= h($log['name'] ?? 'System'); ?></div>
                            <?php if (!empty($log['student_id'])): ?><div class="text-xs text-slate-500"><?= h($log['student_id']); ?></div><?php endif; ?>
                        </td>
                        <td class="px-5 py-4 text-slate-600"><?= h($log['course'] ?: 'N/A'); ?></td>
                        <td class="px-5 py-4"><span class="inline-flex items-center gap-2 font-semibold text-slate-900"><?= ui_icon('shield', 'h-4 w-4 text-green-600'); ?><?= h($log['action']); ?></span></td>
                        <td class="max-w-xl px-5 py-4 text-slate-600"><?= h($log['details'] ?? ''); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php dashboard_shell_end(); ?>
