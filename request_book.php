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
$success = '';
$error = '';

// Check if borrow_requests table exists, if not create it
$table_check = $db->query("SHOW TABLES LIKE 'borrow_requests'");
if ($table_check->rowCount() == 0) {
    // Create the table
    $create_table_sql = "
        CREATE TABLE borrow_requests (
            id INT PRIMARY KEY AUTO_INCREMENT,
            book_id INT NOT NULL,
            member_id INT NOT NULL,
            request_date DATE NOT NULL,
            notes TEXT,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            admin_notes TEXT,
            processed_by INT NULL,
            processed_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
            FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
            FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
        )
    ";
    $db->exec($create_table_sql);
}

// Get available books
$books_query = "SELECT * FROM books WHERE available_copies > 0 ORDER BY title";
$books = $db->query($books_query)->fetchAll(PDO::FETCH_ASSOC);

// Handle borrow request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $book_id = $_POST['book_id'];
    $request_date = $_POST['request_date'];
    $notes = $_POST['notes'] ?? '';
    
    // Check if book is available
    $book_check = $db->prepare("SELECT available_copies FROM books WHERE id = ?");
    $book_check->execute([$book_id]);
    $book = $book_check->fetch(PDO::FETCH_ASSOC);
    
    if ($book && $book['available_copies'] > 0) {
        // Check if student already has this book borrowed
        $existing_check = $db->prepare("
            SELECT id FROM borrow_records 
            WHERE book_id = ? AND member_id = ? AND status IN ('borrowed', 'overdue')
        ");
        $existing_check->execute([$book_id, $user_id]);
        
        if ($existing_check->rowCount() == 0) {
            // Create borrow request
            $insert_query = $db->prepare("
                INSERT INTO borrow_requests (book_id, member_id, request_date, notes, status) 
                VALUES (?, ?, ?, ?, 'pending')
            ");
            
            if ($insert_query->execute([$book_id, $user_id, $request_date, $notes])) {
                $success = "Borrow request submitted successfully! The librarian will process your request soon.";
            } else {
                $error = "Failed to submit borrow request!";
            }
        } else {
            $error = "You already have this book borrowed!";
        }
    } else {
        $error = "Selected book is no longer available!";
    }
}

// Get student's pending requests
$requests_query = $db->prepare("
    SELECT br.*, b.title, b.author 
    FROM borrow_requests br 
    JOIN books b ON br.book_id = b.id 
    WHERE br.member_id = ? 
    ORDER BY br.request_date DESC
");
$requests_query->execute([$user_id]);
$pending_requests = $requests_query->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Request to Borrow a Book</h5>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="book_id" class="form-label">Select Book *</label>
                        <select class="form-select" id="book_id" name="book_id" required>
                            <option value="">Choose a book to borrow...</option>
                            <?php foreach($books as $book): ?>
                                <option value="<?php echo $book['id']; ?>">
                                    <?php echo htmlspecialchars($book['title']); ?> by <?php echo htmlspecialchars($book['author']); ?>
                                    (Available: <?php echo $book['available_copies']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="request_date" class="form-label">Request Date *</label>
                        <input type="date" class="form-control" id="request_date" name="request_date" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes (Optional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" 
                                  placeholder="Any special requests or notes..."></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle"></i> How it works:</h6>
                        <ul class="mb-0">
                            <li>Submit a request to borrow a book</li>
                            <li>Librarian will review and approve your request</li>
                            <li>You'll be notified when the book is ready for pickup</li>
                            <li>Maximum borrowing period: 14 days</li>
                        </ul>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Submit Borrow Request</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Pending Requests -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">My Pending Requests</h5>
            </div>
            <div class="card-body">
                <?php if (count($pending_requests) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Request Date</th>
                                    <th>Status</th>
                                    <th>Librarian Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($pending_requests as $request): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($request['title']); ?></strong><br>
                                            <small class="text-muted">by <?php echo htmlspecialchars($request['author']); ?></small>
                                        </td>
                                        <td><?php echo $request['request_date']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $request['status'] == 'approved' ? 'success' : 
                                                     ($request['status'] == 'rejected' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($request['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $request['admin_notes'] ?: 'No notes yet'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5>No Pending Requests</h5>
                        <p class="text-muted">You haven't submitted any borrow requests yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Borrowing Rules</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6><i class="fas fa-clock text-warning"></i> Borrowing Period</h6>
                    <p class="small">14 days per book</p>
                </div>
                <div class="mb-3">
                    <h6><i class="fas fa-book text-primary"></i> Maximum Books</h6>
                    <p class="small">5 books at a time</p>
                </div>
                <div class="mb-3">
                    <h6><i class="fas fa-exclamation-triangle text-danger"></i> Late Fees</h6>
                    <p class="small">$0.50 per day per book</p>
                </div>
                <div class="mb-3">
                    <h6><i class="fas fa-sync-alt text-info"></i> Renewals</h6>
                    <p class="small">2 renewals allowed if no waitlist</p>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="browse_books.php" class="btn btn-outline-primary">
                        <i class="fas fa-search"></i> Browse All Books
                    </a>
                    <a href="my_borrowings.php" class="btn btn-outline-success">
                        <i class="fas fa-list"></i> My Current Borrowings
                    </a>
                    <a href="student_dashboard.php" class="btn btn-outline-info">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>