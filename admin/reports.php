<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$pageTitle = 'Library Reports';
$summary = ['students' => 0, 'books' => 0, 'borrowed' => 0, 'pending' => 0, 'fines' => 0.00];
$summarySql = [
    'students' => "SELECT COUNT(*) AS total FROM users WHERE role = 'student'",
    'books' => 'SELECT COUNT(*) AS total FROM books WHERE is_archived = 0',
    'borrowed' => "SELECT COUNT(*) AS total FROM borrow_transactions WHERE status = 'approved'",
    'pending' => "SELECT COUNT(*) AS total FROM borrow_transactions WHERE status = 'pending'",
    'fines' => 'SELECT COALESCE(SUM(fine_amount), 0) AS total FROM borrow_transactions'
];

foreach ($summarySql as $key => $sql) {
    $result = mysqli_query($conn, $sql);
    $row = $result ? mysqli_fetch_assoc($result) : [];
    $summary[$key] = $key === 'fines' ? (float) ($row['total'] ?? 0) : (int) ($row['total'] ?? 0);
}

// Build a book usage report
$bookReport = [];
$result = mysqli_query($conn, 'SELECT b.id, b.title, b.author, b.total_copies, b.available_copies, COUNT(bt.id) AS request_count, SUM(bt.status = "approved") AS active_count, SUM(bt.status = "returned") AS returned_count FROM books b LEFT JOIN borrow_transactions bt ON bt.book_id = b.id GROUP BY b.id, b.title, b.author, b.total_copies, b.available_copies ORDER BY request_count DESC, b.title ASC');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $bookReport[] = $row;
    }
}

// Summarize monthly borrowing activity
$monthlyReport = [];
$result = mysqli_query($conn, 'SELECT DATE_FORMAT(requested_at, "%Y-%m") AS month_key, COUNT(*) AS requests, SUM(status = "returned") AS returned_count FROM borrow_transactions WHERE requested_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(requested_at, "%Y-%m") ORDER BY month_key DESC');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $monthlyReport[] = $row;
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>Library Reports</h1><p>Catalog, borrower activity, and fine summaries.</p></div><button class="btn btn-yellow" type="button" onclick="window.print()"><i class="fa-solid fa-print"></i> Print report</button></div>
<div class="grid">
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-users"></i></div><div><small>Registered students</small><strong><?= $summary['students'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-book"></i></div><div><small>Active titles</small><strong><?= $summary['books'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-book-open-reader"></i></div><div><small>Active loans</small><strong><?= $summary['borrowed'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-regular fa-clock"></i></div><div><small>Pending requests</small><strong><?= $summary['pending'] ?></strong></div></div>
    <div class="metric"><div class="metric-icon"><i class="fa-solid fa-coins"></i></div><div><small>Recorded fines</small><strong>₱<?= number_format($summary['fines'], 2) ?></strong></div></div>
</div>
<div class="card" style="margin-top:20px">
    <div class="card-header"><i class="fa-solid fa-book"></i> Book Usage Summary</div>
    <div class="table-wrap">
        <?php if ($bookReport): ?><table><thead><tr><th>Title</th><th>Copies</th><th>Requests</th><th>Active</th><th>Returned</th></tr></thead><tbody>
            <?php foreach ($bookReport as $book): ?><tr><td><strong><?= e($book['title']) ?></strong><br><span class="muted"><?= e($book['author']) ?></span></td><td><?= (int) $book['available_copies'] ?> / <?= (int) $book['total_copies'] ?> available</td><td><?= (int) $book['request_count'] ?></td><td><?= (int) $book['active_count'] ?></td><td><?= (int) $book['returned_count'] ?></td></tr><?php endforeach; ?>
        </tbody></table><?php else: ?><div class="empty-state">No book data is available.</div><?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-chart-column"></i> Borrowing Activity — Last 12 Months</div>
    <div class="table-wrap">
        <?php if ($monthlyReport): ?><table><thead><tr><th>Month</th><th>Requests</th><th>Returned</th></tr></thead><tbody>
            <?php foreach ($monthlyReport as $month): ?><tr><td><?= e(date('F Y', strtotime($month['month_key'] . '-01'))) ?></td><td><?= (int) $month['requests'] ?></td><td><?= (int) $month['returned_count'] ?></td></tr><?php endforeach; ?>
        </tbody></table><?php else: ?><div class="empty-state">No borrowing activity in the selected period.</div><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
