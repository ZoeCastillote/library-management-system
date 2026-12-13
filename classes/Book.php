<?php
declare(strict_types=1);

class Book
{
    private mysqli $db;
    public int $id = 0;
    public string $title = '';
    public string $author = '';
    public ?string $isbn = null;
    public string $category = 'General';
    public int $totalCopies = 1;
    public int $availableCopies = 1;
    public string $description = '';

    public function __construct(mysqli $db, array $data = [])
    {
        $this->db = $db;
        $this->id = (int) ($data['id'] ?? 0);
        $this->title = trim((string) ($data['title'] ?? ''));
        $this->author = trim((string) ($data['author'] ?? ''));
        $isbn = trim((string) ($data['isbn'] ?? ''));
        $this->isbn = $isbn !== '' ? $isbn : null;
        $this->category = trim((string) ($data['category'] ?? 'General')) ?: 'General';
        $this->totalCopies = max(1, (int) ($data['total_copies'] ?? 1));
        $this->availableCopies = max(0, (int) ($data['available_copies'] ?? $this->totalCopies));
        $this->description = trim((string) ($data['description'] ?? ''));
    }

    public function save(): bool
    {
        if ($this->title === '' || $this->author === '') {
            return false;
        }

        if ($this->id > 0) {
            $stmt = mysqli_prepare($this->db, 'UPDATE books SET title = ?, author = ?, isbn = ?, category = ?, total_copies = ?, available_copies = ?, description = ? WHERE id = ?');
            if (!$stmt) {
                return false;
            }

            mysqli_stmt_bind_param($stmt, 'ssssiisi', $this->title, $this->author, $this->isbn, $this->category, $this->totalCopies, $this->availableCopies, $this->description, $this->id);
        } else {
            $stmt = mysqli_prepare($this->db, 'INSERT INTO books (title, author, isbn, category, total_copies, available_copies, description) VALUES (?, ?, ?, ?, ?, ?, ?)');
            if (!$stmt) {
                return false;
            }

            mysqli_stmt_bind_param($stmt, 'ssssiis', $this->title, $this->author, $this->isbn, $this->category, $this->totalCopies, $this->availableCopies, $this->description);
        }

        $saved = mysqli_stmt_execute($stmt);
        if ($saved && $this->id === 0) {
            $this->id = (int) mysqli_insert_id($this->db);
        }
        mysqli_stmt_close($stmt);

        return $saved;
    }

    public function archive(bool $archive = true): bool
    {
        $stmt = mysqli_prepare($this->db, 'UPDATE books SET is_archived = ? WHERE id = ?');
        if (!$stmt) {
            return false;
        }

        $archiveValue = $archive ? 1 : 0;
        mysqli_stmt_bind_param($stmt, 'ii', $archiveValue, $this->id);
        $saved = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $saved;
    }

    public function deleteIfUnused(): bool
    {
        $stmt = mysqli_prepare($this->db, 'DELETE FROM books WHERE id = ? AND NOT EXISTS (SELECT 1 FROM borrow_transactions WHERE book_id = ?)');
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'ii', $this->id, $this->id);
        $saved = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
        mysqli_stmt_close($stmt);

        return $saved;
    }

    public static function find(mysqli $db, int $id): ?array
    {
        $stmt = mysqli_prepare($db, 'SELECT * FROM books WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $book = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        return $book ?: null;
    }

    public static function search(mysqli $db, string $term = '', bool $includeArchived = false): array
    {
        $searchTerm = '%' . $term . '%';
        $archiveFilter = $includeArchived ? '' : ' AND is_archived = 0';
        $sql = 'SELECT * FROM books WHERE (title LIKE ? OR author LIKE ? OR isbn LIKE ? OR category LIKE ?)' . $archiveFilter . ' ORDER BY title ASC';
        $stmt = mysqli_prepare($db, $sql);
        if (!$stmt) {
            return [];
        }

        mysqli_stmt_bind_param($stmt, 'ssss', $searchTerm, $searchTerm, $searchTerm, $searchTerm);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $books = [];

        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $books[] = $row;
            }
        }

        mysqli_stmt_close($stmt);
        return $books;
    }
}
