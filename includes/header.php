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
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?php echo isLoggedIn() ? (isAdmin() ? 'dashboard.php' : 'student_dashboard.php') : 'index.php'; ?>">
                <i class="fas fa-book"></i> Library Management System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <!-- Admin/Librarian Menu -->
                            <li class="nav-item">
                                <a class="nav-link" href="books.php"><i class="fas fa-book"></i> Books</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="members.php"><i class="fas fa-users"></i> Members</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="borrow.php"><i class="fas fa-hand-holding"></i> Borrow</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="return.php"><i class="fas fa-undo"></i> Return</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                            </li>
                        <?php else: ?>
                            <!-- Student/Member Menu -->
                            <li class="nav-item">
                                <a class="nav-link" href="browse_books.php"><i class="fas fa-search"></i> Browse Books</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="request_book.php"><i class="fas fa-hand-holding"></i> Borrow Request</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="my_borrowings.php"><i class="fas fa-list"></i> My Borrowings</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="my_profile.php"><i class="fas fa-user"></i> My Profile</a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <span class="navbar-text me-3">
                                <i class="fas fa-user"></i> 
                                <?php echo $_SESSION['username']; ?>
                                (<?php echo $_SESSION['role']; ?>)
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4">