<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'assessment_officer') {
    header("Location: index.php");
    exit();
}

$search = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';

// Build query for all assessments (visible to officer)
$sql = "SELECT a.*, 
        u.full_name as trainer_name, 
        u.department,
        uc.unit_code, 
        uc.unit_name,
        (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id) as submission_count,
        (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id AND status = 'graded') as graded_count,
        (SELECT ROUND(AVG(score), 1) FROM submissions WHERE assessment_id = a.id AND score IS NOT NULL) as avg_score
        FROM assessments a
        JOIN users u ON a.trainer_id = u.id
        JOIN course_units uc ON a.unit_id = uc.id
        WHERE (a.visible_to_officer = 1 OR a.is_active = 1)";

$params = [];

if (!empty($department_filter)) {
    $sql .= " AND u.department = ?";
    $params[] = $department_filter;
}

if (!empty($search)) {
    $sql .= " AND (a.title LIKE ? OR u.full_name LIKE ? OR uc.unit_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assessments = $stmt->fetchAll();

// Get departments for filter
$departments = $pdo->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll();

// Statistics
$stats = [];
$stats['total_assessments'] = count($assessments);
$stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$stats['total_graded'] = $pdo->query("SELECT COUNT(*) FROM submissions WHERE status = 'graded'")->fetchColumn();
$stats['total_pending'] = $pdo->query("SELECT COUNT(*) FROM submissions WHERE status = 'submitted'")->fetchColumn();
$stats['avg_score'] = $pdo->query("SELECT ROUND(AVG(score), 1) FROM submissions WHERE score IS NOT NULL")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Assessments - Assessment Officer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .filter-bar { background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-clipboard-list"></i> All Assessments</div>
            <a href="officer_assessment_reports.php" class="btn btn-info"><i class="fas fa-chart-line"></i> Reports</a>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_submissions']; ?></div><div>Submissions</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_graded']; ?></div><div>Graded</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['total_pending']; ?></div><div>Pending</div></div></div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-2">
                <div class="col-md-5"><input type="text" name="search" class="form-control" placeholder="Search by title, trainer, or unit..." value="<?php echo htmlspecialchars($search); ?>"></div>
                <div class="col-md-4"><select name="department" class="form-select"><option value="">All Departments</option><?php foreach($departments as $dept): ?><option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php echo $department_filter == $dept['department'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($dept['department']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filter</button></div>
            </form>
        </div>
        
        <!-- Assessments Table -->
        <div class="content-card">
            <div class="table-responsive">
                <table id="assessmentsTable" class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr><th>Title</th><th>Trainer</th><th>Department</th><th>Unit</th><th>Submissions</th><th>Avg Score</th><th>Due Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($assessments as $ass): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($ass['title']); ?></strong><br><small><?php echo htmlspecialchars(substr($ass['description'] ?? '', 0, 50)); ?></small></td>
                            <td><?php echo htmlspecialchars($ass['trainer_name']); ?></td>
                            <td><?php echo htmlspecialchars($ass['department']); ?></td>
                            <td><?php echo htmlspecialchars($ass['unit_code']); ?></td>
                            <td class="text-center"><span class="badge bg-info"><?php echo $ass['submission_count']; ?></span><br><small><?php echo $ass['graded_count']; ?> graded</small></div>
                            <td class="text-center"><?php echo $ass['avg_score'] ?: 'N/A'; ?>%</div>
                            <td class="text-center"><?php echo $ass['due_date'] ? date('d M Y', strtotime($ass['due_date'])) : 'No deadline'; ?> </div>
                            <td class="text-center"><a href="assessment_submissions.php?id=<?php echo $ass['id']; ?>" class="btn btn-sm btn-primary">View Submissions</a></div>
                         </div>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#assessmentsTable').DataTable({ order: [[6, 'desc']], pageLength: 10 }); });</script>
</body>
</html>