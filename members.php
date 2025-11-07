<?php
include 'includes/auth.php';
redirectIfNotLoggedIn();
include 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : '';

// Helper function to safely display data
function safeDisplay($data) {
    if ($data === null || $data === '') {
        return 'Not provided';
    }
    return htmlspecialchars($data);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['action'] == 'add') {
        $member_id = $_POST['member_id'];
        $name = $_POST['name'];
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $membership_date = $_POST['membership_date'];
        $status = $_POST['status'];
        
        $query = "INSERT INTO members (member_id, name, email, phone, address, membership_date, status) 
                  VALUES (:member_id, :name, :email, :phone, :address, :membership_date, :status)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':member_id', $member_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':membership_date', $membership_date);
        $stmt->bindParam(':status', $status);
        
        if ($stmt->execute()) {
            $success = "Member added successfully!";
        } else {
            $error = "Failed to add member!";
        }
    } elseif ($_POST['action'] == 'edit') {
        $id = $_POST['id'];
        $member_id = $_POST['member_id'];
        $name = $_POST['name'];
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $membership_date = $_POST['membership_date'];
        $status = $_POST['status'];
        
        $query = "UPDATE members SET member_id=:member_id, name=:name, email=:email, phone=:phone, 
                  address=:address, membership_date=:membership_date, status=:status WHERE id=:id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':member_id', $member_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':membership_date', $membership_date);
        $stmt->bindParam(':status', $status);
        
        if ($stmt->execute()) {
            $success = "Member updated successfully!";
        } else {
            $error = "Failed to update member!";
        }
    } elseif ($_POST['action'] == 'delete') {
        $id = $_POST['id'];
        
        // Check if member has borrowed books
        $check_query = "SELECT COUNT(*) FROM borrow_records WHERE member_id = :member_id AND status IN ('borrowed', 'overdue')";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':member_id', $id);
        $check_stmt->execute();
        $borrowed_count = $check_stmt->fetchColumn();
        
        if ($borrowed_count > 0) {
            $error = "Cannot delete member. They have borrowed books!";
        } else {
            $query = "DELETE FROM members WHERE id=:id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $success = "Member deleted successfully!";
            } else {
                $error = "Failed to delete member!";
            }
        }
    }
}

// Fetch members for listing
$search = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT * FROM members WHERE name LIKE :search OR member_id LIKE :search OR email LIKE :search ORDER BY name";
$stmt = $db->prepare($query);
$search_term = "%$search%";
$stmt->bindParam(':search', $search_term);
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch member for editing
$member = null;
if ($action == 'edit' && $id) {
    $query = "SELECT * FROM members WHERE id=:id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Generate unique member ID
function generateMemberId() {
    return 'MEM' . date('Ymd') . rand(100, 999);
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
            <h5 class="card-title"><?php echo $action == 'add' ? 'Add New Member' : 'Edit Member'; ?></h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $action; ?>">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="id" value="<?php echo $member['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="member_id" class="form-label">Member ID *</label>
                            <input type="text" class="form-control" id="member_id" name="member_id" 
                                   value="<?php echo $member ? safeDisplay($member['member_id']) : generateMemberId(); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo $member ? safeDisplay($member['name']) : ''; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo $member ? safeDisplay($member['email']) : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   value="<?php echo $member ? safeDisplay($member['phone']) : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3"><?php echo $member ? safeDisplay($member['address']) : ''; ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="membership_date" class="form-label">Membership Date</label>
                            <input type="date" class="form-control" id="membership_date" name="membership_date" 
                                   value="<?php echo $member ? $member['membership_date'] : date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?php echo ($member && $member['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($member && $member['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $action == 'add' ? 'Add Member' : 'Update Member'; ?>
                    </button>
                    <a href="members.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Members Management</h2>
        <a href="members.php?action=add" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Add New Member
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="card-title">All Members</h5>
                </div>
                <div class="col-md-6">
                    <form method="GET" action="" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" placeholder="Search members..." 
                               value="<?php echo safeDisplay($search); ?>">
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
                            <th>Member ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Membership Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($members) > 0): ?>
                            <?php foreach($members as $member): ?>
                                <tr>
                                    <td><?php echo safeDisplay($member['member_id']); ?></td>
                                    <td><?php echo safeDisplay($member['name']); ?></td>
                                    <td><?php echo safeDisplay($member['email']); ?></td>
                                    <td><?php echo safeDisplay($member['phone']); ?></td>
                                    <td><?php echo $member['membership_date']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $member['status'] == 'active' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($member['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="members.php?action=edit&id=<?php echo $member['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $member['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        
                                        <!-- Delete Confirmation Modal -->
                                        <div class="modal fade" id="deleteModal<?php echo $member['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Confirm Delete</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Are you sure you want to delete "<?php echo safeDisplay($member['name']); ?>"?
                                                    </div>
                                                    <div class="modal-footer">
                                                        <form method="POST" action="">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo $member['id']; ?>">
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
                                <td colspan="7" class="text-center">No members found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>