<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pageTitle = 'Appointments';
$error = '';

// Update the appointment queue
if (is_post()) {
    verify_csrf();
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $action = sanitize_input($_POST['action'] ?? '');

    switch ($action) {
        case 'approve':
            $newStatus = 'approved';
            break;
        case 'reject':
            $newStatus = 'rejected';
            break;
        case 'complete':
            $newStatus = 'completed';
            break;
        default:
            $newStatus = '';
    }

    if ($appointmentId < 1 || $newStatus === '') {
        $error = 'Choose a valid appointment action.';
    } else {
        $stmt = mysqli_prepare($conn, 'UPDATE appointments SET status = ? WHERE id = ? AND status IN ("pending", "approved")');
        $changed = false;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'si', $newStatus, $appointmentId);
            $changed = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
            mysqli_stmt_close($stmt);
        }
        if ($changed) {
            set_flash('success', 'Appointment status updated.');
            redirect('admin/appointments.php');
        }
        $error = 'The appointment could not be updated. It may already be closed.';
    }
}

$appointments = [];
$result = mysqli_query($conn, 'SELECT a.*, u.name AS student_name, u.email FROM appointments a JOIN users u ON u.id = a.user_id ORDER BY a.appointment_date DESC');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $appointments[] = $row;
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>Library Appointments</h1><p>Review student visit requests and update their status.</p></div></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card">
    <div class="card-header"><i class="fa-regular fa-calendar-check"></i> Appointment Schedule</div>
    <div class="table-wrap">
        <?php if ($appointments): ?><table><thead><tr><th>Student</th><th>Date and time</th><th>Purpose</th><th>Status</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($appointments as $appointment): ?>
                <tr>
                    <td><strong><?= e($appointment['student_name']) ?></strong><br><span class="muted"><?= e($appointment['email']) ?></span></td>
                    <td><?= e(format_datetime($appointment['appointment_date'])) ?></td>
                    <td><?= e($appointment['purpose']) ?></td>
                    <td><span class="status <?= e(status_class($appointment['status'])) ?>"><?= e($appointment['status']) ?></span></td>
                    <td>
                        <?php if ($appointment['status'] === 'pending'): ?>
                            <div class="actions">
                                <form class="inline-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>"><button class="btn btn-primary btn-small" name="action" value="approve">Approve</button></form>
                                <form class="inline-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>"><button class="btn btn-danger btn-small" name="action" value="reject">Reject</button></form>
                            </div>
                        <?php elseif ($appointment['status'] === 'approved'): ?>
                            <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>"><button class="btn btn-yellow btn-small" name="action" value="complete">Mark completed</button></form>
                        <?php else: ?><span class="muted">No action</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table><?php else: ?><div class="empty-state">No appointment requests yet.</div><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
