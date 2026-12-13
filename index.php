<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$user = current_user();
if ($user) {
    redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}
redirect('auth/login.php');
