<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();
include 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get counts for dashboard
$books_count = $db->query("SELECT COUNT(*) FROM books")->fetchColumn();
$members_count = $db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
$borrowed_count = $db->query("SELECT COUNT(*) FROM borrow_records WHERE status='borrowed'")->fetchColumn();
$overdue_count = $db->query("SELECT COUNT(*) FROM borrow_records WHERE status='overdue'")->fetchColumn();

// Get recent activities
$recent_borrows = $db->query("
    SELECT br.*, b.title, m.name 
    FROM borrow_records br 
    JOIN books b ON br.book_id = b.id 
    JOIN members m ON br.member_id = m.id 
    ORDER BY br.created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>
<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $books_count; ?></h4>
                        <p>Total Books</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-book fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $members_count; ?></h4>
                        <p>Active Members</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $borrowed_count; ?></h4>
                        <p>Books Borrowed</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-hand-holding fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $overdue_count; ?></h4>
                        <p>Overdue Books</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-exclamation-triangle fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Recent Borrow Activities</h5>
            </div>
            <div class="card-body">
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
                            <?php foreach($recent_borrows as $borrow): ?>
                                <tr>
                                    <td><?php echo $borrow['title']; ?></td>
                                    <td><?php echo $borrow['name']; ?></td>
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
                    <a href="books.php?action=add" class="btn btn-outline-primary mb-2">
                        <i class="fas fa-plus"></i> Add New Book
                    </a>
                    <a href="members.php?action=add" class="btn btn-outline-success mb-2">
                        <i class="fas fa-user-plus"></i> Add New Member
                    </a>
                    <a href="borrow.php" class="btn btn-outline-warning mb-2">
                        <i class="fas fa-hand-holding"></i> Borrow Book
                    </a>
                    <a href="return.php" class="btn btn-outline-info mb-2">
                        <i class="fas fa-undo"></i> Return Book
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>