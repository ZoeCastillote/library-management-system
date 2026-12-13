<?php
declare(strict_types=1);

// Keep input tidy and escape output separately
function sanitize_input($data): string
{
    return trim(stripslashes((string) $data));
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    return APP_BASE_URL . ($cleanPath !== '' ? '/' . $cleanPath : '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');

    if ($submitted === '' || $stored === '' || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        exit('Invalid form token. Refresh the page and try again.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $message = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $message;
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): void
{
    if (current_user() === null) {
        set_flash('warning', 'Please sign in to continue.');
        redirect('auth/login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    $user = current_user();

    if ($user === null || $user['role'] !== $role) {
        http_response_code(403);
        exit('You do not have permission to view this page.');
    }
}

function date_difference_days(string $fromDate, string $toDate): int
{
    $from = new DateTimeImmutable($fromDate);
    $to = new DateTimeImmutable($toDate);
    return (int) $from->diff($to)->format('%r%a');
}

function calculate_fine(string $dueDate, ?string $returnDate = null): float
{
    $actualDate = $returnDate ?: date('Y-m-d');
    $lateDays = max(0, date_difference_days($dueDate, $actualDate));
    return round($lateDays * DAILY_FINE_RATE, 2);
}

function format_datetime(?string $value, string $format = 'M d, Y h:i A'): string
{
    if (empty($value)) {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date($format, $timestamp) : '—';
}

function get_setting(mysqli $db, string $key, string $fallback = ''): string
{
    $stmt = mysqli_prepare($db, 'SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    if (!$stmt) {
        return $fallback;
    }

    mysqli_stmt_bind_param($stmt, 's', $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $row ? (string) $row['setting_value'] : $fallback;
}

function nav_active(string $path): string
{
    $currentPath = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
    return strpos($currentPath, $path) !== false ? 'active' : '';
}

function status_class(string $status): string
{
    $classes = [
        'pending' => 'status-pending',
        'approved' => 'status-approved',
        'rejected' => 'status-rejected',
        'returned' => 'status-returned',
        'completed' => 'status-completed'
    ];

    return $classes[$status] ?? 'status-default';
}
