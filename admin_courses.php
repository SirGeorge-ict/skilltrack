<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';
$department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;

// Get all departments for dropdown
$departments = $pdo->query("SELECT id, department_code, department_name FROM departments WHERE is_active = 1 ORDER BY department_name")->fetchAll();

// Get selected department info
$selected_dept = null;
if ($department_id) {
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
    $stmt->execute([$department_id]);
    $selected_dept = $stmt->fetch();
}

// Handle Add Course
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_course'])) {
    $course_code = strtoupper(trim($_POST['course_code']));
    $course_name = trim($_POST['course_name']);
    $description = trim($_POST['description']);
    $department_id = $_POST['department_id'];
    $duration = trim($_POST['duration']);
    $level = trim($_POST['level']);
    
    $check = $pdo->prepare("SELECT id FROM courses WHERE course_code = ?");
    $check->execute([$course_code]);
    
    if ($check->fetch()) {
        $error = "Course code already exists!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, course_description, department_id, duration, level) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$course_code, $course_name, $description, $department_id, $duration, $level])) {
            $message = "Course added successfully!";
        } else {
            $error = "Failed to add course";
        }
    }
}

// Handle Delete Course
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if course has modules
    $check = $pdo->prepare("SELECT COUNT(*) FROM modules WHERE course_id = ?");
    $check->execute([$id]);
    $module_count = $check->fetchColumn();
    
    if ($module_count > 0) {
        $error = "Cannot delete this course because it has $module_count module(s). Delete the modules first.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        if ($stmt->execute([$id])) {
            $message = "Course deleted successfully!";
        } else {
            $error = "Failed to delete course";
        }
    }
}

// Get all courses with department info
$sql = "SELECT c.*, d.department_code, d.department_name,
        (SELECT COUNT(*) FROM modules WHERE course_id = c.id) as module_count
        FROM courses c
        JOIN departments d ON c.department_id = d.id";
        
if ($department_id) {
    $sql .= " WHERE c.department_id = " . $department_id;
}
$sql .= " ORDER BY d.department_name, c.course_code";

$courses = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Courses - Admin</title>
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
            <div class="page-title">
                <i class="fas fa-book"></i> 
                <?php if($selected_dept): ?>
                    Courses in <?php echo htmlspecialchars($selected_dept['department_name']); ?>
                <?php else: ?>
                    All Courses
                <?php endif; ?>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                    <i class="fas fa-plus"></i> Add Course
                </button>
                <a href="admin_departments.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Departments
                </a>
            </div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="content-card">
            <div class="table-responsive">
                <table id="coursesTable" class="table table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th>Duration</th>
                            <th>Level</th>
                            <th>Modules</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($courses as $course): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['department_code']); ?></td>
                            <td><?php echo htmlspecialchars($course['duration']); ?></td>
                            <td><?php echo htmlspecialchars($course['level']); ?></td>
                            <td><span class="badge bg-info"><?php echo $course['module_count']; ?></span></td>
                            <td>
                                <a href="admin_modules.php?course_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-layer-group"></i> Modules
                                </a>
                                <a href="?delete=<?php echo $course['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this course? All modules will be affected!')">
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
    
    <!-- Add Course Modal -->
    <div class="modal fade" id="addCourseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Course Code</label>
                            <input type="text" class="form-control" name="course_code" required placeholder="e.g., DIP-ICT-SFT">
                        </div>
                        <div class="mb-3">
                            <label>Course Name</label>
                            <input type="text" class="form-control" name="course_name" required placeholder="e.g., Diploma in Software Engineering">
                        </div>
                        <div class="mb-3">
                            <label>Department</label>
                            <select class="form-control" name="department_id" required>
                                <option value="">Select Department</option>
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" <?php echo ($department_id == $dept['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['department_code'] . ' - ' . $dept['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Duration</label>
                            <input type="text" class="form-control" name="duration" placeholder="e.g., 3 years, 6 months">
                        </div>
                        <div class="mb-3">
                            <label>Level</label>
                            <select class="form-control" name="level">
                                <option value="Certificate">Certificate</option>
                                <option value="Diploma">Diploma</option>
                                <option value="Higher Diploma">Higher Diploma</option>
                                <option value="Degree">Degree</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="add_course" class="btn btn-primary">Add Course</button>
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
            $('#coursesTable').DataTable();
        });
    </script>
</body>
</html>