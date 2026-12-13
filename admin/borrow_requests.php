<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pageTitle = 'Borrow Requests';
$error = '';

if (is_post()) {
    verify_csrf();
    $action = sanitize_input($_POST['action'] ?? '');
    $transactionId = (int) ($_POST['transaction_id'] ?? 0);

    switch ($action) {
        case 'approve':
            mysqli_begin_transaction($conn);
            $stmt = mysqli_prepare($conn, "SELECT book_id, status FROM borrow_transactions WHERE id = ? FOR UPDATE");
            $transaction = null;
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $transactionId);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $transaction = $result ? mysqli_fetch_assoc($result) : null;
                mysqli_stmt_close($stmt);
            }

            if (!$transaction || $transaction['status'] !== 'pending') {
                mysqli_rollback($conn);
                $error = 'Only pending requests can be approved.';
                break;
            }

            $bookUpdate = mysqli_prepare($conn, 'UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0 AND is_archived = 0');
            if ($bookUpdate) {
                mysqli_stmt_bind_param($bookUpdate, 'i', $transaction['book_id']);
                mysqli_stmt_execute($bookUpdate);
                $stockUpdated = mysqli_stmt_affected_rows($bookUpdate) === 1;
                mysqli_stmt_close($bookUpdate);
            } else {
                $stockUpdated = false;
            }

            if (!$stockUpdated) {
                mysqli_rollback($conn);
                $error = 'No available copy remains for this title.';
                break;
            }

            $loanDays = max(1, min(90, (int) get_setting($conn, 'loan_period_days', (string) LOAN_PERIOD_DAYS)));
            $approveSql = 'UPDATE borrow_transactions SET status = "approved", approved_at = NOW(), due_date = DATE_ADD(CURDATE(), INTERVAL ' . $loanDays . ' DAY) WHERE id = ? AND status = "pending"';
            $approve = mysqli_prepare($conn, $approveSql);
            $approved = false;
            if ($approve) {
                mysqli_stmt_bind_param($approve, 'i', $transactionId);
                $approved = mysqli_stmt_execute($approve) && mysqli_stmt_affected_rows($approve) === 1;
                mysqli_stmt_close($approve);
            }

            if ($approved) {
                mysqli_commit($conn);
                set_flash('success', 'Borrow request approved. The due date is ' . $loanDays . ' days from today.');
                redirect('admin/borrow_requests.php');
            }
            mysqli_rollback($conn);
            $error = 'The request could not be approved.';
            break;

        case 'reject':
            $stmt = mysqli_prepare($conn, 'UPDATE borrow_transactions SET status = "rejected" WHERE id = ? AND status = "pending"');
            $changed = false;
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $transactionId);
                $changed = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
                mysqli_stmt_close($stmt);
            }
            if ($changed) {
                set_flash('success', 'Borrow request rejected.');
                redirect('admin/borrow_requests.php');
            }
            $error = 'Only pending requests can be rejected.';
            break;

        case 'return':
            mysqli_begin_transaction($conn);
            $stmt = mysqli_prepare($conn, 'SELECT book_id, status, due_date FROM borrow_transactions WHERE id = ? FOR UPDATE');
            $transaction = null;
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $transactionId);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $transaction = $result ? mysqli_fetch_assoc($result) : null;
                mysqli_stmt_close($stmt);
            }

            if (!$transaction || $transaction['status'] !== 'approved') {
                mysqli_rollback($conn);
                $error = 'Only approved borrowings can be marked as returned.';
                break;
            }

            $fine = !empty($transaction['due_date']) ? calculate_fine($transaction['due_date']) : 0.00;
            $returnStmt = mysqli_prepare($conn, 'UPDATE borrow_transactions SET status = "returned", returned_at = NOW(), fine_amount = ? WHERE id = ? AND status = "approved"');
            $returned = false;
            if ($returnStmt) {
                mysqli_stmt_bind_param($returnStmt, 'di', $fine, $transactionId);
                $returned = mysqli_stmt_execute($returnStmt) && mysqli_stmt_affected_rows($returnStmt) === 1;
                mysqli_stmt_close($returnStmt);
            }

            $stockStmt = mysqli_prepare($conn, 'UPDATE books SET available_copies = available_copies + 1 WHERE id = ?');
            if ($stockStmt) {
                mysqli_stmt_bind_param($stockStmt, 'i', $transaction['book_id']);
                $stockUpdated = mysqli_stmt_execute($stockStmt);
                mysqli_stmt_close($stockStmt);
            } else {
                $stockUpdated = false;
            }

            if ($returned && $stockUpdated) {
                mysqli_commit($conn);
                set_flash('success', 'Book returned. Fine recorded: ₱' . number_format($fine, 2) . '.');
                redirect('admin/borrow_requests.php');
            }
            mysqli_rollback($conn);
            $error = 'The return could not be processed.';
            break;

        default:
            $error = 'Unknown request action.';
    }
}

// Queue all requests and active loans
$requests = [];
$result = mysqli_query($conn, 'SELECT bt.*, u.name AS borrower, u.email, b.title, b.author FROM borrow_transactions bt JOIN users u ON u.id = bt.user_id JOIN books b ON b.id = bt.book_id ORDER BY FIELD(bt.status, "pending", "approved", "returned", "rejected"), bt.requested_at DESC');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $requests[] = $row;
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>Borrow Requests</h1><p>Approve or reject requests and process returned books.</p></div></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-inbox"></i> Transaction Queue</div>
    <div class="table-wrap">
        <?php if ($requests): ?><table><thead><tr><th>Borrower</th><th>Book</th><th>Requested</th><th>Due date</th><th>Status / Fine</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><strong><?= e($request['borrower']) ?></strong><br><span class="muted"><?= e($request['email']) ?></span></td>
                    <td><?= e($request['title']) ?><br><span class="muted">by <?= e($request['author']) ?></span></td>
                    <td><?= e(format_datetime($request['requested_at'])) ?></td>
                    <td><?= e($request['due_date'] ?: '—') ?></td>
                    <td><span class="status <?= e(status_class($request['status'])) ?>"><?= e($request['status']) ?></span><br><?php if ((float) $request['fine_amount'] > 0): ?><strong>₱<?= number_format((float) $request['fine_amount'], 2) ?></strong><?php elseif ($request['status'] === 'approved' && !empty($request['due_date']) && calculate_fine($request['due_date']) > 0): ?><strong>Est. ₱<?= number_format(calculate_fine($request['due_date']), 2) ?></strong><?php endif; ?></td>
                    <td>
                        <?php if ($request['status'] === 'pending'): ?>
                            <div class="actions">
                                <form class="inline-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="transaction_id" value="<?= (int) $request['id'] ?>"><button class="btn btn-primary btn-small" name="action" value="approve" type="submit">Approve</button></form>
                                <form class="inline-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="transaction_id" value="<?= (int) $request['id'] ?>"><button class="btn btn-danger btn-small" name="action" value="reject" type="submit">Reject</button></form>
                            </div>
                        <?php elseif ($request['status'] === 'approved'): ?>
                            <form method="post" onsubmit="return confirm('Confirm that this book has been returned?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="transaction_id" value="<?= (int) $request['id'] ?>"><button class="btn btn-yellow btn-small" name="action" value="return" type="submit"><i class="fa-solid fa-check"></i> Mark returned</button></form>
                        <?php else: ?><span class="muted">No action</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table><?php else: ?><div class="empty-state">No borrowing transactions yet.</div><?php endif; ?>
    </div>
</div>
<p class="muted">Overdue fine rate: ₱<?= number_format(DAILY_FINE_RATE, 2) ?> per calendar day. The return date is recorded when the librarian processes the return.</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
