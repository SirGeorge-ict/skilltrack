<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hod') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'];
$message = '';
$error = '';

// Handle adding new trainer
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_trainer'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    
    $username = strtolower(str_replace(' ', '_', $full_name)) . rand(100, 999);
    $default_password = generateRandomPassword(8);
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, mobile_number, email, department, is_approved, first_login) VALUES (?, ?, 'trainer', ?, ?, ?, ?, 1, 1)");
    if ($stmt->execute([$username, $hashed_password, $full_name, $mobile, $email, $department])) {
        $message = "Trainer added! Username: $username, Password: $default_password";
        logAction($_SESSION['user_id'], 'Add Trainer', "Added trainer: $full_name to $department");
    } else {
        $error = "Failed to add trainer";
    }
}

// Handle deleting trainer
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'trainer' AND department = ?");
    if ($stmt->execute([$id, $department])) {
        $message = "Trainer removed successfully";
        logAction($_SESSION['user_id'], 'Delete Trainer', "Deleted trainer ID: $id");
    } else {
        $error = "Failed to delete trainer";
    }
}

// Get all trainers in department
$trainers = $pdo->prepare("SELECT * FROM users WHERE role = 'trainer' AND department = ? ORDER BY full_name");
$trainers->execute([$department]);
$trainers = $trainers->fetchAll();

// Get statistics
$trainer_count = count($trainers);
$assigned_trainees = $pdo->prepare("SELECT COUNT(*) FROM assignments a JOIN users u ON a.trainee_id = u.id WHERE u.department = ?");
$assigned_trainees->execute([$department]);
$assigned_trainees = $assigned_trainees->fetchColumn();

$total_trainees = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainee' AND department = ?");
$total_trainees->execute([$department]);
$total_trainees = $total_trainees->fetchColumn();

$unassigned_trainees = $total_trainees - $assigned_trainees;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Trainers - HOD Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .stats-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .stats-number { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .dept-badge { background: #3498db; color: white; padding: 5px 15px; border-radius: 20px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-chalkboard-teacher"></i> Manage Trainers - <?php echo htmlspecialchars($department); ?></div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTrainerModal">
                <i class="fas fa-plus"></i> Add New Trainer
            </button>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $trainer_count; ?></div><div>Trainers</div></div></div>
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $total_trainees; ?></div><div>Total Trainees</div></div></div>
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $assigned_trainees; ?></div><div>Assigned Trainees</div></div></div>
            <div class="col-md-3"><div class="stats-card"><div class="stats-number"><?php echo $unassigned_trainees; ?></div><div>Unassigned Trainees</div></div></div>
        </div>
        
        <!-- Trainers Table -->
        <div class="content-card">
            <table id="trainersTable" class="table table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Mobile</th><th>Trainees Assigned</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($trainers as $trainer): 
                        $trainee_count = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE trainer_id = ?");
                        $trainee_count->execute([$trainer['id']]);
                        $trainee_count = $trainee_count->fetchColumn();
                    ?>
                    <tr>
                        <td><?php echo $trainer['id']; ?></td>
                        <td><?php echo htmlspecialchars($trainer['username']); ?></td>
                        <td><?php echo htmlspecialchars($trainer['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($trainer['email']); ?></td>
                        <td><?php echo htmlspecialchars($trainer['mobile_number']); ?></td>
                        <td><span class="badge bg-info"><?php echo $trainee_count; ?></span></td>
                        <td>
                            <a href="hod_assign.php?trainer_id=<?php echo $trainer['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-tasks"></i> Assign</a>
                            <a href="view_portfolio.php?user_id=<?php echo $trainer['id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-eye"></i> View</a>
                            <a href="hod_trainers.php?delete=<?php echo $trainer['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this trainer?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Trainer Modal -->
    <div class="modal fade" id="addTrainerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Trainer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3"><label>Full Name</label><input type="text" class="form-control" name="full_name" required></div>
                        <div class="mb-3"><label>Email</label><input type="email" class="form-control" name="email" required></div>
                        <div class="mb-3"><label>Mobile Number</label><input type="tel" class="form-control" name="mobile" required></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_trainer" class="btn btn-primary">Add Trainer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#trainersTable').DataTable(); });</script>
</body>
</html>