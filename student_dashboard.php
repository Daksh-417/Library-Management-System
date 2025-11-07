<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();

// If user is admin, redirect to admin dashboard
if (isAdmin()) {
    header("Location: dashboard.php");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get student's information
$user_query = $db->prepare("
    SELECT m.* 
    FROM members m 
    WHERE m.user_id = ?
");
$user_query->execute([$user_id]);
$student = $user_query->fetch(PDO::FETCH_ASSOC);

// Get student's borrowings
$borrowings_query = $db->prepare("
    SELECT br.*, b.title, b.author, b.isbn
    FROM borrow_records br 
    JOIN books b ON br.book_id = b.id 
    WHERE br.member_id = ? 
    ORDER BY br.created_at DESC
");
$borrowings_query->execute([$user_id]);
$borrowings = $borrowings_query->fetchAll(PDO::FETCH_ASSOC);

// Count current borrowings
$current_borrowings = 0;
foreach($borrowings as $borrow) {
    if ($borrow['status'] == 'borrowed' || $borrow['status'] == 'overdue') {
        $current_borrowings++;
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <h4 class="card-title">Welcome, <?php echo $student ? $student['name'] : $_SESSION['username']; ?>!</h4>
            </div>
            <div class="card-body">
                <p class="lead">Welcome to your Student Dashboard. Here you can view your borrowed books and browse the library collection.</p>
                
                <?php if ($student): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Member ID:</strong> <?php echo $student['member_id']; ?></p>
                            <p><strong>Email:</strong> <?php echo $student['email']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Membership Date:</strong> <?php echo $student['membership_date']; ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-success"><?php echo ucfirst($student['status']); ?></span></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h3><?php echo $current_borrowings; ?></h3>
                <p>Books Currently Borrowed</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h3><?php echo count($borrowings); ?></h3>
                <p>Total Books Borrowed</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h3>Browse</h3>
                <p>Find New Books</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">My Borrowing History</h5>
                <a href="browse_books.php" class="btn btn-primary btn-sm">Browse Books</a>
            </div>
            <div class="card-body">
                <?php if (count($borrowings) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Book Title</th>
                                    <th>Author</th>
                                    <th>Borrow Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($borrowings as $borrow): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($borrow['title']); ?></td>
                                        <td><?php echo htmlspecialchars($borrow['author']); ?></td>
                                        <td><?php echo $borrow['borrow_date']; ?></td>
                                        <td><?php echo $borrow['due_date']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $borrow['status'] == 'borrowed' ? 'warning' : 
                                                     ($borrow['status'] == 'returned' ? 'success' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($borrow['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                        <h5>No books borrowed yet</h5>
                        <p class="text-muted">Start by browsing our book collection!</p>
                        <a href="browse_books.php" class="btn btn-primary">Browse Books</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="browse_books.php" class="btn btn-outline-primary mb-2">
                        <i class="fas fa-search"></i> Browse Books
                    </a>
                    <a href="my_borrowings.php" class="btn btn-outline-success mb-2">
                        <i class="fas fa-list"></i> My Borrowings
                    </a>
                    <a href="my_profile.php" class="btn btn-outline-info mb-2">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">Library Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Borrow Period:</strong> 14 days</p>
                <p><strong>Max Books:</strong> 5 books at a time</p>
                <p><strong>Late Fees:</strong> $0.50 per day</p>
                <p><strong>Contact:</strong> library@youruniversity.edu</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>