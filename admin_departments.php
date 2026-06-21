<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

// Handle Add Department
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_department'])) {
    $dept_code = strtoupper(trim($_POST['department_code']));
    $dept_name = trim($_POST['department_name']);
    $description = trim($_POST['description']);
    
    $check = $pdo->prepare("SELECT id FROM departments WHERE department_code = ?");
    $check->execute([$dept_code]);
    
    if ($check->fetch()) {
        $error = "Department code already exists!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO departments (department_code, department_name, description) VALUES (?, ?, ?)");
        if ($stmt->execute([$dept_code, $dept_name, $description])) {
            $message = "Department added successfully!";
        } else {
            $error = "Failed to add department";
        }
    }
}

// Handle Delete Department
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if department has courses
    $check = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE department_id = ?");
    $check->execute([$id]);
    $course_count = $check->fetchColumn();
    
    if ($course_count > 0) {
        $error = "Cannot delete this department because it has $course_count course(s). Delete the courses first.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        if ($stmt->execute([$id])) {
            $message = "Department deleted successfully!";
        } else {
            $error = "Failed to delete department";
        }
    }
}

// Get all departments
$departments = $pdo->query("
    SELECT d.*, 
           (SELECT COUNT(*) FROM courses WHERE department_id = d.id) as course_count
    FROM departments d 
    ORDER BY d.department_code
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Departments - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
        .top-bar {
            background: white; padding: 15px 20px; border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .page-title { font-size: 24px; font-weight: 600; color: #2c3e50; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-building"></i> Manage Departments</div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                <i class="fas fa-plus"></i> Add Department
            </button>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="content-card">
            <div class="table-responsive">
                <table id="departmentsTable" class="table table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Code</th>
                            <th>Department Name</th>
                            <th>Description</th>
                            <th>Courses</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($departments as $dept): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($dept['department_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($dept['department_name']); ?></td>
                            <td><?php echo htmlspecialchars(substr($dept['description'], 0, 50)); ?></td>
                            <td><span class="badge bg-info"><?php echo $dept['course_count']; ?></span></td>
                            <td>
                                <?php if($dept['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="admin_courses.php?department_id=<?php echo $dept['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-book"></i> View Courses
                                </a>
                                <a href="?delete=<?php echo $dept['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this department? All courses will be affected!')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Add Department Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Department Code</label>
                            <input type="text" class="form-control" name="department_code" required placeholder="e.g., ICT, ENG, BUS">
                        </div>
                        <div class="mb-3">
                            <label>Department Name</label>
                            <input type="text" class="form-control" name="department_name" required placeholder="e.g., Information Technology">
                        </div>
                        <div class="mb-3">
                            <label>Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="add_department" class="btn btn-primary">Add Department</button>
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
            $('#departmentsTable').DataTable();
        });
    </script>
</body>
</html>