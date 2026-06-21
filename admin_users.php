<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

// Get all departments for dropdown
$departments = $pdo->query("SELECT id, department_code, department_name FROM departments WHERE is_active = 1 ORDER BY department_name")->fetchAll();

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'create':
                $username = trim($_POST['username']);
                $full_name = trim($_POST['full_name']);
                $mobile = trim($_POST['mobile']);
                $email = trim($_POST['email']);
                $role = $_POST['role'];
                $department = $_POST['department'];
                $admission_number = $_POST['admission_number'] ?? null;
                
                // Check if user already exists
                $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $check->execute([$username, $email]);
                if ($check->fetch()) {
                    $error = "Username or email already exists!";
                } else {
                    $default_password = generateRandomPassword(10);
                    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, mobile_number, email, role, department, admission_number, is_approved, first_login) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)");
                    if ($stmt->execute([$username, $hashed_password, $full_name, $mobile, $email, $role, $department, $admission_number])) {
                        $message = "User created! Password: <strong>$default_password</strong>";
                        logAction($_SESSION['user_id'], 'Create User', "Created user: $username as $role in $department");
                    } else {
                        $error = "Failed to create user";
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $full_name = trim($_POST['full_name']);
                $mobile = trim($_POST['mobile']);
                $email = trim($_POST['email']);
                $role = $_POST['role'];
                $department = $_POST['department'];
                $is_active = $_POST['is_active'] ?? 1;
                $admission_number = $_POST['admission_number'] ?? null;
                
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, mobile_number = ?, email = ?, role = ?, department = ?, is_active = ?, admission_number = ? WHERE id = ?");
                if ($stmt->execute([$full_name, $mobile, $email, $role, $department, $is_active, $admission_number, $id])) {
                    $message = "User updated successfully!";
                    logAction($_SESSION['user_id'], 'Edit User', "Edited user ID: $id");
                } else {
                    $error = "Failed to update user";
                }
                break;
                
            case 'delete':
                $id = $_POST['id'];
                
                if ($id == $_SESSION['user_id']) {
                    $error = "You cannot delete your own account!";
                } else {
                    // Check for related records
                    $has_related = false;
                    $related_records = [];
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE trainer_id = ? OR trainee_id = ?");
                    $stmt->execute([$id, $id]);
                    if ($stmt->fetchColumn() > 0) {
                        $has_related = true;
                        $related_records[] = "assignments";
                    }
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages WHERE user_id = ?");
                    $stmt->execute([$id]);
                    if ($stmt->fetchColumn() > 0) {
                        $has_related = true;
                        $related_records[] = "portfolio pages";
                    }
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM assessments WHERE trainer_id = ?");
                    $stmt->execute([$id]);
                    if ($stmt->fetchColumn() > 0) {
                        $has_related = true;
                        $related_records[] = "assessments";
                    }
                    
                    if ($has_related) {
                        $error = "Cannot delete this user because they have related records: " . implode(", ", $related_records) . ". Please deactivate the user instead.";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        if ($stmt->execute([$id])) {
                            $message = "User deleted successfully!";
                            logAction($_SESSION['user_id'], 'Delete User', "Deleted user ID: $id");
                        } else {
                            $error = "Failed to delete user";
                        }
                    }
                }
                break;
                
            case 'reset_password':
                $id = $_POST['id'];
                $new_password = generateRandomPassword(10);
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("SELECT email, username FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $user = $stmt->fetch();
                
                $stmt = $pdo->prepare("UPDATE users SET password = ?, first_login = 1 WHERE id = ?");
                if ($stmt->execute([$hashed, $id])) {
                    $message = "Password reset! New password: $new_password";
                    logAction($_SESSION['user_id'], 'Reset Password', "Reset password for user ID: $id");
                } else {
                    $error = "Failed to reset password";
                }
                break;
                
            case 'toggle_status':
                $id = $_POST['id'];
                $current_status = $_POST['current_status'];
                $new_status = $current_status == 1 ? 0 : 1;
                $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                if ($stmt->execute([$new_status, $id])) {
                    $message = "User status updated!";
                    logAction($_SESSION['user_id'], 'Toggle Status', "User ID: $id status changed to " . ($new_status ? 'Active' : 'Inactive'));
                } else {
                    $error = "Failed to update status";
                }
                break;
        }
    }
}

// Get all users
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($role_filter)) {
    $sql .= " AND role = ?";
    $params[] = $role_filter;
}

$sql .= " ORDER BY role, full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get statistics
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$active_users = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$pending_approvals = $pdo->query("SELECT COUNT(*) FROM registration_requests WHERE status = 'pending'")->fetchColumn();

$role_counts = [];
$roles = ['admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer', 'trainee'];
foreach ($roles as $r) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
    $stmt->execute([$r]);
    $role_counts[$r] = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stats-card { background: white; border-radius: 10px; padding: 15px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stats-number { font-size: 28px; font-weight: bold; color: #2c3e50; }
        .stats-label { color: #7f8c8d; font-size: 12px; }
        .role-badge { padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 500; display: inline-block; margin: 2px; }
        .role-admin { background: #e74c3c; color: white; }
        .role-principal { background: #2c3e50; color: white; }
        .role-deputy_academics { background: #7f8c8d; color: white; }
        .role-assessment_officer { background: #3498db; color: white; }
        .role-hod { background: #f39c12; color: white; }
        .role-trainer { background: #27ae60; color: white; }
        .role-trainee { background: #1abc9c; color: white; }
        .filter-bar { background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .status-badge-active { background: #27ae60; color: white; padding: 3px 8px; border-radius: 20px; font-size: 11px; }
        .status-badge-inactive { background: #e74c3c; color: white; padding: 3px 8px; border-radius: 20px; font-size: 11px; }
        .department-select { width: 100%; padding: 10px; border-radius: 5px; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-users"></i> Manage Users</div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-plus"></i> Add New User
            </button>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        
        <!-- Statistics Row -->
        <div class="row">
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $total_users; ?></div><div class="stats-label">Total Users</div></div></div>
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $active_users; ?></div><div class="stats-label">Active Users</div></div></div>
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $pending_approvals; ?></div><div class="stats-label">Pending Approvals</div></div></div>
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $role_counts['trainer']; ?></div><div class="stats-label">Trainers</div></div></div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <strong><i class="fas fa-chart-pie"></i> Users by Role:</strong><br>
                    <?php foreach($role_counts as $role => $count): ?>
                        <span class="role-badge role-<?php echo str_replace('_', '', $role); ?>"><?php echo ucfirst(str_replace('_', ' ', $role)); ?>: <?php echo $count; ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="col-md-6">
                    <form method="GET" class="row g-2">
                        <div class="col-md-5"><input type="text" name="search" class="form-control form-control-sm" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>"></div>
                        <div class="col-md-4"><select name="role" class="form-select form-select-sm"><option value="">All Roles</option><?php foreach($roles as $r): ?><option value="<?php echo $r; ?>" <?php echo $role_filter == $r ? 'selected' : ''; ?>><?php echo ucfirst(str_replace('_', ' ', $r)); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-3"><button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search"></i> Filter</button></div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="content-card">
            <div class="table-responsive">
                <table id="usersTable" class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th><th>Department</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="role-badge role-<?php echo str_replace('_', '', $user['role']); ?>"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span></td>
                            <td><?php echo htmlspecialchars($user['department']); ?></div>
                            <td class="<?php echo $user['is_active'] ? 'status-badge-active' : 'status-badge-inactive'; ?>"><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></div>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="resetPassword(<?php echo $user['id']; ?>)"><i class="fas fa-key"></i></button>
                                <button class="btn btn-sm btn-info" onclick="editUser(<?php echo $user['id']; ?>)"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-sm btn-secondary" onclick="toggleStatus(<?php echo $user['id']; ?>, <?php echo $user['is_active']; ?>)"><i class="fas fa-power-off"></i></button>
                                <?php if($user['id'] != $_SESSION['user_id']): ?>
                                <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                             </div>
                         </div>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
        
        <!-- Info Box -->
        <div class="alert alert-info mt-3">
            <i class="fas fa-info-circle"></i> <strong>Note:</strong> Users with related records (assignments, portfolios, assessments) cannot be deleted. Use "Deactivate" instead to disable their account.
        </div>
    </div>
    
    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label>Full Name</label>
                            <input type="text" class="form-control" name="full_name" required>
                        </div>
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label>Mobile Number</label>
                            <input type="tel" class="form-control" name="mobile" required>
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select class="form-control" name="role" id="roleSelect" required>
                                <option value="admin">Admin</option>
                                <option value="principal">Principal</option>
                                <option value="deputy_academics">Deputy Principal Academics</option>
                                <option value="assessment_officer">Assessment Officer</option>
                                <option value="hod">Head of Department (HOD)</option>
                                <option value="trainer">Trainer</option>
                                <option value="trainee">Trainee</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Department</label>
                            <select class="form-control department-select" name="department" id="departmentSelect" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept['department_name']); ?>">
                                        <?php echo htmlspecialchars($dept['department_code'] . ' - ' . $dept['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Select from existing departments</small>
                        </div>
                        <div class="mb-3" id="admissionField" style="display:none;">
                            <label>Admission Number</label>
                            <input type="text" class="form-control" name="admission_number" placeholder="e.g., TVET/2024/001">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label>Full Name</label>
                            <input type="text" class="form-control" name="full_name" id="edit_full_name" required>
                        </div>
                        <div class="mb-3">
                            <label>Mobile Number</label>
                            <input type="tel" class="form-control" name="mobile" id="edit_mobile" required>
                        </div>
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select class="form-control" name="role" id="edit_role" required>
                                <?php foreach(['admin','principal','deputy_academics','assessment_officer','hod','trainer','trainee'] as $r): ?>
                                    <option value="<?php echo $r; ?>"><?php echo ucfirst(str_replace('_', ' ', $r)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Department</label>
                            <select class="form-control department-select" name="department" id="edit_department" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept['department_name']); ?>">
                                        <?php echo htmlspecialchars($dept['department_code'] . ' - ' . $dept['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Admission Number</label>
                            <input type="text" class="form-control" name="admission_number" id="edit_admission">
                        </div>
                        <div class="mb-3">
                            <label>Status</label>
                            <select class="form-control" name="is_active" id="edit_status">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() { 
            $('#usersTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25
            }); 
        });
        
        $('#roleSelect').change(function() { 
            $('#admissionField').toggle($(this).val() == 'trainee'); 
        });
        
        function editUser(id) {
            $.get('get_user.php?id=' + id, function(data) {
                var user = JSON.parse(data);
                $('#edit_id').val(user.id);
                $('#edit_full_name').val(user.full_name);
                $('#edit_mobile').val(user.mobile_number);
                $('#edit_email').val(user.email);
                $('#edit_role').val(user.role);
                $('#edit_department').val(user.department);
                $('#edit_admission').val(user.admission_number);
                $('#edit_status').val(user.is_active);
                $('#editUserModal').modal('show');
            });
        }
        
        function deleteUser(id) {
            if(confirm('Delete this user? This action cannot be undone.')) {
                $('<form method="POST"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'+id+'"></form>').appendTo('body').submit();
            }
        }
        
        function resetPassword(id) {
            if(confirm('Reset password for this user?')) {
                $('<form method="POST"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="'+id+'"></form>').appendTo('body').submit();
            }
        }
        
        function toggleStatus(id, current) {
            $('<form method="POST"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="'+id+'"><input type="hidden" name="current_status" value="'+current+'"></form>').appendTo('body').submit();
        }
    </script>
</body>
</html>