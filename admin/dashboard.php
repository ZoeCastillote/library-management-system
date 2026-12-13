<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pageTitle = 'Admin Dashboard';
$stats = ['students' => 0, 'books' => 0, 'pending' => 0, 'active' => 0, 'appointments' => 0, 'fines' => 0.00];
$queries = [
    'students' => "SELECT COUNT(*) AS total FROM users WHERE role = 'student' AND status = 'active'",
    'books' => 'SELECT COUNT(*) AS total FROM books WHERE is_archived = 0',
    'pending' => "SELECT COUNT(*) AS total FROM borrow_transactions WHERE status = 'pending'",
    'active' => "SELECT COUNT(*) AS total FROM borrow_transactions WHERE status = 'approved'",
    'appointments' => "SELECT COUNT(*) AS total FROM appointments WHERE status = 'pending'",
    'fines' => 'SELECT COALESCE(SUM(fine_amount), 0) AS total FROM borrow_transactions'
];

foreach ($queries as $key => $sql) {
    $result = mysqli_query($conn, $sql);
    $row = $result ? mysqli_fetch_assoc($result) : [];
    $stats[$key] = $key === 'fines' ? (float) ($row['total'] ?? 0) : (int) ($row['total'] ?? 0);
}

// Keep the latest transactions visible to librarians
$recent = [];
$result = mysqli_query($conn, 'SELECT bt.id, bt.status, bt.requested_at, u.name AS borrower, b.title FROM borrow_transactions bt JOIN users u ON u.id = bt.user_id JOIN books b ON b.id = bt.book_id ORDER BY bt.requested_at DESC LIMIT 7');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $recent[] = $row;
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>Admin Dashboard</h1><p>Library activity and service overview.</p></div><a class="btn btn-yellow" href="<?= e(url('admin/borrow_requests.php')) ?>"><i class="fa-solid fa-inbox"></i> Review requests</a></div>
<div class="grid">
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-users"></i></div><div><small>Active students</small><strong><?= $stats['students'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-book"></i></div><div><small>Active book titles</small><strong><?= $stats['books'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-regular fa-clock"></i></div><div><small>Pending borrow requests</small><strong><?= $stats['pending'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-book-open-reader"></i></div><div><small>Active borrowings</small><strong><?= $stats['active'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-regular fa-calendar-check"></i></div><div><small>Pending appointments</small><strong><?= $stats['appointments'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-coins"></i></div><div><small>Collected fines</small><strong>₱<?= number_format($stats['fines'], 2) ?></strong></div></div>
</div>
<div class="card" style="margin-top:20px">
    <div class="card-header"><i class="fa-solid fa-clock-rotate-left"></i> Recent Borrow Activity</div>
    <div class="table-wrap">
        <?php if ($recent): ?><table><thead><tr><th>Borrower</th><th>Book</th><th>Requested</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($recent as $item): ?><tr><td><?= e($item['borrower']) ?></td><td><?= e($item['title']) ?></td><td><?= e(format_datetime($item['requested_at'])) ?></td><td><span class="status <?= e(status_class($item['status'])) ?>"><?= e($item['status']) ?></span></td></tr><?php endforeach; ?>
        </tbody></table><?php else: ?><div class="empty-state">No borrow activity yet.</div><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
