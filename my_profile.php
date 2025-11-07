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

// Get student profile
$profile_query = $db->prepare("
    SELECT m.*, u.username, u.created_at as account_created
    FROM members m 
    JOIN users u ON m.user_id = u.id
    WHERE m.user_id = ?
");
$profile_query->execute([$user_id]);
$profile = $profile_query->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    
    $update_query = $db->prepare("
        UPDATE members 
        SET name = ?, email = ?, phone = ?, address = ?, updated_at = CURRENT_TIMESTAMP 
        WHERE user_id = ?
    ");
    
    if ($update_query->execute([$name, $email, $phone, $address, $user_id])) {
        $success = "Profile updated successfully!";
        // Refresh profile data
        $profile_query->execute([$user_id]);
        $profile = $profile_query->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = "Failed to update profile!";
    }
}

// Get borrowing statistics
$stats_query = $db->prepare("
    SELECT 
        COUNT(*) as total_borrowed,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as currently_borrowed,
        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_books,
        SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned_books
    FROM borrow_records 
    WHERE member_id = ?
");
$stats_query->execute([$user_id]);
$stats = $stats_query->fetch(PDO::FETCH_ASSOC);

// Helper function to safely display data
function safeDisplay($data) {
    if ($data === null || $data === '') {
        return 'Not provided';
    }
    return htmlspecialchars($data);
}
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">My Profile</h5>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($profile): ?>
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Member ID</label>
                                    <input type="text" class="form-control" value="<?php echo safeDisplay($profile['member_id']); ?>" readonly>
                                    <small class="form-text text-muted">Your unique library member ID</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" value="<?php echo safeDisplay($profile['username']); ?>" readonly>
                                    <small class="form-text text-muted">Your login username</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo safeDisplay($profile['name']); ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo safeDisplay($profile['email']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="text" class="form-control" id="phone" name="phone" 
                                           value="<?php echo safeDisplay($profile['phone']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo safeDisplay($profile['address']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Membership Date</label>
                                    <input type="text" class="form-control" value="<?php echo safeDisplay($profile['membership_date']); ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Account Created</label>
                                    <input type="text" class="form-control" value="<?php echo $profile['account_created'] ? date('M j, Y', strtotime($profile['account_created'])) : 'Unknown'; ?>" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                            <a href="student_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <h6>Profile Not Found</h6>
                        <p>Your member profile could not be found. Please contact the library administrator.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Statistics Card -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Borrowing Statistics</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Total Books Borrowed:</strong>
                    <span class="badge bg-primary float-end"><?php echo $stats['total_borrowed'] ?? 0; ?></span>
                </div>
                <div class="mb-3">
                    <strong>Currently Borrowed:</strong>
                    <span class="badge bg-warning float-end"><?php echo $stats['currently_borrowed'] ?? 0; ?></span>
                </div>
                <div class="mb-3">
                    <strong>Overdue Books:</strong>
                    <span class="badge bg-danger float-end"><?php echo $stats['overdue_books'] ?? 0; ?></span>
                </div>
                <div class="mb-3">
                    <strong>Successfully Returned:</strong>
                    <span class="badge bg-success float-end"><?php echo $stats['returned_books'] ?? 0; ?></span>
                </div>
            </div>
        </div>
        
        <!-- Account Info Card -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">Account Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Member Status:</strong> 
                    <span class="badge bg-<?php echo ($profile && $profile['status'] == 'active') ? 'success' : 'danger'; ?>">
                        <?php echo ($profile && $profile['status']) ? ucfirst($profile['status']) : 'Unknown'; ?>
                    </span>
                </p>
                <p><strong>Last Updated:</strong> 
                    <?php echo ($profile && $profile['updated_at']) ? date('M j, Y', strtotime($profile['updated_at'])) : 'Never'; ?>
                </p>
            </div>
        </div>
        
        <!-- Quick Links Card -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">Quick Links</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="my_borrowings.php" class="btn btn-outline-primary">
                        <i class="fas fa-list"></i> View My Borrowings
                    </a>
                    <a href="browse_books.php" class="btn btn-outline-success">
                        <i class="fas fa-search"></i> Browse Books
                    </a>
                    <a href="request_book.php" class="btn btn-outline-warning">
                        <i class="fas fa-hand-holding"></i> Request to Borrow
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>