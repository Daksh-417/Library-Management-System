<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();

// Redirect admin users
if (isAdmin()) {
    header("Location: books.php");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Build query
$query = "SELECT * FROM books WHERE available_copies > 0";
$params = [];

if (!empty($search)) {
    $query .= " AND (title LIKE :search OR author LIKE :search OR isbn LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($category)) {
    $query .= " AND category = :category";
    $params[':category'] = $category;
}

$query .= " ORDER BY title";

$stmt = $db->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$categories = $db->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>

<?php include 'includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Browse Books</h2>
</div>

<div class="card">
    <div class="card-header">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search books by title, author, or ISBN..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-4">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo $category == $cat ? 'selected' : ''; ?>>
                            <?php echo $cat; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Search</button>
            </div>
        </form>
    </div>
    <div class="card-body">
        <div class="row">
            <?php if (count($books) > 0): ?>
                <?php foreach($books as $book): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted">by <?php echo htmlspecialchars($book['author']); ?></h6>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <strong>ISBN:</strong> <?php echo $book['isbn']; ?><br>
                                        <strong>Category:</strong> <?php echo $book['category']; ?><br>
                                        <strong>Year:</strong> <?php echo $book['publication_year']; ?><br>
                                        <strong>Publisher:</strong> <?php echo $book['publisher']; ?>
                                    </small>
                                </p>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-success"><?php echo $book['available_copies']; ?> available</span>
                                    <small class="text-muted">Total: <?php echo $book['total_copies']; ?> copies</small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        No books found matching your criteria.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>