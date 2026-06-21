<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hod') { header("Location: index.php"); exit(); }

$department = $_SESSION['department'] ?? '';
$hod_id = $_SESSION['user_id'];
$message = $error = '';

$current_year = date('Y');
$current_semester = 1;
$stmt = $pdo->query("SELECT academic_year, semester FROM academic_calendar WHERE is_active = 1 LIMIT 1");
if ($stmt && $stmt->rowCount() > 0) { $cal = $stmt->fetch(); $current_year = $cal['academic_year']; $current_semester = $cal['semester']; }

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_unit'])) {
    $trainer_id = $_POST['trainer_id']; $unit_id = $_POST['unit_id']; $academic_year = $_POST['academic_year']; $semester = $_POST['semester'];
    $check = $pdo->prepare("SELECT id FROM trainer_unit_assignments WHERE trainer_id = ? AND unit_id = ? AND academic_year = ? AND semester = ?");
    $check->execute([$trainer_id, $unit_id, $academic_year, $semester]);
    if ($check->fetch()) { $error = "Already assigned this unit."; } 
    else {
        $stmt = $pdo->prepare("INSERT INTO trainer_unit_assignments (trainer_id, unit_id, academic_year, semester, hod_id, status) VALUES (?, ?, ?, ?, ?, 'active')");
        if ($stmt->execute([$trainer_id, $unit_id, $academic_year, $semester, $hod_id])) { $message = "Unit assigned successfully!"; } 
        else { $error = "Failed to assign."; }
    }
}
if (isset($_GET['remove'])) { $stmt = $pdo->prepare("DELETE FROM trainer_unit_assignments WHERE id = ? AND hod_id = ?"); $stmt->execute([$_GET['remove'], $hod_id]); $message = "Assignment removed!"; }

$trainers = $pdo->prepare("SELECT id, full_name, email, role FROM users WHERE (role = 'trainer' OR role = 'hod') AND department = ? ORDER BY role, full_name");
$trainers->execute([$department]); $trainers = $trainers->fetchAll();

$units = $pdo->prepare("SELECT DISTINCT u.*, c.course_code FROM course_units u LEFT JOIN courses c ON u.course_id = c.id LEFT JOIN departments d ON c.department_id = d.id LEFT JOIN elective_unit_departments eud ON u.id = eud.unit_id WHERE u.is_active = 1 AND ((u.unit_type = 'core' AND d.department_name = ?) OR (u.unit_type = 'elective' AND eud.department_id = (SELECT id FROM departments WHERE department_name = ?))) ORDER BY u.unit_type, u.unit_code");
$units->execute([$department, $department]); $units = $units->fetchAll();

$assignments = $pdo->prepare("SELECT tua.*, t.full_name as trainer_name, t.role as trainer_role, u.unit_code, u.unit_name FROM trainer_unit_assignments tua JOIN users t ON tua.trainer_id = t.id JOIN course_units u ON tua.unit_id = u.id WHERE tua.hod_id = ? AND tua.status = 'active' ORDER BY tua.academic_year DESC, tua.semester");
$assignments->execute([$hod_id]); $assignments = $assignments->fetchAll();

$academic_years = $pdo->query("SELECT DISTINCT academic_year FROM academic_calendar ORDER BY academic_year DESC")->fetchAll();
if (empty($academic_years)) { $academic_years = [['academic_year' => date('Y')], ['academic_year' => date('Y')+1]]; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Units - HOD Panel</title>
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
        <div class="top-bar"><div class="page-title"><i class="fas fa-tasks"></i> Assign Units to Staff</div><div><span class="badge bg-primary"><?php echo htmlspecialchars($department); ?></span></div></div>
        <?php if($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <div class="row">
            <div class="col-md-5">
                <div class="content-card">
                    <h4><i class="fas fa-user-plus"></i> Assign Unit</h4>
                    <form method="POST">
                        <div class="mb-3"><label>Academic Year</label><select class="form-select" name="academic_year"><?php foreach($academic_years as $year): ?><option value="<?php echo $year['academic_year']; ?>"><?php echo $year['academic_year']; ?></option><?php endforeach; ?></select></div>
                        <div class="mb-3"><label>Semester</label><select class="form-select" name="semester"><option value="1">Semester 1</option><option value="2">Semester 2</option></select></div>
                        <div class="mb-3"><label>Unit</label><select class="form-select" name="unit_id"><?php foreach($units as $unit): ?><option value="<?php echo $unit['id']; ?>"><?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?></option><?php endforeach; ?></select></div>
                        <div class="mb-3"><label>Assign To</label><select class="form-select" name="trainer_id"><?php foreach($trainers as $trainer): ?><option value="<?php echo $trainer['id']; ?>"><?php echo htmlspecialchars($trainer['full_name']); ?> [<?php echo strtoupper($trainer['role']); ?>]</option><?php endforeach; ?></select><small>You can assign to yourself (HOD) or trainers</small></div>
                        <button type="submit" name="assign_unit" class="btn btn-primary w-100">Assign Unit</button>
                    </form>
                </div>
            </div>
            <div class="col-md-7">
                <div class="content-card">
                    <h4><i class="fas fa-list"></i> Current Assignments</h4>
                    <table class="table table-bordered">
                        <thead class="table-dark"><tr><th>Year</th><th>Sem</th><th>Unit</th><th>Assigned To</th><th>Role</th><th>Action</th></tr></thead>
                        <tbody><?php foreach($assignments as $ass): ?><tr><td><?php echo $ass['academic_year']; ?></td><td><?php echo $ass['semester']; ?></td><td><?php echo htmlspecialchars($ass['unit_code']); ?></td><td><?php echo htmlspecialchars($ass['trainer_name']); ?></td><td><?php echo $ass['trainer_role'] == 'hod' ? '<span class="badge bg-warning">HOD</span>' : '<span class="badge bg-primary">Trainer</span>'; ?></td><td><a href="?remove=<?php echo $ass['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove?')"><i class="fas fa-trash"></i></a></td></tr><?php endforeach; ?></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="content-card"><div class="alert alert-info"><i class="fas fa-chalkboard-user"></i> <strong>As HOD, you can teach units!</strong> Assign units to yourself by selecting your name. You'll then see them in "My Assigned Units".</div></div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>