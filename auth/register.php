<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/User.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$pageTitle = 'Create Student Account';
$error = '';
$name = '';
$email = '';
$userModel = new User($conn);

if (is_post()) {
    verify_csrf();
    $name = sanitize_input($_POST['name'] ?? '');
    $email = strtolower(sanitize_input($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = 'Please complete all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'The password confirmation does not match.';
    } elseif ($userModel->findByEmail($email)) {
        $error = 'That email address is already registered.';
    } elseif ($userModel->create($name, $email, $password)) {
        set_flash('success', 'Account created. You can now sign in.');
        redirect('auth/login.php');
    } else {
        $error = 'Account could not be created. Please try again.';
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="auth-card">
    <div class="card-header"><i class="fa-solid fa-user-plus"></i> Student Registration</div>
    <div class="card-body">
        <div class="auth-brand"><i class="fa-solid fa-book-open"></i> STI eLM</div>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field"><label for="name">Full name</label><input id="name" name="name" value="<?= e($name) ?>" maxlength="120" required></div>
            <div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="<?= e($email) ?>" maxlength="190" required></div>
            <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" minlength="8" required></div>
            <div class="field"><label for="confirm_password">Confirm password</label><input id="confirm_password" type="password" name="confirm_password" minlength="8" required></div>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-user-check"></i> Create account</button>
        </form>
        <p class="auth-note">Already registered? <a href="<?= e(url('auth/login.php')) ?>">Sign in here</a>.</p>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
