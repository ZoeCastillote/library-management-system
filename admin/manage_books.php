<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Book.php';
require_role('admin');

$pageTitle = 'Manage Books';
$error = '';
$editBook = null;

if (is_post()) {
    verify_csrf();
    $action = sanitize_input($_POST['action'] ?? '');
    $bookId = (int) ($_POST['book_id'] ?? 0);

    switch ($action) {
        case 'save':
            $title = sanitize_input($_POST['title'] ?? '');
            $author = sanitize_input($_POST['author'] ?? '');
            $isbn = sanitize_input($_POST['isbn'] ?? '');
            $category = sanitize_input($_POST['category'] ?? 'General');
            $totalCopies = (int) ($_POST['total_copies'] ?? 1);
            $description = sanitize_input($_POST['description'] ?? '');
            $existing = $bookId > 0 ? Book::find($conn, $bookId) : null;

            if (empty($title) || empty($author) || $totalCopies < 1) {
                $error = 'Title, author, and at least one copy are required.';
                break;
            }

            if ($bookId > 0 && !$existing) {
                $error = 'The selected book could not be found.';
                break;
            }

            $checkedOut = $existing ? ((int) $existing['total_copies'] - (int) $existing['available_copies']) : 0;
            if ($totalCopies < $checkedOut) {
                $error = 'Total copies cannot be lower than the number currently borrowed (' . $checkedOut . ').';
                break;
            }

            $bookData = [
                'id' => $bookId,
                'title' => $title,
                'author' => $author,
                'isbn' => $isbn,
                'category' => $category,
                'total_copies' => $totalCopies,
                'available_copies' => $totalCopies - $checkedOut,
                'description' => $description
            ];
            $book = new Book($conn, $bookData);

            if ($book->save()) {
                set_flash('success', $bookId > 0 ? 'Book details updated.' : 'Book added to the catalog.');
                redirect('admin/manage_books.php');
            }
            $error = 'Book could not be saved. Check that its ISBN is not already in use.';
            break;

        case 'archive':
        case 'restore':
            $book = new Book($conn, ['id' => $bookId]);
            if ($bookId > 0 && $book->archive($action === 'archive')) {
                set_flash('success', $action === 'archive' ? 'Book archived.' : 'Book restored to the catalog.');
                redirect('admin/manage_books.php');
            }
            $error = 'The book status could not be changed.';
            break;

        case 'delete':
            $book = new Book($conn, ['id' => $bookId]);
            if ($bookId > 0 && $book->deleteIfUnused()) {
                set_flash('success', 'Book permanently deleted.');
                redirect('admin/manage_books.php?include_archived=1');
            }
            $error = 'This book has borrowing history and cannot be permanently deleted. Archive it instead.';
            break;

        default:
            $error = 'Unknown book action.';
    }
}

// Search and optional archived catalog view
$search = sanitize_input($_GET['q'] ?? '');
$includeArchived = (($_GET['include_archived'] ?? '') === '1');
$books = Book::search($conn, $search, $includeArchived);

if (isset($_GET['edit'])) {
    $editBook = Book::find($conn, (int) $_GET['edit']);
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h1>Manage Books</h1><p>Add, edit, search, archive, or remove catalog records.</p></div></div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-<?= $editBook ? 'pen-to-square' : 'circle-plus' ?>"></i> <?= $editBook ? 'Edit Book' : 'Add a Book' ?></div>
    <div class="card-body">
        <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="book_id" value="<?= (int) ($editBook['id'] ?? 0) ?>">
            <div class="field"><label for="title">Book title</label><input id="title" name="title" maxlength="220" value="<?= e($editBook['title'] ?? '') ?>" required></div>
            <div class="field"><label for="author">Author</label><input id="author" name="author" maxlength="180" value="<?= e($editBook['author'] ?? '') ?>" required></div>
            <div class="field"><label for="isbn">ISBN (optional)</label><input id="isbn" name="isbn" maxlength="40" value="<?= e($editBook['isbn'] ?? '') ?>"></div>
            <div class="field"><label for="category">Category</label><input id="category" name="category" maxlength="100" value="<?= e($editBook['category'] ?? 'General') ?>"></div>
            <div class="field"><label for="total_copies">Total copies</label><input id="total_copies" type="number" name="total_copies" min="1" value="<?= (int) ($editBook['total_copies'] ?? 1) ?>" required></div>
            <div class="field field-full"><label for="description">Description</label><textarea id="description" name="description"><?= e($editBook['description'] ?? '') ?></textarea></div>
            <div class="field-full form-actions"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editBook ? 'Save changes' : 'Add book' ?></button><?php if ($editBook): ?><a class="btn btn-muted" href="<?= e(url('admin/manage_books.php')) ?>">Cancel</a><?php endif; ?></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><i class="fa-solid fa-magnifying-glass"></i> Book Catalog</div>
    <div class="card-body">
        <form class="search-row" method="get" action="<?= e($_SERVER['PHP_SELF']) ?>">
            <input type="search" name="q" placeholder="Search title, author, ISBN, category" value="<?= e($search) ?>">
            <?php if ($includeArchived): ?><input type="hidden" name="include_archived" value="1"><?php endif; ?>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-search"></i> Search</button>
            <a class="btn btn-muted" href="<?= e(url('admin/manage_books.php' . ($includeArchived ? '?include_archived=1' : ''))) ?>">Clear</a>
        </form>
        <p class="muted"><?= count($books) ?> record(s) found. <a href="<?= e(url('admin/manage_books.php' . ($includeArchived ? '' : '?include_archived=1'))) ?>"><?= $includeArchived ? 'Hide archived' : 'Include archived' ?></a></p>
    </div>
    <div class="table-wrap">
        <?php if ($books): ?><table><thead><tr><th>Book</th><th>ISBN / Category</th><th>Copies</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><strong><?= e($book['title']) ?></strong><br><span class="muted">by <?= e($book['author']) ?></span></td>
                    <td><?= e($book['isbn'] ?: '—') ?><br><span class="muted"><?= e($book['category']) ?></span></td>
                    <td><?= (int) $book['available_copies'] ?> available / <?= (int) $book['total_copies'] ?> total</td>
                    <td><?= (int) $book['is_archived'] === 1 ? '<span class="status status-rejected">Archived</span>' : '<span class="status status-approved">Active</span>' ?></td>
                    <td><div class="actions">
                        <a class="btn btn-muted btn-small" href="<?= e(url('admin/manage_books.php?edit=' . (int) $book['id'])) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                        <form class="inline-form" method="post" action="<?= e($_SERVER['PHP_SELF']) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>"><input type="hidden" name="action" value="<?= (int) $book['is_archived'] === 1 ? 'restore' : 'archive' ?>"><button class="btn btn-yellow btn-small" type="submit"><?= (int) $book['is_archived'] === 1 ? 'Restore' : 'Archive' ?></button></form>
                        <form class="inline-form" method="post" action="<?= e($_SERVER['PHP_SELF']) ?>" onsubmit="return confirm('Permanently delete this book if it has no borrowing history?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-small" type="submit"><i class="fa-solid fa-trash"></i></button></form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table><?php else: ?><div class="empty-state">No books match this search.</div><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
