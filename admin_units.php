<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

$departments = $pdo->query("SELECT id, department_code, department_name FROM departments ORDER BY department_name")->fetchAll();

// Handle Add Unit - Only process if form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_unit'])) {
    $unit_code = isset($_POST['unit_code']) ? trim($_POST['unit_code']) : '';
    $unit_name = isset($_POST['unit_name']) ? trim($_POST['unit_name']) : '';
    $unit_description = isset($_POST['unit_description']) ? trim($_POST['unit_description']) : '';
    $unit_type = isset($_POST['unit_type']) ? $_POST['unit_type'] : 'core';
    $credits = isset($_POST['credits']) ? (int)$_POST['credits'] : 3;
    $hours = isset($_POST['hours']) ? (int)$_POST['hours'] : 45;
    $semester = isset($_POST['semester']) ? (int)$_POST['semester'] : 1;
    $year = isset($_POST['year']) ? (int)$_POST['year'] : 1;
    
    if ($unit_type == 'core') {
        $course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : null;
        $is_elective = 0;
    } else {
        $course_id = null;
        $is_elective = 1;
    }
    
    // Validation
    if (empty($unit_code)) {
        $error = "Unit code is required.";
    } elseif (empty($unit_name)) {
        $error = "Unit name is required.";
    } elseif ($unit_type == 'core' && empty($course_id)) {
        $error = "Please select a course for this core unit.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO course_units (unit_code, unit_name, unit_description, unit_type, is_elective, credits, hours, course_id, semester, year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$unit_code, $unit_name, $unit_description, $unit_type, $is_elective, $credits, $hours, $course_id, $semester, $year])) {
            $unit_id = $pdo->lastInsertId();
            
            // For elective units, assign to selected departments
            if ($unit_type == 'elective' && isset($_POST['departments']) && !empty($_POST['departments'])) {
                $insert_stmt = $pdo->prepare("INSERT INTO elective_unit_departments (unit_id, department_id) VALUES (?, ?)");
                foreach ($_POST['departments'] as $dept_id) {
                    $insert_stmt->execute([$unit_id, $dept_id]);
                }
            }
            $message = "Unit added successfully!";
        } else {
            $error = "Failed to add unit.";
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM course_units WHERE id = ?");
    $stmt->execute([$delete_id]);
    $message = "Unit deleted successfully!";
}

// Get all units
$units = $pdo->query("
    SELECT u.*, c.course_code, c.course_name,
           GROUP_CONCAT(DISTINCT d.department_code SEPARATOR ', ') as assigned_departments
    FROM course_units u
    LEFT JOIN courses c ON u.course_id = c.id
    LEFT JOIN elective_unit_departments eud ON u.id = eud.unit_id
    LEFT JOIN departments d ON eud.department_id = d.id
    GROUP BY u.id
    ORDER BY u.unit_type DESC, u.unit_code
")->fetchAll();

// Get all courses for dropdown
$courses = $pdo->query("
    SELECT c.*, d.department_name 
    FROM courses c 
    JOIN departments d ON c.department_id = d.id 
    ORDER BY d.department_name, c.course_code
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Units - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .badge-core { background: #3498db; padding: 5px 10px; border-radius: 5px; color: white; font-size: 11px; }
        .badge-elective { background: #2ecc71; padding: 5px 10px; border-radius: 5px; color: white; font-size: 11px; }
        .table-responsive { overflow-x: auto; }
        .form-label { font-weight: 500; margin-bottom: 5px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-layer-group"></i> Manage Course Units</div>
        </div>
        
        <?php if(!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Add Unit Form -->
            <div class="col-md-5">
                <div class="content-card">
                    <h4><i class="fas fa-plus-circle"></i> Add New Unit</h4>
                    <hr>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Unit Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="unit_type" id="unit_type" required onchange="toggleUnitType()">
                                <option value="core">Core Unit (Mandatory for specific course)</option>
                                <option value="elective">Elective Unit (Available across departments)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="course_section">
                            <label class="form-label">Course <span class="text-danger">*</span></label>
                            <select class="form-select" name="course_id" id="course_id">
                                <option value="">-- Select Course --</option>
                                <?php foreach($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>">
                                        <?php echo htmlspecialchars($course['department_name'] . ' - ' . $course['course_code'] . ': ' . $course['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Core units belong to ONE specific course</small>
                        </div>
                        
                        <div class="mb-3" id="departments_section" style="display: none;">
                            <label class="form-label">Available to Departments (Elective Unit)</label>
                            <select class="form-select" name="departments[]" multiple size="4" id="departments_select">
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>">
                                        <?php echo htmlspecialchars($dept['department_code'] . ' - ' . $dept['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple departments</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Unit Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="unit_code" required placeholder="e.g., COM101, SFT101">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Unit Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="unit_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="unit_description" rows="2" placeholder="Brief description of the unit"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Credits</label>
                                    <input type="number" class="form-control" name="credits" value="3" min="1" max="10">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Hours</label>
                                    <input type="number" class="form-control" name="hours" value="45" min="1" max="200">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Year of Study</label>
                                    <input type="number" class="form-control" name="year" value="1" min="1" max="4">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Semester</label>
                                    <select class="form-select" name="semester">
                                        <option value="1">Semester 1</option>
                                        <option value="2">Semester 2</option>
                                        <option value="3">Semester 3</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="add_unit" class="btn btn-primary w-100 mt-2">
                            <i class="fas fa-save"></i> Add Unit
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Units List -->
            <div class="col-md-7">
                <div class="content-card">
                    <h4><i class="fas fa-list"></i> All Units</h4>
                    <hr>
                    <div class="table-responsive">
                        <table id="unitsTable" class="table table-bordered table-striped">
                            <thead class="table-dark">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Course / Departments</th>
                                    <th>Credits</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($units)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No units found. Add your first unit above.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($units as $unit): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($unit['unit_code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($unit['unit_name']); ?></td>
                                        <td>
                                            <?php if($unit['unit_type'] == 'core'): ?>
                                                <span class="badge-core">Core</span>
                                            <?php else: ?>
                                                <span class="badge-elective">Elective</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($unit['unit_type'] == 'core'): ?>
                                                <small><?php echo htmlspecialchars($unit['course_code'] ?? 'N/A'); ?></small>
                                            <?php else: ?>
                                                <small><?php echo htmlspecialchars($unit['assigned_departments'] ?? 'All departments'); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $unit['credits']; ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $unit['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this unit? This action cannot be undone.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#unitsTable').DataTable({ 
                order: [[0, 'asc']], 
                pageLength: 25,
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
        
        function toggleUnitType() {
            var unitType = document.getElementById('unit_type').value;
            var courseSection = document.getElementById('course_section');
            var deptSection = document.getElementById('departments_section');
            var courseSelect = document.getElementById('course_id');
            var deptSelect = document.getElementById('departments_select');
            
            if (unitType == 'elective') {
                courseSection.style.display = 'none';
                deptSection.style.display = 'block';
                if (courseSelect) {
                    courseSelect.value = '';
                    courseSelect.removeAttribute('required');
                }
                if (deptSelect) {
                    deptSelect.setAttribute('required', 'required');
                }
            } else {
                courseSection.style.display = 'block';
                deptSection.style.display = 'none';
                if (courseSelect) {
                    courseSelect.setAttribute('required', 'required');
                }
                if (deptSelect) {
                    deptSelect.removeAttribute('required');
                    for(var i = 0; i < deptSelect.options.length; i++) {
                        deptSelect.options[i].selected = false;
                    }
                }
            }
        }
    </script>
</body>
</html>