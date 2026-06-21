<?php
session_start();
require_once 'config/db.php';

// Check if user is logged in and is HOD
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hod') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get HOD's department
$stmt = $pdo->prepare("SELECT department FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$hod_department = $user ? $user['department'] : null;

if (!$hod_department) {
    $error = "You are not assigned as HOD for any department. Please contact the administrator.";
}

// Handle assign unit to trainer
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_unit'])) {
    $trainer_id = $_POST['trainer_id'];
    $unit_code = $_POST['unit_code'];
    $unit_name = $_POST['unit_name'];
    $course_id = $_POST['course_id'];
    $academic_year = $_POST['academic_year'];
    $semester = $_POST['semester'];
    $unit_description = $_POST['unit_description'] ?? '';
    
    try {
        // Check if already assigned
        $check = $pdo->prepare("SELECT id FROM trainer_units WHERE trainer_id = ? AND unit_code = ? AND academic_year = ?");
        $check->execute([$trainer_id, $unit_code, $academic_year]);
        
        if ($check->fetch()) {
            $error = "This unit is already assigned to this trainer for the academic year!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO trainer_units (trainer_id, unit_code, unit_name, unit_description, course_id, academic_year, semester) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$trainer_id, $unit_code, $unit_name, $unit_description, $course_id, $academic_year, $semester])) {
                $message = "Unit assigned to trainer successfully!";
            } else {
                $error = "Failed to assign unit";
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Handle remove assignment
if (isset($_GET['remove'])) {
    $assignment_id = $_GET['remove'];
    try {
        $stmt = $pdo->prepare("DELETE FROM trainer_units WHERE id = ?");
        if ($stmt->execute([$assignment_id])) {
            $message = "Assignment removed successfully!";
        } else {
            $error = "Failed to remove assignment";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get all trainers in the department
$trainers = $pdo->prepare("
    SELECT u.id, u.username, u.email, u.full_name 
    FROM users u 
    WHERE u.department = ? AND u.role = 'trainer' AND u.is_active = 1
    ORDER BY u.full_name
");
$trainers->execute([$hod_department]);
$trainers = $trainers->fetchAll();

// Get all courses in the department
$courses = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name 
    FROM courses c 
    JOIN departments d ON c.department_id = d.id
    WHERE d.department_name = ? AND c.is_active = 1
    ORDER BY c.course_name
");
$courses->execute([$hod_department]);
$courses = $courses->fetchAll();

// Get all units (with module and course info) for the department
$units = $pdo->prepare("
    SELECT u.id, u.unit_code, u.unit_name, u.unit_description, u.credits, 
           m.module_number, m.module_name,
           c.id as course_id, c.course_code, c.course_name
    FROM units u
    JOIN modules m ON u.module_id = m.id
    JOIN courses c ON m.course_id = c.id
    JOIN departments d ON c.department_id = d.id
    WHERE d.department_name = ? AND u.is_active = 1
    ORDER BY c.course_name, m.module_number, u.unit_code
");
$units->execute([$hod_department]);
$units = $units->fetchAll();

// Get current assignments
$assignments = $pdo->prepare("
    SELECT tu.*, 
           u.username, u.email, u.full_name,
           c.course_code, c.course_name
    FROM trainer_units tu
    JOIN users u ON tu.trainer_id = u.id
    JOIN courses c ON tu.course_id = c.id
    WHERE u.department = ?
    ORDER BY tu.academic_year DESC, c.course_name
");
$assignments->execute([$hod_department]);
$assignments = $assignments->fetchAll();

// Get unique academic years for dropdown
$current_year = date('Y');
$academic_years = [
    $current_year . '/' . ($current_year + 1),
    ($current_year - 1) . '/' . $current_year,
    ($current_year - 2) . '/' . ($current_year - 1)
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Unit Assignments - HOD Panel</title>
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
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <i class="fas fa-chalkboard-teacher"></i> Unit Assignments
                <?php if($hod_department): ?>
                    <small class="text-muted">(<?php echo htmlspecialchars($hod_department); ?>)</small>
                <?php endif; ?>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal">
                <i class="fas fa-plus"></i> Assign Unit to Trainer
            </button>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(!$hod_department): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> You are not assigned as HOD for any department.
            </div>
        <?php else: ?>
        
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-chalkboard-teacher fa-2x mb-2"></i>
                    <h3><?php echo count($trainers); ?></h3>
                    <p>Trainers in Department</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-book fa-2x mb-2"></i>
                    <h3><?php echo count($courses); ?></h3>
                    <p>Courses</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-tasks fa-2x mb-2"></i>
                    <h3><?php echo count($assignments); ?></h3>
                    <p>Active Assignments</p>
                </div>
            </div>
        </div>
        
        <!-- Current Assignments -->
        <div class="content-card">
            <h5><i class="fas fa-list"></i> Current Unit Assignments</h5>
            <hr>
            <div class="table-responsive">
                <table id="assignmentsTable" class="table table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Trainer</th>
                            <th>Course</th>
                            <th>Unit Code</th>
                            <th>Unit Name</th>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($assignments as $assignment): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($assignment['full_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($assignment['email']); ?></small>
                             </div>
                            <td><?php echo htmlspecialchars($assignment['course_code'] . ' - ' . $assignment['course_name']); ?></div>
                            <td><strong><?php echo htmlspecialchars($assignment['unit_code']); ?></strong></div>
                            <td><?php echo htmlspecialchars($assignment['unit_name']); ?></div>
                            <td><?php echo htmlspecialchars($assignment['academic_year']); ?></div>
                            <td><?php echo $assignment['semester'] ? 'Semester ' . $assignment['semester'] : 'N/A'; ?></div>
                            <td>
                                <a href="?remove=<?php echo $assignment['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this assignment?')">
                                    <i class="fas fa-trash"></i> Remove
                                </a>
                             </div>
                         </div>
                        <?php endforeach; ?>
                        <?php if(empty($assignments)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No assignments found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                 </div>
            </div>
        </div>
        
        <?php endif; ?>
    </div>
    
    <!-- Assign Unit Modal -->
    <div class="modal fade" id="assignModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Assign Unit to Trainer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Select Trainer</label>
                                    <select class="form-control" name="trainer_id" required>
                                        <option value="">Select Trainer</option>
                                        <?php foreach($trainers as $trainer): ?>
                                            <option value="<?php echo $trainer['id']; ?>">
                                                <?php echo htmlspecialchars($trainer['full_name'] . ' (' . $trainer['username'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Select Course</label>
                                    <select class="form-control" id="courseSelect" name="course_id" required>
                                        <option value="">Select Course</option>
                                        <?php foreach($courses as $course): ?>
                                            <option value="<?php echo $course['id']; ?>">
                                                <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Select Unit</label>
                                    <select class="form-control" id="unitSelect" name="unit_code" required>
                                        <option value="">First select a course</option>
                                    </select>
                                    <input type="hidden" name="unit_name" id="unit_name">
                                    <input type="hidden" name="unit_description" id="unit_description">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Academic Year</label>
                                    <select class="form-control" name="academic_year" required>
                                        <?php foreach($academic_years as $year): ?>
                                            <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Semester</label>
                                    <select class="form-control" name="semester">
                                        <option value="1">Semester 1</option>
                                        <option value="2">Semester 2</option>
                                        <option value="3">Semester 3</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="assign_unit" class="btn btn-primary">Assign Unit</button>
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
            $('#assignmentsTable').DataTable({
                order: [[4, 'desc']]
            });
            
            // Dynamic unit selection based on course
            $('#courseSelect').change(function() {
                var courseId = $(this).val();
                var unitSelect = $('#unitSelect');
                
                if (courseId) {
                    $.ajax({
                        url: 'ajax_get_units.php',
                        type: 'POST',
                        data: { course_id: courseId },
                        dataType: 'json',
                        success: function(data) {
                            unitSelect.empty();
                            unitSelect.append('<option value="">Select Unit</option>');
                            if (data.length > 0) {
                                $.each(data, function(key, unit) {
                                    unitSelect.append('<option value="' + unit.unit_code + '" data-unit-name="' + unit.unit_name + '" data-unit-description="' + (unit.unit_description || '') + '">' + unit.unit_code + ' - ' + unit.unit_name + ' (Module ' + unit.module_number + ')</option>');
                                });
                            } else {
                                unitSelect.append('<option value="">No units found for this course</option>');
                            }
                        },
                        error: function() {
                            unitSelect.empty();
                            unitSelect.append('<option value="">Error loading units</option>');
                        }
                    });
                } else {
                    unitSelect.empty();
                    unitSelect.append('<option value="">First select a course</option>');
                }
            });
            
            // When unit is selected, populate hidden fields
            $('#unitSelect').change(function() {
                var selectedOption = $(this).find('option:selected');
                $('#unit_name').val(selectedOption.data('unit-name'));
                $('#unit_description').val(selectedOption.data('unit-description'));
            });
        });
    </script>
</body>
</html>