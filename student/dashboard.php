<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$pageTitle = 'Student Dashboard';
$error = '';

// Send a library appointment request
if (is_post()) {
    verify_csrf();
    $appointmentDate = sanitize_input($_POST['appointment_date'] ?? '');
    $purpose = sanitize_input($_POST['purpose'] ?? '');
    $dateObject = DateTime::createFromFormat('Y-m-d\TH:i', $appointmentDate);

    if (empty($appointmentDate) || empty($purpose)) {
        $error = 'Choose a date and add a short appointment purpose.';
    } elseif (!$dateObject || $dateObject <= new DateTime()) {
        $error = 'Choose a valid future appointment date and time.';
    } elseif (strlen($purpose) > 500) {
        $error = 'The appointment purpose must be 500 characters or fewer.';
    } else {
        $dbDate = $dateObject->format('Y-m-d H:i:s');
        $stmt = mysqli_prepare($conn, 'INSERT INTO appointments (user_id, appointment_date, purpose) VALUES (?, ?, ?)');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'iss', $user['id'], $dbDate, $purpose);
            $saved = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($saved) {
                set_flash('success', 'Appointment request submitted to the librarian.');
                redirect('student/dashboard.php');
            }
        }
        $error = 'The appointment request could not be saved.';
    }
}

// Load student overview counts
$stats = ['borrowed' => 0, 'pending' => 0, 'appointments' => 0, 'fines' => 0.00];
$stmt = mysqli_prepare($conn, "SELECT SUM(status = 'approved') AS borrowed, SUM(status = 'pending') AS pending, SUM(fine_amount) AS fines FROM borrow_transactions WHERE user_id = ?");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $user['id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : [];
    $stats['borrowed'] = (int) ($row['borrowed'] ?? 0);
    $stats['pending'] = (int) ($row['pending'] ?? 0);
    $stats['fines'] = (float) ($row['fines'] ?? 0);
    mysqli_stmt_close($stmt);
}
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM appointments WHERE user_id = ? AND status = 'pending'");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $user['id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : [];
    $stats['appointments'] = (int) ($row['total'] ?? 0);
    mysqli_stmt_close($stmt);
}

// Show upcoming appointments
$appointments = [];
$stmt = mysqli_prepare($conn, 'SELECT appointment_date, purpose, status FROM appointments WHERE user_id = ? ORDER BY appointment_date DESC LIMIT 5');
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $user['id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $appointments[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div><h1>Welcome, <?= e($user['name']) ?></h1><p>Your library activity at a glance.</p></div>
    <a class="btn btn-primary" href="<?= e(url('student/my_borrowings.php')) ?>"><i class="fa-solid fa-book-open-reader"></i> View borrowings</a>
</div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="grid">
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-book"></i></div><div><small>Currently borrowed</small><strong><?= $stats['borrowed'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-regular fa-clock"></i></div><div><small>Pending requests</small><strong><?= $stats['pending'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-regular fa-calendar-check"></i></div><div><small>Pending appointments</small><strong><?= $stats['appointments'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-coins"></i></div><div><small>Recorded fines</small><strong>₱<?= number_format($stats['fines'], 2) ?></strong></div></div>
</div>
<div class="card" style="margin-top:20px">
    <div class="card-header"><i class="fa-regular fa-calendar-plus"></i> Request a Library Appointment</div>
    <div class="card-body">
        <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-grid">
                <div class="field"><label for="appointment_date">Preferred date and time</label><input id="appointment_date" type="datetime-local" name="appointment_date" min="<?= e(date('Y-m-d\TH:i')) ?>" required></div>
                <div class="field"><label for="purpose">Purpose</label><input id="purpose" name="purpose" maxlength="500" placeholder="Research, study, consultation..." required></div>
            </div>
            <button class="btn btn-yellow" type="submit"><i class="fa-solid fa-paper-plane"></i> Submit request</button>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><i class="fa-regular fa-calendar"></i> Recent Appointment Requests</div>
    <div class="table-wrap">
        <?php if ($appointments): ?>
            <table><thead><tr><th>Date</th><th>Purpose</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($appointments as $appointment): ?>
                <tr><td><?= e(format_datetime($appointment['appointment_date'])) ?></td><td><?= e($appointment['purpose']) ?></td><td><span class="status <?= e(status_class($appointment['status'])) ?>"><?= e($appointment['status']) ?></span></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php else: ?><div class="empty-state">No appointment requests yet.</div><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
