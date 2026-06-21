<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$message = '';
$error = '';
$current_year = date('Y');
$current_semester = 1;

// Get all units
$units = $pdo->prepare("SELECT u.id, u.unit_code, u.unit_name, c.course_code FROM course_units u LEFT JOIN courses c ON u.course_id = c.id WHERE u.is_active = 1 ORDER BY u.unit_code");
$units->execute();
$units = $units->fetchAll();

// Get already assigned units
$assigned = $pdo->prepare("SELECT unit_id FROM trainer_unit_assignments WHERE trainer_id = ? AND academic_year = ? AND semester = ?");
$assigned->execute([$admin_id, $current_year, $current_semester]);
$assigned_ids = $assigned->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_unit'])) {
    $unit_id = (int)$_POST['unit_id'];
    $academic_year = $_POST['academic_year'];
    $semester = (int)$_POST['semester'];
    
    $check = $pdo->prepare("SELECT id FROM trainer_unit_assignments WHERE trainer_id = ? AND unit_id = ? AND academic_year = ? AND semester = ?");
    $check->execute([$admin_id, $unit_id, $academic_year, $semester]);
    
    if ($check->fetch()) {
        $error = "Unit already assigned to you for this year/semester.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO trainer_unit_assignments (trainer_id, unit_id, academic_year, semester, hod_id, status) VALUES (?, ?, ?, ?, ?, 'active')");
        if ($stmt->execute([$admin_id, $unit_id, $academic_year, $semester, $admin_id])) {
            $message = "Unit assigned to you successfully!";
            header("Location: admin_assign_units.php");
            exit();
        } else {
            $error = "Failed to assign unit.";
        }
    }
}

if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM trainer_unit_assignments WHERE id = ? AND trainer_id = ?");
    $stmt->execute([$id, $admin_id]);
    $message = "Assignment removed!";
    header("Location: admin_assign_units.php");
    exit();
}

// Get current assignments
$assignments = $pdo->prepare("
    SELECT tua.*, u.unit_code, u.unit_name 
    FROM trainer_unit_assignments tua 
    JOIN course_units u ON tua.unit_id = u.id 
    WHERE tua.trainer_id = ? AND tua.status = 'active'
    ORDER BY tua.academic_year DESC, tua.semester
");
$assignments->execute([$admin_id]);
$assignments = $assignments->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Units to Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-user-plus"></i> Assign Units to Me (Admin)</div>
            <a href="admin_assessments.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Assessments</a>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-5">
                <div class="content-card">
                    <h4><i class="fas fa-plus"></i> Assign New Unit</h4>
                    <hr>
                    <form method="POST">
                        <div class="mb-3">
                            <label>Academic Year</label>
                            <select class="form-select" name="academic_year">
                                <option value="<?php echo date('Y'); ?>"><?php echo date('Y'); ?></option>
                                <option value="<?php echo date('Y')+1; ?>"><?php echo date('Y')+1; ?></option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Semester</label>
                            <select class="form-select" name="semester">
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Select Unit</label>
                            <select class="form-select" name="unit_id" required>
                                <option value="">-- Choose Unit --</option>
                                <?php foreach($units as $unit): ?>
                                    <option value="<?php echo $unit['id']; ?>" <?php echo in_array($unit['id'], $assigned_ids) ? 'disabled' : ''; ?>>
                                        <?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?>
                                        <?php echo in_array($unit['id'], $assigned_ids) ? '(Already Assigned)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="assign_unit" class="btn btn-primary w-100">Assign to Me</button>
                    </form>
                </div>
            </div>
            
            <div class="col-md-7">
                <div class="content-card">
                    <h4><i class="fas fa-list"></i> My Assigned Units</h4>
                    <hr>
                    <?php if(empty($assignments)): ?>
                        <div class="alert alert-info">No units assigned yet. Use the form to assign units to yourself.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-dark">
                                    <tr><th>Year</th><th>Sem</th><th>Unit Code</th><th>Unit Name</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach($assignments as $ass): ?>
                                    <tr>
                                        <td><?php echo $ass['academic_year']; ?></td>
                                        <td><?php echo $ass['semester']; ?></div>
                                        <td><strong><?php echo htmlspecialchars($ass['unit_code']); ?></strong></div>
                                        <td><?php echo htmlspecialchars($ass['unit_name']); ?></div>
                                        <td><a href="?remove=<?php echo $ass['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this assignment?')"><i class="fas fa-trash"></i></a></div>
                                    </div>
                                    <?php endforeach; ?>
                                </tbody>
                             </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="content-card">
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> <strong>How it works:</strong>
                <ol class="mt-2 mb-0">
                    <li>Assign units to yourself using the form above</li>
                    <li>Once assigned, go to "Create Assessment" to create assessments for those units</li>
                    <li>Trainees enrolled in those units will see your assessments</li>
                    <li>You can grade submissions from "My Assessments" page</li>
                </ol>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>