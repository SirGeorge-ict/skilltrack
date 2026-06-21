<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hod') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'];
$message = '';
$error = '';

// Handle adding new trainee
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_trainee'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $admission_number = trim($_POST['admission_number']);
    
    $username = strtolower(str_replace(' ', '_', $full_name)) . rand(100, 999);
    $default_password = generateRandomPassword(8);
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, mobile_number, email, admission_number, department, is_approved, first_login) VALUES (?, ?, 'trainee', ?, ?, ?, ?, ?, 1, 1)");
    if ($stmt->execute([$username, $hashed_password, $full_name, $mobile, $email, $admission_number, $department])) {
        $message = "Trainee added! Username: $username, Password: $default_password";
        logAction($_SESSION['user_id'], 'Add Trainee', "Added trainee: $full_name to $department");
    } else {
        $error = "Failed to add trainee";
    }
}

// Handle deleting trainee
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'trainee' AND department = ?");
    if ($stmt->execute([$id, $department])) {
        $message = "Trainee removed successfully";
        logAction($_SESSION['user_id'], 'Delete Trainee', "Deleted trainee ID: $id");
    } else {
        $error = "Failed to delete trainee";
    }
}

// Get all trainees in department
$trainees = $pdo->prepare("SELECT * FROM users WHERE role = 'trainee' AND department = ? ORDER BY full_name");
$trainees->execute([$department]);
$trainees = $trainees->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Trainees - HOD Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-user-graduate"></i> Manage Trainees - <?php echo htmlspecialchars($department); ?></div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTraineeModal">
                <i class="fas fa-plus"></i> Add New Trainee
            </button>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="content-card">
            <table id="traineesTable" class="table table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th><th>Admission No</th><th>Full Name</th><th>Email</th><th>Mobile</th><th>Assigned Trainer</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($trainees as $trainee): 
                        $trainer = $pdo->prepare("SELECT u.full_name FROM assignments a JOIN users u ON a.trainer_id = u.id WHERE a.trainee_id = ?");
                        $trainer->execute([$trainee['id']]);
                        $trainer = $trainer->fetch();
                    ?>
                    <tr>
                        <td><?php echo $trainee['id']; ?></td>
                        <td><?php echo htmlspecialchars($trainee['admission_number']); ?></td>
                        <td><?php echo htmlspecialchars($trainee['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($trainee['email']); ?></td>
                        <td><?php echo htmlspecialchars($trainee['mobile_number']); ?></td>
                        <td><?php echo $trainer ? htmlspecialchars($trainer['full_name']) : '<span class="badge bg-warning">Not Assigned</span>'; ?></td>
                        <td>
                            <a href="hod_assign.php?trainee_id=<?php echo $trainee['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-user-plus"></i> Assign</a>
                            <a href="view_portfolio.php?user_id=<?php echo $trainee['id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-eye"></i> View</a>
                            <a href="hod_trainees.php?delete=<?php echo $trainee['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this trainee?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Trainee Modal -->
    <div class="modal fade" id="addTraineeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Trainee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3"><label>Full Name</label><input type="text" class="form-control" name="full_name" required></div>
                        <div class="mb-3"><label>Email</label><input type="email" class="form-control" name="email" required></div>
                        <div class="mb-3"><label>Mobile Number</label><input type="tel" class="form-control" name="mobile" required></div>
                        <div class="mb-3"><label>Admission Number</label><input type="text" class="form-control" name="admission_number" required></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_trainee" class="btn btn-primary">Add Trainee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#traineesTable').DataTable(); });</script>
</body>
</html>