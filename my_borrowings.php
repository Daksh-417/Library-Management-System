<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();

if (isAdmin()) {
    header("Location: dashboard.php");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get all borrowings for the current student
$borrowings_query = $db->prepare("
    SELECT br.*, b.title, b.author, b.isbn, b.category
    FROM borrow_records br 
    JOIN books b ON br.book_id = b.id 
    WHERE br.member_id = ? 
    ORDER BY 
        CASE 
            WHEN br.status = 'overdue' THEN 1
            WHEN br.status = 'borrowed' THEN 2
            ELSE 3
        END,
        br.due_date ASC
");
$borrowings_query->execute([$user_id]);
$borrowings = $borrowings_query->fetchAll(PDO::FETCH_ASSOC);

// Count different statuses
$current_borrowings = 0;
$overdue_books = 0;
$returned_books = 0;

foreach($borrowings as $borrow) {
    if ($borrow['status'] == 'borrowed') $current_borrowings++;
    if ($borrow['status'] == 'overdue') $overdue_books++;
    if ($borrow['status'] == 'returned') $returned_books++;
}
?>

<?php include 'includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>My Borrowings</h2>
    <a href="browse_books.php" class="btn btn-primary">
        <i class="fas fa-search"></i> Browse More Books
    </a>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h4><?php echo $current_borrowings; ?></h4>
                <p>Currently Borrowed</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body text-center">
                <h4><?php echo $overdue_books; ?></h4>
                <p>Overdue Books</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h4><?php echo $returned_books; ?></h4>
                <p>Returned Books</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h4><?php echo count($borrowings); ?></h4>
                <p>Total Borrowed</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="card-title">Borrowing History</h5>
    </div>
    <div class="card-body">
        <?php if (count($borrowings) > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Book Details</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                            <th>Days Remaining</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($borrowings as $borrow): 
                            $due_date = new DateTime($borrow['due_date']);
                            $today = new DateTime();
                            $is_overdue = $today > $due_date && $borrow['status'] != 'returned';
                            $days_remaining = $today->diff($due_date)->days;
                            
                            if ($is_overdue) {
                                $status_class = 'danger';
                                $status_text = $days_remaining . ' days overdue';
                            } elseif ($borrow['status'] == 'borrowed') {
                                $status_class = 'warning';
                                $status_text = $days_remaining . ' days left';
                            } else {
                                $status_class = 'success';
                                $status_text = 'Returned';
                            }
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($borrow['title']); ?></strong><br>
                                    <small class="text-muted">
                                        by <?php echo htmlspecialchars($borrow['author']); ?><br>
                                        ISBN: <?php echo $borrow['isbn']; ?> | 
                                        Category: <?php echo $borrow['category']; ?>
                                    </small>
                                </td>
                                <td><?php echo $borrow['borrow_date']; ?></td>
                                <td>
                                    <?php if ($is_overdue): ?>
                                        <strong class="text-danger"><?php echo $borrow['due_date']; ?></strong>
                                    <?php else: ?>
                                        <?php echo $borrow['due_date']; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $borrow['return_date'] ?: 'Not returned'; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $borrow['status'] == 'borrowed' ? 'warning' : 
                                             ($borrow['status'] == 'returned' ? 'success' : 'danger'); 
                                    ?>">
                                        <?php echo ucfirst($borrow['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($borrow['status'] != 'returned'): ?>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-book fa-4x text-muted mb-3"></i>
                <h4>No books borrowed yet</h4>
                <p class="text-muted mb-4">You haven't borrowed any books from the library yet.</p>
                <a href="browse_books.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-search"></i> Browse Available Books
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>