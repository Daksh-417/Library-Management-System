<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();
include 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $record_id = $_POST['record_id'];
    $return_date = $_POST['return_date'];
    $fine_amount = $_POST['fine_amount'] ?: 0;
    
    // Get borrow record
    $record_query = "SELECT * FROM borrow_records WHERE id = :record_id AND status IN ('borrowed', 'overdue')";
    $record_stmt = $db->prepare($record_query);
    $record_stmt->bindParam(':record_id', $record_id);
    $record_stmt->execute();
    $record = $record_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($record) {
        // Update borrow record
        $update_query = "UPDATE borrow_records SET return_date = :return_date, fine_amount = :fine_amount, status = 'returned' WHERE id = :record_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':return_date', $return_date);
        $update_stmt->bindParam(':fine_amount', $fine_amount);
        $update_stmt->bindParam(':record_id', $record_id);
        
        if ($update_stmt->execute()) {
            // Update available copies
            $book_query = "UPDATE books SET available_copies = available_copies + 1 WHERE id = :book_id";
            $book_stmt = $db->prepare($book_query);
            $book_stmt->bindParam(':book_id', $record['book_id']);
            $book_stmt->execute();
            
            $success = "Book returned successfully!";
        } else {
            $error = "Failed to return book!";
        }
    } else {
        $error = "Borrow record not found or already returned!";
    }
}

// Fetch borrowed books
$borrowed_query = "
    SELECT br.*, b.title, b.isbn, m.name, m.member_id 
    FROM borrow_records br 
    JOIN books b ON br.book_id = b.id 
    JOIN members m ON br.member_id = m.id 
    WHERE br.status IN ('borrowed', 'overdue')
    ORDER BY br.due_date ASC
";
$borrowed_books = $db->query($borrowed_query)->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title text-center">Return Book</h4>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($borrowed_books) > 0): ?>
                                <?php foreach($borrowed_books as $record): 
                                    $due_date = new DateTime($record['due_date']);
                                    $today = new DateTime();
                                    $days_overdue = $today > $due_date ? $today->diff($due_date)->days : 0;
                                ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($record['title']); ?></strong><br>
                                            <small class="text-muted">ISBN: <?php echo $record['isbn']; ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($record['name']); ?><br>
                                            <small class="text-muted">ID: <?php echo $record['member_id']; ?></small>
                                        </td>
                                        <td><?php echo $record['borrow_date']; ?></td>
                                        <td><?php echo $record['due_date']; ?></td>
                                        <td>
                                            <?php if ($days_overdue > 0): ?>
                                                <span class="badge bg-danger"><?php echo $days_overdue; ?> days</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">On time</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $record['status'] == 'borrowed' ? 'warning' : 'danger'; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-success" 
                                                    data-bs-toggle="modal" data-bs-target="#returnModal<?php echo $record['id']; ?>">
                                                Return
                                            </button>
                                            
                                            <!-- Return Modal -->
                                            <div class="modal fade" id="returnModal<?php echo $record['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Return Book</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST" action="">
                                                            <div class="modal-body">
                                                                <p>Are you sure you want to return "<strong><?php echo htmlspecialchars($record['title']); ?></strong>" borrowed by "<strong><?php echo htmlspecialchars($record['name']); ?></strong>"?</p>
                                                                
                                                                <div class="mb-3">
                                                                    <label for="return_date" class="form-label">Return Date</label>
                                                                    <input type="date" class="form-control" id="return_date" name="return_date" 
                                                                           value="<?php echo date('Y-m-d'); ?>" required>
                                                                </div>
                                                                
                                                                <?php if ($days_overdue > 0): ?>
                                                                    <div class="mb-3">
                                                                        <label for="fine_amount" class="form-label">Fine Amount (for <?php echo $days_overdue; ?> days overdue)</label>
                                                                        <input type="number" class="form-control" id="fine_amount" name="fine_amount" 
                                                                               value="<?php echo $days_overdue * 5; ?>" step="0.01" min="0">
                                                                    </div>
                                                                <?php else: ?>
                                                                    <input type="hidden" name="fine_amount" value="0">
                                                                <?php endif; ?>
                                                                
                                                                <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-success">Confirm Return</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No books currently borrowed.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>