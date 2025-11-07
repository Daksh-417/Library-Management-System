<?php
include 'includes/auth.php';

// If user is already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: dashboard.php");
    } else {
        header("Location: student_dashboard.php");
    }
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get featured books (recently added or popular)
$books_query = "
    SELECT * FROM books 
    WHERE available_copies > 0 
    ORDER BY created_at DESC 
    LIMIT 6
";
$books = $db->query($books_query)->fetchAll(PDO::FETCH_ASSOC);

// Get total counts for stats
$total_books = $db->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_members = $db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Public Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-book"></i> Library Management System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#featured-books"><i class="fas fa-book-open"></i> Browse Books</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about"><i class="fas fa-info-circle"></i> About</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="bg-dark text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold">Welcome to Our Library</h1>
                    <p class="lead">Discover thousands of books, connect with knowledge, and expand your horizons with our comprehensive library management system.</p>
                    <div class="mt-4">
                        <a href="register.php" class="btn btn-primary btn-lg me-3">
                            <i class="fas fa-user-plus"></i> Join Now
                        </a>
                        <a href="#featured-books" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-book-open"></i> Browse Books
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <i class="fas fa-book-reader fa-10x text-primary opacity-50"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-4 mb-4">
                    <div class="card border-0 bg-white shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-book fa-3x text-primary mb-3"></i>
                            <h3 class="text-primary"><?php echo $total_books; ?>+</h3>
                            <p class="text-muted">Books Available</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card border-0 bg-white shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-users fa-3x text-success mb-3"></i>
                            <h3 class="text-success"><?php echo $total_members; ?>+</h3>
                            <p class="text-muted">Active Members</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card border-0 bg-white shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-hand-holding fa-3x text-warning mb-3"></i>
                            <h3 class="text-warning">24/7</h3>
                            <p class="text-muted">Online Access</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Books Section -->
    <section id="featured-books" class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <h2 class="display-5 fw-bold">Featured Books</h2>
                    <p class="lead text-muted">Discover our latest additions to the collection</p>
                </div>
            </div>
            
            <div class="row">
                <?php if (count($books) > 0): ?>
                    <?php foreach($books as $book): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                    <h6 class="card-subtitle mb-2 text-muted">by <?php echo htmlspecialchars($book['author']); ?></h6>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <strong>ISBN:</strong> <?php echo $book['isbn']; ?><br>
                                            <strong>Category:</strong> <?php echo $book['category']; ?><br>
                                            <strong>Year:</strong> <?php echo $book['publication_year']; ?>
                                        </small>
                                    </p>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-success">
                                            <?php echo $book['available_copies']; ?> available
                                        </span>
                                        <small class="text-muted">
                                            Publisher: <?php echo $book['publisher']; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle fa-2x mb-3"></i>
                            <h4>No Books Available</h4>
                            <p>Check back later for new additions to our collection.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="row mt-4">
                <div class="col-12 text-center">
                    <a href="register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-plus"></i> Join Now to Borrow Books
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="display-6 fw-bold">About Our Library</h2>
                    <p class="lead">We are committed to providing access to knowledge and fostering a love for reading in our community.</p>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Wide collection of books across all genres</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Easy online booking and management</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Friendly and knowledgeable staff</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Modern digital lending system</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Community events and reading programs</li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <div class="card bg-primary text-white">
                        <div class="card-body p-5">
                            <h3 class="card-title">Get Started Today!</h3>
                            <p class="card-text">Join our growing community of readers and explore the world of knowledge.</p>
                            <div class="mt-4">
                                <a href="register.php" class="btn btn-light btn-lg me-3">
                                    <i class="fas fa-user-plus"></i> Sign Up Free
                                </a>
                                <a href="login.php" class="btn btn-outline-light btn-lg">
                                    <i class="fas fa-sign-in-alt"></i> Member Login
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Library Management System</h5>
                    <p>Efficiently manage your library resources with our comprehensive system.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p>&copy; <?php echo date('Y'); ?> Library Management System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>