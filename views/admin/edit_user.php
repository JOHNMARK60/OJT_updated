<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
require_role('admin');
csrf_bootstrap();

$db = (new Database())->getConnection();
$id = $_GET['id'] ?? null;
if (!$id) {
    $_SESSION['error'] = "User ID not found.";
    header("Location: user_management.php");
    exit();
}

$stmt = $db->prepare("SELECT * FROM users WHERE id = :id AND deleted_at IS NULL");
$stmt->execute([':id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    $_SESSION['error'] = "User not found.";
    header("Location: user_management.php");
    exit();
}

layout_head('Edit User | Admin');
dashboard_shell_start('admin', 'users', 'Edit User', 'Update account details and security settings.', $_SESSION['name'] ?? 'Administrator');
?>

<section class="grid gap-6 xl:grid-cols-[320px_1fr]">
    <aside class="rounded-2xl border border-slate-100 bg-white p-6 text-center shadow-sm">
        <div class="mx-auto grid h-32 w-32 place-items-center overflow-hidden rounded-2xl bg-green-100 text-green-700">
            <?php if (!empty($user['profile_pic'])): ?>
                <img src="<?= app_asset_profile($user['profile_pic']); ?>" alt="Profile" class="h-full w-full object-cover">
            <?php else: ?>
                <?= ui_icon('user', 'h-14 w-14'); ?>
            <?php endif; ?>
        </div>
        <h2 class="mt-4 text-lg font-bold text-slate-900"><?= h($user['name']); ?></h2>
        <p class="text-sm text-slate-500"><?= h($user['email']); ?></p>
        <div class="mt-4 flex justify-center"><?= status_badge($user['status'] ?? 'active'); ?></div>
        <a href="user_management.php" class="mt-6 inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('users', 'Back to Users'); ?></a>
    </aside>

    <div class="space-y-6">
        <form action="../../controllers/admin/update_user.php" method="POST" class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm" data-swal-confirm data-swal-title="Save user changes?" data-swal-text="This will update the selected account details." data-swal-icon="question" data-swal-confirm-text="Save changes">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int)$user['id']; ?>">
            <input type="hidden" name="return_to" value="../../views/admin/edit_user.php?id=<?= (int)$user['id']; ?>">
            <div class="mb-5">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('edit', 'h-5 w-5 text-green-600'); ?>Personal Information</h2>
                <p class="text-sm text-slate-500">Manage account identity, role, and access status.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700 md:col-span-2">Full Name
                    <input type="text" name="name" value="<?= h($user['name']); ?>" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700 md:col-span-2">Email Address
                    <input type="email" name="email" value="<?= h($user['email']); ?>" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Role
                    <select name="role" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                        <option value="student" <?= $user['role'] === 'student' ? 'selected' : ''; ?>>Student</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Status
                    <select name="status" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                        <option value="approved" <?= ($user['status'] ?? 'active') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="pending" <?= ($user['status'] ?? 'active') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="rejected" <?= ($user['status'] ?? 'active') === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="active" <?= ($user['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active (Legacy)</option>
                        <option value="inactive" <?= ($user['status'] ?? 'active') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </label>
            </div>
            <div class="mt-6 flex justify-end">
                <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('save', 'Save Changes'); ?></button>
            </div>
        </form>

        <form action="../../controllers/user/change_password.php" method="POST" class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm" data-swal-confirm data-swal-title="Update password?" data-swal-text="This will replace the current password for this account." data-swal-icon="warning" data-swal-confirm-text="Update password" data-swal-confirm-color="#0f172a">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int)$user['id']; ?>">
            <div class="mb-5">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('lock', 'h-5 w-5 text-green-600'); ?>Security</h2>
                <p class="text-sm text-slate-500">Set a new password for this account.</p>
            </div>
            <label class="block text-sm font-semibold text-slate-700">New Password
                <input type="password" name="password" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="At least 8 characters">
            </label>
            <div class="mt-6 flex justify-end">
                <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('key', 'Update Password'); ?></button>
            </div>
        </form>
    </div>
</section>

<?php dashboard_shell_end(); ?>
