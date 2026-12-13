<?php
$pageTitle = $pageTitle ?? APP_NAME;
$loggedInUser = current_user();
$flashMessage = get_flash();
$siteName = get_setting($conn, 'site_name', APP_NAME);
$navItems = [];

if ($loggedInUser && $loggedInUser['role'] === 'admin') {
    $navItems = [
        ['label' => 'Dashboard', 'path' => 'admin/dashboard.php', 'icon' => 'fa-chart-line'],
        ['label' => 'Manage Books', 'path' => 'admin/manage_books.php', 'icon' => 'fa-book'],
        ['label' => 'Borrow Requests', 'path' => 'admin/borrow_requests.php', 'icon' => 'fa-arrow-right-arrow-left'],
        ['label' => 'Appointments', 'path' => 'admin/appointments.php', 'icon' => 'fa-calendar-check'],
        ['label' => 'Reports', 'path' => 'admin/reports.php', 'icon' => 'fa-chart-column']
    ];
} elseif ($loggedInUser) {
    $navItems = [
        ['label' => 'Dashboard', 'path' => 'student/dashboard.php', 'icon' => 'fa-house'],
        ['label' => 'My Borrowings', 'path' => 'student/my_borrowings.php', 'icon' => 'fa-book-open-reader']
    ];
}

if ($loggedInUser) {
    $navItems[] = ['label' => 'Settings', 'path' => 'settings.php', 'icon' => 'fa-gear'];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e($siteName) ?></title>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root{--sti-blue:#0055A5;--sti-blue-dark:#003B75;--sti-yellow:#FFC72C;--sti-yellow-dark:#E5B200;--page:#F8FAFC;--ink:#1E293B;--muted:#64748B;--line:#E2E8F0;--white:#FFFFFF;--radius:8px}
        *{box-sizing:border-box}body{margin:0;background:var(--page);color:var(--ink);font:15px/1.55 Arial,Helvetica,sans-serif}a{color:var(--sti-blue);text-decoration:none}a:hover{color:var(--sti-blue-dark)}
        .topbar{height:64px;background:var(--sti-blue-dark);color:#fff;display:flex;align-items:center;justify-content:space-between;padding:0 24px;box-shadow:0 2px 8px #0f172a20}
        .brand{font-size:19px;font-weight:800;color:#fff;letter-spacing:.2px}.brand i{color:var(--sti-yellow);margin-right:9px}.topbar-right{display:flex;align-items:center;gap:14px;font-size:14px}.topbar-right form{margin:0}
        .app-shell{display:flex;min-height:calc(100vh - 64px)}.sidebar{width:245px;flex:0 0 245px;background:var(--sti-blue);padding:22px 14px;color:#fff}.sidebar-label{font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#c8def3;padding:7px 12px 12px}
        .side-link{display:flex;align-items:center;gap:12px;color:#edf6ff;padding:11px 12px;margin:3px 0;border-radius:7px;font-weight:600}.side-link i{width:18px;text-align:center}.side-link:hover,.side-link.active{background:var(--sti-yellow);color:#1E293B}.main-area{flex:1;min-width:0;padding:28px;max-width:1500px;margin:0 auto}.page-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px}.page-heading h1{font-size:25px;margin:0;color:var(--sti-blue-dark)}.page-heading p{margin:4px 0 0;color:var(--muted)}
        .card{background:var(--white);border:1px solid var(--line);border-radius:var(--radius);box-shadow:0 3px 12px #0f172a08;margin-bottom:20px;overflow:hidden}.card-header{background:var(--sti-blue);color:#fff;padding:13px 17px;font-weight:700}.card-body{padding:18px}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}.metric{background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:17px;display:flex;gap:14px;align-items:center;box-shadow:0 3px 12px #0f172a08}.metric-icon{width:46px;height:46px;border-radius:10px;background:#eaf3fb;color:var(--sti-blue);display:grid;place-items:center;font-size:19px}.metric small{display:block;color:var(--muted);font-weight:600}.metric strong{display:block;font-size:24px;line-height:1.3;margin-top:2px}
        .btn{border:0;border-radius:7px;padding:9px 14px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px;font-size:14px}.btn-primary{background:var(--sti-blue);color:#fff}.btn-primary:hover{background:var(--sti-blue-dark);color:#fff}.btn-yellow{background:var(--sti-yellow);color:#1E293B}.btn-yellow:hover{background:var(--sti-yellow-dark);color:#1E293B}.btn-danger{background:#DC2626;color:#fff}.btn-muted{background:#E2E8F0;color:#334155}.btn-small{padding:6px 9px;font-size:12px}
        label{display:block;font-weight:700;font-size:13px;margin-bottom:6px}input,select,textarea{width:100%;border:1px solid #CBD5E1;border-radius:7px;padding:10px 11px;font:inherit;background:#fff;color:var(--ink)}input:focus,select:focus,textarea:focus{outline:2px solid #93C5FD;border-color:var(--sti-blue)}textarea{min-height:90px;resize:vertical}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.field{margin-bottom:14px}.field-full{grid-column:1/-1}.form-actions{display:flex;gap:8px;flex-wrap:wrap}.search-row{display:flex;gap:9px;margin-bottom:15px}.search-row input{max-width:360px}
        table{width:100%;border-collapse:collapse;background:#fff}th,td{text-align:left;padding:12px 13px;border-bottom:1px solid var(--line);vertical-align:top}th{font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#475569;background:#F8FAFC}td{font-size:14px}.table-wrap{overflow-x:auto}.empty-state{padding:25px;text-align:center;color:var(--muted)}.status{display:inline-block;padding:4px 9px;border-radius:20px;font-size:12px;font-weight:700;text-transform:capitalize}.status-pending{background:#FEF3C7;color:#92400E}.status-approved{background:#DCFCE7;color:#166534}.status-rejected{background:#FEE2E2;color:#991B1B}.status-returned,.status-completed{background:#DBEAFE;color:#1E40AF}.status-default{background:#E2E8F0;color:#334155}
        .alert{padding:12px 15px;border-radius:7px;margin-bottom:17px;border:1px solid transparent}.alert-success{background:#DCFCE7;color:#166534;border-color:#BBF7D0}.alert-danger{background:#FEE2E2;color:#991B1B;border-color:#FECACA}.alert-warning{background:#FEF3C7;color:#92400E;border-color:#FDE68A}.muted{color:var(--muted)}.inline-form{display:inline}.actions{display:flex;gap:6px;flex-wrap:wrap}.footer{padding:18px 24px;text-align:center;color:#94A3B8;font-size:12px}.auth-body{background:linear-gradient(135deg,#eaf3fb,#F8FAFC)}.auth-container{max-width:520px;margin:46px auto;padding:0 18px}.auth-card{background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 12px 34px #0f172a12;overflow:hidden}.auth-card .card-body{padding:25px}.auth-brand{text-align:center;color:var(--sti-blue-dark);font-size:24px;font-weight:800;margin-bottom:17px}.auth-brand i{color:var(--sti-yellow-dark)}.auth-note{text-align:center;color:var(--muted);font-size:13px;margin-top:17px}.mobile-menu{display:none}
        @media(max-width:1000px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.sidebar{width:210px;flex-basis:210px}.main-area{padding:20px}}
        @media(max-width:700px){.topbar{padding:0 15px}.topbar-right span{display:none}.app-shell{display:block}.sidebar{width:100%;padding:8px;display:flex;overflow-x:auto}.sidebar-label{display:none}.side-link{white-space:nowrap;margin:0 3px;padding:9px}.main-area{padding:17px}.grid{grid-template-columns:1fr 1fr}.page-heading{align-items:flex-start;flex-direction:column}.form-grid{grid-template-columns:1fr}.search-row{flex-wrap:wrap}.auth-container{margin:25px auto}}
        @media(max-width:420px){.grid{grid-template-columns:1fr}.brand{font-size:16px}.topbar-right{gap:6px}}
    </style>
</head>
<body class="<?= $loggedInUser ? 'app-body' : 'auth-body' ?>">
<header class="topbar">
    <a class="brand" href="<?= e(url($loggedInUser && $loggedInUser['role'] === 'admin' ? 'admin/dashboard.php' : ($loggedInUser ? 'student/dashboard.php' : 'auth/login.php'))) ?>"><i class="fa-solid fa-book-open"></i><?= e($siteName) ?></a>
    <div class="topbar-right">
        <?php if ($loggedInUser): ?>
            <span><i class="fa-regular fa-user"></i> <?= e($loggedInUser['name']) ?> · <?= e(ucfirst($loggedInUser['role'])) ?></span>
            <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button class="btn btn-yellow btn-small" type="submit"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </form>
        <?php else: ?>
            <a href="<?= e(url('auth/login.php')) ?>" style="color:#fff">Sign in</a>
        <?php endif; ?>
    </div>
</header>
<?php if ($loggedInUser): ?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-label">Main menu</div>
        <?php foreach ($navItems as $item): ?>
            <a class="side-link <?= e(nav_active($item['path'])) ?>" href="<?= e(url($item['path'])) ?>"><i class="fa-solid <?= e($item['icon']) ?>"></i> <?= e($item['label']) ?></a>
        <?php endforeach; ?>
    </aside>
    <main class="main-area">
<?php else: ?>
    <main class="auth-container">
<?php endif; ?>
<?php if ($flashMessage): ?>
    <div class="alert alert-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>
