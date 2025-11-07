<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();
include 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $book_id = $_POST['book_id'];
    $member_id = $_POST['member_id'];
    $borrow_date = $_POST['borrow_date'];
    $due_date = $_POST['due_date'];
    
    // Check if book is available
    $book_query = "SELECT available_copies FROM books WHERE id = :book_id";
    $book_stmt = $db->prepare($book_query);
    $book_stmt->bindParam(':book_id', $book_id);
    $book_stmt->execute();
    $book = $book_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($book && $book['available_copies'] > 0) {
        // Check if member is active
        $member_query = "SELECT status FROM members WHERE id = :member_id";
        $member_stmt = $db->prepare($member_query);
        $member_stmt->bindParam(':member_id', $member_id);
        $member_stmt->execute();
        $member = $member_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($member && $member['status'] == 'active') {
            // Create borrow record
            $query = "INSERT INTO borrow_records (book_id, member_id, borrow_date, due_date, status) 
                      VALUES (:book_id, :member_id, :borrow_date, :due_date, 'borrowed')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':book_id', $book_id);
            $stmt->bindParam(':member_id', $member_id);
            $stmt->bindParam(':borrow_date', $borrow_date);
            $stmt->bindParam(':due_date', $due_date);
            
            if ($stmt->execute()) {
                // Update available copies
                $update_query = "UPDATE books SET available_copies = available_copies - 1 WHERE id = :book_id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':book_id', $book_id);
                $update_stmt->execute();
                
                $success = "Book borrowed successfully!";
            } else {
                $error = "Failed to borrow book!";
            }
        } else {
            $error = "Member is not active or not found!";
        }
    } else {
        $error = "Book is not available for borrowing!";
    }
}

// Fetch available books
$books_query = "SELECT * FROM books WHERE available_copies > 0 ORDER BY title";
$books = $db->query($books_query)->fetchAll(PDO::FETCH_ASSOC);

// Fetch active members
$members_query = "SELECT * FROM members WHERE status = 'active' ORDER BY name";
$members = $db->query($members_query)->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title text-center">Borrow Book</h4>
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
                            <option value="">Choose a book...</option>
                            <?php foreach($books as $book): ?>
                                <option value="<?php echo $book['id']; ?>">
                                    <?php echo htmlspecialchars($book['title']); ?> by <?php echo htmlspecialchars($book['author']); ?>
                                    (Available: <?php echo $book['available_copies']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="member_id" class="form-label">Select Member *</label>
                        <select class="form-select" id="member_id" name="member_id" required>
                            <option value="">Choose a member...</option>
                            <?php foreach($members as $member): ?>
                                <option value="<?php echo $member['id']; ?>">
                                    <?php echo htmlspecialchars($member['name']); ?> (<?php echo $member['member_id']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="borrow_date" class="form-label">Borrow Date *</label>
                                <input type="date" class="form-control" id="borrow_date" name="borrow_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="due_date" class="form-label">Due Date *</label>
                                <input type="date" class="form-control" id="due_date" name="due_date" 
                                       value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Borrow Book</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Currently Borrowed Books -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">Currently Borrowed Books</h5>
            </div>
            <div class="card-body">
                <?php
                $borrowed_query = "
                    SELECT br.*, b.title, m.name, m.member_id 
                    FROM borrow_records br 
                    JOIN books b ON br.book_id = b.id 
                    JOIN members m ON br.member_id = m.id 
                    WHERE br.status IN ('borrowed', 'overdue')
                    ORDER BY br.due_date ASC
                ";
                $borrowed_books = $db->query($borrowed_query)->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($borrowed_books) > 0): ?>
                                <?php foreach($borrowed_books as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['title']); ?></td>
                                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                                        <td><?php echo $record['borrow_date']; ?></td>
                                        <td><?php echo $record['due_date']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $record['status'] == 'borrowed' ? 'warning' : 'danger'; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No books currently borrowed.</td>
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