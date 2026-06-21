<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'assessment_officer') {
    header("Location: index.php");
    exit();
}

$department_filter = $_GET['department'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query for assessments
$sql = "SELECT a.*, 
        u.full_name as trainer_name, 
        u.department,
        (SELECT COUNT(*) FROM assessment_submissions WHERE assessment_id = a.id) as submission_count,
        (SELECT COUNT(*) FROM assessment_submissions WHERE assessment_id = a.id AND status = 'graded') as graded_count,
        (SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE assessment_id = a.id AND score IS NOT NULL) as avg_score
        FROM assessments a
        JOIN users u ON a.trainer_id = u.id
        WHERE (a.visible_to_officer = 1 OR a.is_public = 1)";

$params = [];

if (!empty($department_filter)) {
    $sql .= " AND u.department = ?";
    $params[] = $department_filter;
}

if (!empty($status_filter)) {
    if ($status_filter == 'published') {
        $sql .= " AND a.is_public = 1";
    } elseif ($status_filter == 'draft') {
        $sql .= " AND a.is_public = 0";
    }
}

if (!empty($search)) {
    $sql .= " AND (a.title LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assessments = $stmt->fetchAll();

// Get departments for filter
$departments = $pdo->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll();

// Get statistics
$stats = [];
$stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments WHERE visible_to_officer = 1 OR is_public = 1")->fetchColumn();
$stats['published_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments WHERE is_public = 1")->fetchColumn();
$stats['draft_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments WHERE is_public = 0 AND visible_to_officer = 1")->fetchColumn();
$stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn();
$stats['graded_submissions'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions WHERE status = 'graded'")->fetchColumn();
$stats['pending_submissions'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions WHERE status = 'submitted'")->fetchColumn();
$stats['avg_score'] = $pdo->query("SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE score IS NOT NULL")->fetchColumn();
$stats['pass_rate'] = $pdo->query("SELECT ROUND(SUM(CASE WHEN score >= 50 THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) FROM assessment_submissions WHERE score IS NOT NULL")->fetchColumn();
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
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .status-published { background: #27ae60; color: white; padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        .status-draft { background: #e74c3c; color: white; padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        .filter-bar { background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .assessment-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-clipboard-list"></i> All Assessments</div>
            <button class="btn btn-info" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_assessments']; ?></div><div>Total Assessments</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['published_assessments']; ?></div><div>Published</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['draft_assessments']; ?></div><div>Draft</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_submissions']; ?></div><div>Submissions</div></div></div>
        </div>
        
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['graded_submissions']; ?></div><div>Graded</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['pending_submissions']; ?></div><div>Pending</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['avg_score']; ?>%</div><div>Average Score</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['pass_rate']; ?>%</div><div>Pass Rate</div></div></div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search by title or trainer..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="department" class="form-select">
                        <option value="">All Departments</option>
                        <?php foreach($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php echo $department_filter == $dept['department'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['department']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="published" <?php echo $status_filter == 'published' ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo $status_filter == 'draft' ? 'selected' : ''; ?>>Draft</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filter</button>
                    <a href="assessments.php" class="btn btn-secondary w-100 mt-1">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Assessments List -->
        <div class="row">
            <?php foreach($assessments as $assessment): ?>
            <div class="col-md-6">
                <div class="assessment-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <h5><?php echo htmlspecialchars($assessment['title']); ?></h5>
                        <span class="<?php echo $assessment['is_public'] ? 'status-published' : 'status-draft'; ?>">
                            <?php echo $assessment['is_public'] ? 'Published' : 'Draft'; ?>
                        </span>
                    </div>
                    <p class="text-muted small">
                        <strong>Trainer:</strong> <?php echo htmlspecialchars($assessment['trainer_name']); ?> | 
                        <strong>Department:</strong> <?php echo htmlspecialchars($assessment['department']); ?> |
                        <strong>Type:</strong> <?php echo ucfirst($assessment['assessment_type']); ?>
                    </p>
                    <p><?php echo htmlspecialchars(substr($assessment['description'], 0, 100)); ?></p>
                    
                    <div class="row text-center mt-3">
                        <div class="col-4">
                            <div class="border rounded p-2">
                                <div class="h6 mb-0"><?php echo $assessment['submission_count']; ?></div>
                                <small>Submissions</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-2">
                                <div class="h6 mb-0"><?php echo $assessment['graded_count']; ?></div>
                                <small>Graded</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-2">
                                <div class="h6 mb-0"><?php echo $assessment['avg_score'] ?: 'N/A'; ?></div>
                                <small>Avg Score</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <a href="assessment_submissions.php?id=<?php echo $assessment['id']; ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-eye"></i> View Submissions
                        </a>
                        <a href="assessment_reports.php?assessment_id=<?php echo $assessment['id']; ?>" class="btn btn-info btn-sm">
                            <i class="fas fa-chart-bar"></i> Report
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if(empty($assessments)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-2x"></i>
                        <h4>No assessments found</h4>
                        <p>Try adjusting your filters or check back later.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
</body>
</html>