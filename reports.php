<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();
include 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get report data
$total_books = $db->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_members = $db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
$total_borrowed = $db->query("SELECT COUNT(*) FROM borrow_records WHERE status IN ('borrowed', 'overdue')")->fetchColumn();
$total_returned = $db->query("SELECT COUNT(*) FROM borrow_records WHERE status='returned'")->fetchColumn();

// Popular books
$popular_books = $db->query("
    SELECT b.title, b.author, COUNT(br.id) as borrow_count 
    FROM books b 
    LEFT JOIN borrow_records br ON b.id = br.book_id 
    GROUP BY b.id 
    ORDER BY borrow_count DESC 
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Overdue books
$overdue_books = $db->query("
    SELECT br.*, b.title, m.name, m.member_id, DATEDIFF(CURDATE(), br.due_date) as days_overdue 
    FROM borrow_records br 
    JOIN books b ON br.book_id = b.id 
    JOIN members m ON br.member_id = m.id 
    WHERE br.status = 'overdue' OR (br.status = 'borrowed' AND br.due_date < CURDATE())
    ORDER BY days_overdue DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Monthly statistics
$monthly_stats = $db->query("
    SELECT 
        DATE_FORMAT(borrow_date, '%Y-%m') as month,
        COUNT(*) as borrow_count,
        SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as return_count
    FROM borrow_records 
    WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(borrow_date, '%Y-%m')
    ORDER BY month DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $total_books; ?></h4>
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
                        <h4><?php echo $total_members; ?></h4>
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
                        <h4><?php echo $total_borrowed; ?></h4>
                        <p>Currently Borrowed</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-hand-holding fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $total_returned; ?></h4>
                        <p>Total Returns</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-undo fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Most Popular Books</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Book Title</th>
                                <th>Author</th>
                                <th>Borrow Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($popular_books as $book): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $book['borrow_count']; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Overdue Books</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($overdue_books) > 0): ?>
                                <?php foreach($overdue_books as $book): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                                        <td><?php echo htmlspecialchars($book['name']); ?></td>
                                        <td><?php echo $book['due_date']; ?></td>
                                        <td>
                                            <span class="badge bg-danger"><?php echo $book['days_overdue']; ?> days</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No overdue books!</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Monthly Statistics (Last 6 Months)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Books Borrowed</th>
                                <th>Books Returned</th>
                                <th>Return Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($monthly_stats as $stat): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($stat['month'] . '-01')); ?></td>
                                    <td><?php echo $stat['borrow_count']; ?></td>
                                    <td><?php echo $stat['return_count']; ?></td>
                                    <td>
                                        <?php 
                                        $return_rate = $stat['borrow_count'] > 0 ? 
                                            round(($stat['return_count'] / $stat['borrow_count']) * 100, 2) : 0;
                                        $badge_class = $return_rate >= 80 ? 'bg-success' : 
                                                     ($return_rate >= 60 ? 'bg-warning' : 'bg-danger');
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo $return_rate; ?>%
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
</div>

<?php include 'includes/footer.php'; ?>