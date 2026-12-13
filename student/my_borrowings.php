<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$pageTitle = 'My Borrowings';
$error = '';

// Submit a book request
if (is_post()) {
    verify_csrf();
    $bookId = (int) ($_POST['book_id'] ?? 0);

    if ($bookId < 1) {
        $error = 'Choose a valid book.';
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM borrow_transactions WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'approved') LIMIT 1");
        $alreadyRequested = false;
        if ($check) {
            mysqli_stmt_bind_param($check, 'ii', $user['id'], $bookId);
            mysqli_stmt_execute($check);
            $checkResult = mysqli_stmt_get_result($check);
            $alreadyRequested = $checkResult && mysqli_num_rows($checkResult) > 0;
            mysqli_stmt_close($check);
        }

        if ($alreadyRequested) {
            $error = 'You already have a pending request or active borrowing for this book.';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO borrow_transactions (user_id, book_id, status) SELECT ?, id, 'pending' FROM books WHERE id = ? AND available_copies > 0 AND is_archived = 0");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $user['id'], $bookId);
                $saved = mysqli_stmt_execute($stmt);
                $inserted = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);
                if ($saved && $inserted === 1) {
                    set_flash('success', 'Borrow request sent. The librarian will review it.');
                    redirect('student/my_borrowings.php');
                }
            }
            $error = 'This book is no longer available. Refresh the page and try another title.';
        }
    }
}

// Get available books for the request form
$availableBooks = [];
$bookResult = mysqli_query($conn, 'SELECT id, title, author, available_copies FROM books WHERE available_copies > 0 AND is_archived = 0 ORDER BY title ASC');
if ($bookResult) {
    while ($book = mysqli_fetch_assoc($bookResult)) {
        $availableBooks[] = $book;
    }
}

// Get the student's borrowing history
$borrowings = [];
$stmt = mysqli_prepare($conn, 'SELECT bt.*, b.title, b.author, b.isbn FROM borrow_transactions bt INNER JOIN books b ON b.id = bt.book_id WHERE bt.user_id = ? ORDER BY bt.requested_at DESC');
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $user['id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $borrowings[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>My Borrowings</h1><p>Request a book and track its approval, due date, and return status.</p></div></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-book-medical"></i> Request a Book</div>
    <div class="card-body">
        <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field field-full"><label for="book_id">Available title</label>
                <select id="book_id" name="book_id" required>
                    <option value="">Choose a book</option>
                    <?php foreach ($availableBooks as $book): ?>
                        <option value="<?= (int) $book['id'] ?>"><?= e($book['title']) ?> — <?= e($book['author']) ?> (<?= (int) $book['available_copies'] ?> available)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field-full"><button class="btn btn-yellow" type="submit"><i class="fa-solid fa-paper-plane"></i> Request borrowing</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-list"></i> Borrowing History</div>
    <div class="table-wrap">
        <?php if ($borrowings): ?>
            <table><thead><tr><th>Book</th><th>Requested</th><th>Due date</th><th>Status</th><th>Fine</th></tr></thead><tbody>
            <?php foreach ($borrowings as $item): ?>
                <?php $displayFine = $item['status'] === 'approved' && !empty($item['due_date']) ? calculate_fine($item['due_date']) : (float) $item['fine_amount']; ?>
                <tr>
                    <td><strong><?= e($item['title']) ?></strong><br><span class="muted"><?= e($item['author']) ?></span></td>
                    <td><?= e(format_datetime($item['requested_at'])) ?></td>
                    <td><?= e($item['due_date'] ?: '—') ?></td>
                    <td><span class="status <?= e(status_class($item['status'])) ?>"><?= e($item['status']) ?></span></td>
                    <td><?= $displayFine > 0 ? '₱' . number_format($displayFine, 2) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php else: ?><div class="empty-state">You have not requested any books yet.</div><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
