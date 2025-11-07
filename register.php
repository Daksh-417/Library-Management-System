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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Validate inputs
    if (empty($username) || empty($password) || empty($name)) {
        $error = "Username, password, and name are required!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        // Check if username already exists
        $check_query = "SELECT id FROM users WHERE username = :username";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':username', $username);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error = "Username already exists! Please choose a different one.";
        } else {
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Create user account
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $user_query = "INSERT INTO users (username, password, role) VALUES (:username, :password, 'student')";
                $user_stmt = $db->prepare($user_query);
                $user_stmt->bindParam(':username', $username);
                $user_stmt->bindParam(':password', $hashed_password);
                $user_stmt->execute();
                
                $user_id = $db->lastInsertId();
                
                // Generate unique member ID
                $member_id = 'MEM' . date('Ymd') . str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
                
                // Create member record
                $member_query = "INSERT INTO members (member_id, name, email, phone, address, membership_date, status, user_id) 
                                VALUES (:member_id, :name, :email, :phone, :address, CURDATE(), 'active', :user_id)";
                $member_stmt = $db->prepare($member_query);
                $member_stmt->bindParam(':member_id', $member_id);
                $member_stmt->bindParam(':name', $name);
                $member_stmt->bindParam(':email', $email);
                $member_stmt->bindParam(':phone', $phone);
                $member_stmt->bindParam(':address', $address);
                $member_stmt->bindParam(':user_id', $user_id);
                $member_stmt->execute();
                
                // Commit transaction
                $db->commit();
                
                $success = "Registration successful! You can now login with your username: <strong>$username</strong>";
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $db->rollBack();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title text-center"><i class="fas fa-user-plus"></i> Student Registration</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                    <div class="text-center mt-3">
                        <a href="login.php" class="btn btn-primary">Proceed to Login</a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username *</label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                                           required>
                                    <div class="form-text">Choose a unique username for login</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                                           required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="form-text">Minimum 6 characters</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="text" class="form-control" id="phone" name="phone" 
                                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle"></i> Registration Information</h6>
                            <ul class="mb-0">
                                <li>All fields marked with * are required</li>
                                <li>Your member ID will be automatically generated</li>
                                <li>Your account will be activated immediately</li>
                                <li>You can update your profile after registration</li>
                            </ul>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Register</button>
                            <a href="login.php" class="btn btn-secondary">Already have an account? Login here</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>