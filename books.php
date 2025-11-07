<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();
include 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['action'] == 'add') {
        $title = $_POST['title'];
        $author = $_POST['author'];
        $isbn = $_POST['isbn'];
        $publication_year = $_POST['publication_year'];
        $publisher = $_POST['publisher'];
        $category = $_POST['category'];
        $total_copies = $_POST['total_copies'];
        
        $query = "INSERT INTO books (title, author, isbn, publication_year, publisher, category, total_copies, available_copies) 
                  VALUES (:title, :author, :isbn, :publication_year, :publisher, :category, :total_copies, :total_copies)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':author', $author);
        $stmt->bindParam(':isbn', $isbn);
        $stmt->bindParam(':publication_year', $publication_year);
        $stmt->bindParam(':publisher', $publisher);
        $stmt->bindParam(':category', $category);
        $stmt->bindParam(':total_copies', $total_copies);
        
        if ($stmt->execute()) {
            $success = "Book added successfully!";
        } else {
            $error = "Failed to add book!";
        }
    } elseif ($_POST['action'] == 'edit') {
        $id = $_POST['id'];
        $title = $_POST['title'];
        $author = $_POST['author'];
        $isbn = $_POST['isbn'];
        $publication_year = $_POST['publication_year'];
        $publisher = $_POST['publisher'];
        $category = $_POST['category'];
        $total_copies = $_POST['total_copies'];
        
        // Calculate available copies based on borrowed books
        $borrowed_query = "SELECT COUNT(*) FROM borrow_records WHERE book_id = :book_id AND status IN ('borrowed', 'overdue')";
        $borrowed_stmt = $db->prepare($borrowed_query);
        $borrowed_stmt->bindParam(':book_id', $id);
        $borrowed_stmt->execute();
        $borrowed_count = $borrowed_stmt->fetchColumn();
        
        $available_copies = $total_copies - $borrowed_count;
        
        $query = "UPDATE books SET title=:title, author=:author, isbn=:isbn, publication_year=:publication_year, 
                  publisher=:publisher, category=:category, total_copies=:total_copies, available_copies=:available_copies 
                  WHERE id=:id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':author', $author);
        $stmt->bindParam(':isbn', $isbn);
        $stmt->bindParam(':publication_year', $publication_year);
        $stmt->bindParam(':publisher', $publisher);
        $stmt->bindParam(':category', $category);
        $stmt->bindParam(':total_copies', $total_copies);
        $stmt->bindParam(':available_copies', $available_copies);
        
        if ($stmt->execute()) {
            $success = "Book updated successfully!";
        } else {
            $error = "Failed to update book!";
        }
    } elseif ($_POST['action'] == 'delete') {
        $id = $_POST['id'];
        
        // Check if book is currently borrowed
        $check_query = "SELECT COUNT(*) FROM borrow_records WHERE book_id = :book_id AND status IN ('borrowed', 'overdue')";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':book_id', $id);
        $check_stmt->execute();
        $borrowed_count = $check_stmt->fetchColumn();
        
        if ($borrowed_count > 0) {
            $error = "Cannot delete book. It is currently borrowed!";
        } else {
            $query = "DELETE FROM books WHERE id=:id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $success = "Book deleted successfully!";
            } else {
                $error = "Failed to delete book!";
            }
        }
    }
}

// Fetch books for listing
$search = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT * FROM books WHERE title LIKE :search OR author LIKE :search OR isbn LIKE :search ORDER BY title";
$stmt = $db->prepare($query);
$search_term = "%$search%";
$stmt->bindParam(':search', $search_term);
$stmt->execute();
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch book for editing
$book = null;
if ($action == 'edit' && $id) {
    $query = "SELECT * FROM books WHERE id=:id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $book = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<?php include 'includes/header.php'; ?>

<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($action == 'add' || $action == 'edit'): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="card-title"><?php echo $action == 'add' ? 'Add New Book' : 'Edit Book'; ?></h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $action; ?>">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="id" value="<?php echo $book['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo $book ? $book['title'] : ''; ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="author" class="form-label">Author *</label>
                            <input type="text" class="form-control" id="author" name="author" 
                                   value="<?php echo $book ? $book['author'] : ''; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="isbn" class="form-label">ISBN</label>
                            <input type="text" class="form-control" id="isbn" name="isbn" 
                                   value="<?php echo $book ? $book['isbn'] : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="publication_year" class="form-label">Publication Year</label>
                            <input type="number" class="form-control" id="publication_year" name="publication_year" 
                                   value="<?php echo $book ? $book['publication_year'] : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="publisher" class="form-label">Publisher</label>
                            <input type="text" class="form-control" id="publisher" name="publisher" 
                                   value="<?php echo $book ? $book['publisher'] : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <input type="text" class="form-control" id="category" name="category" 
                                   value="<?php echo $book ? $book['category'] : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="total_copies" class="form-label">Total Copies *</label>
                    <input type="number" class="form-control" id="total_copies" name="total_copies" 
                           value="<?php echo $book ? $book['total_copies'] : '1'; ?>" min="1" required>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $action == 'add' ? 'Add Book' : 'Update Book'; ?>
                    </button>
                    <a href="books.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Books Management</h2>
        <a href="books.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Book
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="card-title">All Books</h5>
                </div>
                <div class="col-md-6">
                    <form method="GET" action="" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" placeholder="Search books..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-outline-primary">Search</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Author</th>
                            <th>ISBN</th>
                            <th>Category</th>
                            <th>Total Copies</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($books) > 0): ?>
                            <?php foreach($books as $book): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                    <td><?php echo htmlspecialchars($book['category']); ?></td>
                                    <td><?php echo $book['total_copies']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $book['available_copies'] > 0 ? 'success' : 'danger'; ?>">
                                            <?php echo $book['available_copies']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="books.php?action=edit&id=<?php echo $book['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $book['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        
                                        <!-- Delete Confirmation Modal -->
                                        <div class="modal fade" id="deleteModal<?php echo $book['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Confirm Delete</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Are you sure you want to delete "<?php echo htmlspecialchars($book['title']); ?>"?
                                                    </div>
                                                    <div class="modal-footer">
                                                        <form method="POST" action="">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo $book['id']; ?>">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger">Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No books found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>