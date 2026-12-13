<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/User.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$pageTitle = 'Sign In';
$error = '';
$email = '';
$userModel = new User($conn);

if (is_post()) {
    verify_csrf();
    $email = strtolower(sanitize_input($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Enter your email and password.';
    } else {
        $user = $userModel->authenticate($email, $password);
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
        }
        $error = 'Email or password is incorrect.';
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="auth-card">
    <div class="card-header"><i class="fa-solid fa-key"></i> Library Account Sign In</div>
    <div class="card-body">
        <div class="auth-brand"><i class="fa-solid fa-book-open"></i> STI eLM</div>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required></div>
            <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Sign in</button>
        </form>
        <p class="auth-note">New student? <a href="<?= e(url('auth/register.php')) ?>">Create an account</a>.</p>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
