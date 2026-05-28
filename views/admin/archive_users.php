<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('admin');
csrf_bootstrap();

$db = (new Database())->getConnection();
$search = trim($_GET['search'] ?? '');
$role = $_GET['role'] ?? 'All';

if (!in_array($role, ['All', 'student', 'admin'], true)) {
    $role = 'All';
}

$where = ["u.deleted_at IS NOT NULL"];
$params = [];
if ($search !== '') {
    $where[] = "(u.name LIKE :search OR u.email LIKE :search OR u.student_id LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($role !== 'All') {
    $where[] = "u.role = :role";
    $params[':role'] = $role;
}

$stmt = $db->prepare("SELECT u.*, admin.name AS archived_by_name
    FROM users u
    LEFT JOIN users admin ON admin.id = u.archived_by
    WHERE " . implode(' AND ', $where) . "
    ORDER BY COALESCE(u.archived_at, u.deleted_at) DESC, u.id DESC");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$selectedUser = null;
$selectedLogs = [];
$selectedSessions = [];

if ($selectedId > 0) {
    $detail = $db->prepare("SELECT u.*, admin.name AS archived_by_name
        FROM users u
        LEFT JOIN users admin ON admin.id = u.archived_by
        WHERE u.id = :id AND u.deleted_at IS NOT NULL
        LIMIT 1");
    $detail->execute([':id' => $selectedId]);
    $selectedUser = $detail->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($selectedUser) {
        $logStmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid ORDER BY log_date DESC, id DESC LIMIT 20");
        $logStmt->execute([':uid' => $selectedId]);
        $selectedLogs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

        $sessionStmt = $db->prepare("SELECT * FROM activity_sessions WHERE user_id = :uid ORDER BY login_time DESC, id DESC LIMIT 20");
        $sessionStmt->execute([':uid' => $selectedId]);
        $selectedSessions = $sessionStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

layout_head('Archive Users | OJT');
dashboard_shell_start('admin', 'archive', 'Archive Users', 'View archived accounts, inspect retained records, and restore access.', $_SESSION['name'] ?? 'Administrator');
?>

<form method="GET" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[180px_150px]">
    <?php if ($search !== ''): ?>
        <input type="hidden" name="search" value="<?= h($search); ?>">
    <?php endif; ?>
    <select name="role" class="rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        <?php foreach (['All' => 'All Roles', 'student' => 'Students', 'admin' => 'Admins'] as $value => $label): ?>
            <option value="<?= h($value); ?>" <?= $role === $value ? 'selected' : ''; ?>><?= h($label); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('filter', 'Filter'); ?></button>
</form>

<section class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('history', 'h-5 w-5 text-amber-600'); ?>Archived Accounts</h2>
                <p class="text-sm text-slate-500"><?= count($users); ?> archived account<?= count($users) === 1 ? '' : 's'; ?> found.</p>
            </div>
            <a href="user_management.php" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('users', 'Active Users'); ?></a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[820px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-6 py-4">Name</th>
                        <th class="px-6 py-4">Role</th>
                        <th class="px-6 py-4">Course / ID</th>
                        <th class="px-6 py-4">Archived</th>
                        <th class="w-[190px] px-6 py-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$users): ?>
                        <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No archived users found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800"><?= h($row['name']); ?></div>
                                <div class="text-xs text-slate-500"><?= h($row['email']); ?></div>
                            </td>
                            <td class="px-6 py-4"><?= h(ucfirst($row['role'])); ?></td>
                            <td class="px-6 py-4">
                                <div class="text-slate-700"><?= h($row['course'] ?: 'Not set'); ?></div>
                                <div class="text-xs text-slate-500"><?= h($row['student_id'] ?: 'No student ID'); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800"><?= h($row['archived_at'] ?: $row['deleted_at']); ?></div>
                                <div class="text-xs text-slate-500">By <?= h($row['archived_by_name'] ?: 'System'); ?></div>
                            </td>
                            <td class="w-[190px] px-6 py-4 align-top">
                                <div class="grid min-w-[10rem] grid-cols-2 gap-2">
                                    <a href="archive_users.php?<?= h(http_build_query(array_filter(['search' => $search, 'role' => $role !== 'All' ? $role : null, 'id' => (int)$row['id']]))); ?>" class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 ring-1 ring-green-100"><?= icon_label('file', 'Details', 'h-3.5 w-3.5'); ?></a>
                                    <form method="POST" action="../../controllers/admin/restore_user.php" class="contents" data-swal-confirm data-swal-title="Restore this user?" data-swal-text="The account will return to active user lists and can sign in again." data-swal-icon="question" data-swal-confirm-text="Restore user">
                                        <?= csrf_field(); ?>
                                        <input type="hidden" name="id" value="<?= (int)$row['id']; ?>">
                                        <button class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white"><?= icon_label('check', 'Restore', 'h-3.5 w-3.5'); ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="space-y-5">
        <?php if (!$selectedUser): ?>
            <div class="rounded-2xl border border-slate-100 bg-white p-6 text-center shadow-sm">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-amber-100 text-amber-700"><?= ui_icon('history', 'h-6 w-6'); ?></div>
                <h2 class="mt-4 text-base font-bold text-slate-900">Archive Details</h2>
                <p class="mt-2 text-sm text-slate-500">Select an archived user to review profile data, retained logs, and timer sessions.</p>
            </div>
        <?php else: ?>
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900"><?= h($selectedUser['name']); ?></h2>
                        <p class="text-sm text-slate-500"><?= h($selectedUser['email']); ?></p>
                    </div>
                    <?= status_badge('archived'); ?>
                </div>
                <dl class="mt-5 grid gap-3 text-sm">
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Student ID</dt><dd class="mt-1 font-semibold text-slate-900"><?= h($selectedUser['student_id'] ?: 'Not set'); ?></dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Course / Major</dt><dd class="mt-1 font-semibold text-slate-900"><?= h(trim(($selectedUser['course'] ?: 'Not set') . ' ' . ($selectedUser['major'] ? '/ ' . $selectedUser['major'] : ''))); ?></dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Contact</dt><dd class="mt-1 font-semibold text-slate-900"><?= h($selectedUser['contact'] ?: 'Not set'); ?></dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Archived</dt><dd class="mt-1 font-semibold text-slate-900"><?= h($selectedUser['archived_at'] ?: $selectedUser['deleted_at']); ?> by <?= h($selectedUser['archived_by_name'] ?: 'System'); ?></dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Reason</dt><dd class="mt-1 text-slate-700"><?= h($selectedUser['archive_reason'] ?: 'No reason provided.'); ?></dd></div>
                </dl>
                <form method="POST" action="../../controllers/admin/restore_user.php" class="mt-5" data-swal-confirm data-swal-title="Restore this user?" data-swal-text="The account will return to active user lists and can sign in again." data-swal-icon="question" data-swal-confirm-text="Restore user">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= (int)$selectedUser['id']; ?>">
                    <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('check', 'Restore Account'); ?></button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('clipboard', 'h-5 w-5 text-green-600'); ?>Retained Logs</h3>
                    <p class="text-sm text-slate-500"><?= count($selectedLogs); ?> recent log<?= count($selectedLogs) === 1 ? '' : 's'; ?> shown.</p>
                </div>
                <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                    <?php if (!$selectedLogs): ?>
                        <div class="px-5 py-8 text-center text-sm text-slate-500">No daily logs found.</div>
                    <?php endif; ?>
                    <?php foreach ($selectedLogs as $log): ?>
                        <div class="px-5 py-4 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="font-semibold text-slate-800"><?= h(date('M d, Y', strtotime($log['log_date']))); ?></span>
                                <?= status_badge($log['status']); ?>
                            </div>
                            <p class="mt-2 line-clamp-2 text-slate-600"><?= h($log['task_done'] ?: $log['activity']); ?></p>
                            <div class="mt-2 text-xs font-semibold text-green-700"><?= h(dtr_format_minutes(dtr_log_rendered_minutes($log))); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('clock', 'h-5 w-5 text-green-600'); ?>Timer Sessions</h3>
                    <p class="text-sm text-slate-500"><?= count($selectedSessions); ?> recent session<?= count($selectedSessions) === 1 ? '' : 's'; ?> shown.</p>
                </div>
                <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                    <?php if (!$selectedSessions): ?>
                        <div class="px-5 py-8 text-center text-sm text-slate-500">No timer sessions found.</div>
                    <?php endif; ?>
                    <?php foreach ($selectedSessions as $session): ?>
                        <div class="px-5 py-4 text-sm">
                            <div class="font-semibold text-slate-800"><?= h($session['login_time']); ?></div>
                            <div class="text-xs text-slate-500">Out: <?= h($session['logout_time'] ?: 'Open'); ?> | <?= h($session['status']); ?></div>
                            <div class="mt-2 text-xs font-semibold text-green-700"><?= h(dtr_format_minutes(dtr_minutes_from_seconds((int)$session['duration_seconds']))); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </aside>
</section>

<?php dashboard_shell_end(); ?>
