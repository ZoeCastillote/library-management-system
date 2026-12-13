<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/User.php';
require_login();

$user = current_user();
$pageTitle = 'Account Settings';
$error = '';
$userModel = new User($conn);

if (is_post()) {
    verify_csrf();
    $action = sanitize_input($_POST['action'] ?? 'profile');

    if ($action === 'profile') {
        $name = sanitize_input($_POST['name'] ?? '');
        $email = strtolower(sanitize_input($_POST['email'] ?? ''));
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } else {
            $existingUser = $userModel->findByEmail($email);
            if ($existingUser && (int) $existingUser['id'] !== (int) $user['id']) {
                $error = 'That email address is already in use.';
            } elseif ($newPassword !== '' && (strlen($newPassword) < 8 || $newPassword !== $confirmPassword)) {
                $error = 'A new password must be at least 8 characters and match its confirmation.';
            } elseif ($userModel->updateProfile((int) $user['id'], $name, $email)) {
                if ($newPassword !== '' && !$userModel->updatePassword((int) $user['id'], $newPassword)) {
                    $error = 'Profile saved, but the password could not be updated.';
                } else {
                    $_SESSION['user']['name'] = $name;
                    $_SESSION['user']['email'] = $email;
                    $user = current_user();
                    set_flash('success', 'Profile settings saved.');
                    redirect('settings.php');
                }
            } else {
                $error = 'Profile could not be saved.';
            }
        }
    } elseif ($action === 'site' && $user['role'] === 'admin') {
        $siteName = sanitize_input($_POST['site_name'] ?? '');
        $libraryHours = sanitize_input($_POST['library_hours'] ?? '');
        $loanDays = (int) ($_POST['loan_period_days'] ?? LOAN_PERIOD_DAYS);

        if (empty($siteName) || empty($libraryHours) || $loanDays < 1 || $loanDays > 90) {
            $error = 'Enter a site name, library hours, and a loan period from 1 to 90 days.';
        } else {
            $settings = ['site_name' => $siteName, 'library_hours' => $libraryHours, 'loan_period_days' => (string) $loanDays];
            $saveOk = true;
            mysqli_begin_transaction($conn);
            foreach ($settings as $key => $value) {
                $stmt = mysqli_prepare($conn, 'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?');
                if (!$stmt) {
                    $saveOk = false;
                    break;
                }
                mysqli_stmt_bind_param($stmt, 'sss', $key, $value, $value);
                $saved = mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                if (!$saved) {
                    $saveOk = false;
                    break;
                }
            }

            if ($saveOk) {
                mysqli_commit($conn);
                set_flash('success', 'Library settings updated.');
                redirect('settings.php');
            }
            mysqli_rollback($conn);
            $error = 'Library settings could not be saved.';
        }
    } else {
        $error = 'You are not allowed to change that setting.';
    }
}

$siteName = get_setting($conn, 'site_name', APP_NAME);
$libraryHours = get_setting($conn, 'library_hours', 'Monday to Friday, 8:00 AM - 5:00 PM');
$loanDays = (int) get_setting($conn, 'loan_period_days', (string) LOAN_PERIOD_DAYS);

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><h1>Account Settings</h1><p>Update your account details and, for administrators, library preferences.</p></div></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-user-gear"></i> My Profile</div>
    <div class="card-body">
        <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="profile">
            <div class="field"><label for="name">Full name</label><input id="name" name="name" maxlength="120" value="<?= e($user['name']) ?>" required></div>
            <div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" maxlength="190" value="<?= e($user['email']) ?>" required></div>
            <div class="field"><label for="new_password">New password (optional)</label><input id="new_password" type="password" name="new_password" minlength="8" autocomplete="new-password"></div>
            <div class="field"><label for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" minlength="8" autocomplete="new-password"></div>
            <div class="field-full"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save profile</button></div>
        </form>
    </div>
</div>
<?php if ($user['role'] === 'admin'): ?>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-sliders"></i> Library Settings</div>
    <div class="card-body">
        <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="site">
            <div class="field"><label for="site_name">Library name</label><input id="site_name" name="site_name" maxlength="100" value="<?= e($siteName) ?>" required></div>
            <div class="field"><label for="loan_period_days">Loan period (days)</label><input id="loan_period_days" type="number" name="loan_period_days" min="1" max="90" value="<?= $loanDays ?>" required></div>
            <div class="field field-full"><label for="library_hours">Library hours</label><input id="library_hours" name="library_hours" maxlength="200" value="<?= e($libraryHours) ?>" required></div>
            <div class="field-full"><button class="btn btn-yellow" type="submit"><i class="fa-solid fa-gear"></i> Save library settings</button></div>
        </form>
        <p class="muted">The standard overdue fine remains ₱<?= number_format(DAILY_FINE_RATE, 2) ?> per day.</p>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
