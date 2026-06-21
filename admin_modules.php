<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Get course info
$course = null;
if ($course_id) {
    $stmt = $pdo->prepare("SELECT c.*, d.department_name FROM courses c JOIN departments d ON c.department_id = d.id WHERE c.id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
}

// Handle Add Module
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_module'])) {
    $module_number = intval($_POST['module_number']);
    $module_name = trim($_POST['module_name']);
    $description = trim($_POST['description']);
    
    // Check if module number already exists for this course
    $check = $pdo->prepare("SELECT id FROM modules WHERE course_id = ? AND module_number = ?");
    $check->execute([$course_id, $module_number]);
    
    if ($check->fetch()) {
        $error = "Module $module_number already exists for this course!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO modules (module_number, module_name, module_description, course_id) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$module_number, $module_name, $description, $course_id])) {
            $message = "Module added successfully!";
        } else {
            $error = "Failed to add module";
        }
    }
}

// Handle Delete Module
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if module has units
    $check = $pdo->prepare("SELECT COUNT(*) FROM units WHERE module_id = ?");
    $check->execute([$id]);
    $unit_count = $check->fetchColumn();
    
    if ($unit_count > 0) {
        $error = "Cannot delete this module because it has $unit_count unit(s). Delete the units first.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ?");
        if ($stmt->execute([$id])) {
            $message = "Module deleted successfully!";
        } else {
            $error = "Failed to delete module";
        }
    }
}

// Get modules for this course
$modules = [];
if ($course_id) {
    $stmt = $pdo->prepare("SELECT m.*, (SELECT COUNT(*) FROM units WHERE module_id = m.id) as unit_count FROM modules m WHERE m.course_id = ? ORDER BY m.module_number");
    $stmt->execute([$course_id]);
    $modules = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Modules - <?php echo htmlspecialchars($course['course_code'] ?? ''); ?></title>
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
        .module-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .module-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .module-header {
            background: #2c3e50;
            color: white;
            padding: 15px;
            border-radius: 10px 10px 0 0;
        }
        .module-body {
            padding: 15px;
        }
        .unit-list {
            margin-top: 15px;
            padding-left: 20px;
        }
        .unit-item {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <i class="fas fa-layer-group"></i> Modules - 
                <?php if($course): ?>
                    <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                <?php else: ?>
                    Select a Course
                <?php endif; ?>
            </div>
            <div>
                <?php if($course): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModuleModal">
                        <i class="fas fa-plus"></i> Add Module
                    </button>
                <?php endif; ?>
                <a href="admin_courses.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Courses
                </a>
            </div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(!$course): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No course selected</h4>
                <p>Please select a course from the courses page to manage its modules.</p>
                <a href="admin_courses.php" class="btn btn-primary">Go to Courses</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach($modules as $module): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="module-card">
                        <div class="module-header">
                            <h5 class="mb-0">Module <?php echo $module['module_number']; ?></h5>
                            <small><?php echo htmlspecialchars($module['module_name']); ?></small>
                        </div>
                        <div class="module-body">
                            <p class="text-muted small"><?php echo htmlspecialchars(substr($module['module_description'], 0, 100)); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-info"><?php echo $module['unit_count']; ?> Units</span>
                                <div>
                                    <a href="admin_units.php?module_id=<?php echo $module['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-book"></i> Manage Units
                                    </a>
                                    <a href="?delete=<?php echo $module['id']; ?>&course_id=<?php echo $course_id; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this module? All units will be affected!')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if(empty($modules)): ?>
                <div class="col-12">
                    <div class="alert alert-warning text-center">
                        <i class="fas fa-exclamation-triangle"></i> No modules added yet. Click "Add Module" to create modules for this course.
                    </div>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Add Module Modal -->
    <div class="modal fade" id="addModuleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Module</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Module Number</label>
                            <input type="number" class="form-control" name="module_number" required min="1" max="99" placeholder="e.g., 1, 2, 3...">
                            <small class="text-muted">Enter module number (1-99)</small>
                        </div>
                        <div class="mb-3">
                            <label>Module Name</label>
                            <input type="text" class="form-control" name="module_name" required placeholder="e.g., Introduction to Computing">
                            <small class="text-muted">Example: Module 1: Introduction to Computing</small>
                        </div>
                        <div class="mb-3">
                            <label>Description (Optional)</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Brief description of this module"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="add_module" class="btn btn-primary">Add Module</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
</body>
</html>