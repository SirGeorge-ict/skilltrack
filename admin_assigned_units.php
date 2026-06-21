<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { header("Location: index.php"); exit(); }

$user_id = $_SESSION['user_id'];
$current_year = date('Y'); $current_semester = 1;
$stmt = $pdo->query("SELECT academic_year, semester FROM academic_calendar WHERE is_active = 1 LIMIT 1");
if ($stmt && $stmt->rowCount() > 0) { $cal = $stmt->fetch(); $current_year = $cal['academic_year']; $current_semester = $cal['semester']; }

$assigned_units = $pdo->prepare("SELECT tua.*, u.unit_code, u.unit_name, u.unit_description, u.unit_type, u.credits, c.course_code, (SELECT COUNT(*) FROM trainee_unit_enrollment e WHERE e.unit_id = u.id AND e.trainer_id = ? AND e.academic_year = tua.academic_year AND e.semester = tua.semester) as enrolled_count FROM trainer_unit_assignments tua JOIN course_units u ON tua.unit_id = u.id LEFT JOIN courses c ON u.course_id = c.id WHERE tua.trainer_id = ? AND tua.status = 'active' AND tua.academic_year = ? AND tua.semester = ? ORDER BY u.unit_code");
$assigned_units->execute([$user_id, $user_id, $current_year, $current_semester]);
$assigned_units = $assigned_units->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head><title>My Assigned Units - Admin</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"><style>body{background:#f4f6f9}.main-content{margin-left:260px;padding:20px}.unit-card{background:white;border-radius:10px;padding:20px;margin-bottom:20px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}@media(max-width:768px){.main-content{margin-left:0}}</style></head>
<body><?php include 'sidebar.php'; ?>
<div class="main-content"><div class="top-bar"><div class="page-title"><i class="fas fa-book"></i> My Assigned Units</div><div><span class="badge bg-info">Year: <?php echo $current_year; ?></span><span class="badge bg-info">Semester: <?php echo $current_semester; ?></span></div></div>
<?php if(empty($assigned_units)): ?><div class="alert alert-info">No units assigned yet. Contact another admin to assign units to you.</div>
<?php else: ?><div class="row"><?php foreach($assigned_units as $unit): ?>
<div class="col-md-6"><div class="unit-card"><h5><?php echo htmlspecialchars($unit['unit_code']); ?> - <?php echo htmlspecialchars($unit['unit_name']); ?> <span class="badge bg-secondary"><?php echo $unit['credits']; ?> Credits</span></h5><p><?php echo htmlspecialchars(substr($unit['unit_description'] ?? '', 0, 100)); ?></p><div class="btn-group w-100"><a href="admin_create_assessment.php?unit_id=<?php echo $unit['unit_id']; ?>" class="btn btn-primary"><i class="fas fa-plus-circle"></i> Create Assessment</a><a href="admin_assessments.php?unit_id=<?php echo $unit['unit_id']; ?>" class="btn btn-info"><i class="fas fa-list"></i> Assessments</a><a href="admin_trainees_list.php?unit_id=<?php echo $unit['unit_id']; ?>" class="btn btn-success"><i class="fas fa-users"></i> Students (<?php echo $unit['enrolled_count']; ?>)</a></div></div></div>
<?php endforeach; ?></div><?php endif; ?></div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script></body>
</html>