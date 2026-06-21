<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$user_id = $_GET['user_id'] ?? 0;
$role = $_GET['role'] ?? '';

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: deputy_portfolios.php");
    exit();
}

// Get assessments created by this user
$assessments = [];
$total_submissions = 0;
$total_graded = 0;

$assessments_stmt = $pdo->prepare("
    SELECT a.*, 
           (SELECT COUNT(*) FROM assessment_submissions WHERE assessment_id = a.id) as submission_count,
           (SELECT COUNT(*) FROM assessment_submissions WHERE assessment_id = a.id AND status = 'graded') as graded_count,
           (SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE assessment_id = a.id AND score IS NOT NULL) as avg_score
    FROM assessments a
    WHERE a.trainer_id = ?
    ORDER BY a.created_at DESC
");
$assessments_stmt->execute([$user_id]);
$assessments = $assessments_stmt->fetchAll();

foreach($assessments as $a) {
    $total_submissions += $a['submission_count'];
    $total_graded += $a['graded_count'];
}

// Portfolio count
$portfolio_count = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages WHERE user_id = ?");
$portfolio_count->execute([$user_id]);
$portfolio_count = $portfolio_count->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessments - <?php echo htmlspecialchars($user['full_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-tasks"></i> Assessments by <?php echo htmlspecialchars($user['full_name']); ?></div>
            <a href="deputy_portfolios.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Staff</a>
        </div>
        
        <!-- User Info -->
        <div class="content-card">
            <div class="row">
                <div class="col-md-3"><strong>Name:</strong> <?php echo htmlspecialchars($user['full_name']); ?></div>
                <div class="col-md-3"><strong>Role:</strong> <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></div>
                <div class="col-md-3"><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></div>
                <div class="col-md-3"><strong>Portfolio Pages:</strong> <?php echo $portfolio_count; ?></div>
            </div>
        </div>
        
        <?php if(empty($assessments)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No assessments found</h4>
                <p><?php echo htmlspecialchars($user['full_name']); ?> has not created any assessments yet.</p>
            </div>
        <?php else: ?>
            <!-- Statistics -->
            <div class="row">
                <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo count($assessments); ?></div><div>Total Assessments</div></div></div>
                <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $total_submissions; ?></div><div>Total Submissions</div></div></div>
                <div class="col-md-4"><div class="stat-card"><div class="stat-number text-warning"><?php echo $total_graded; ?></div><div>Graded</div></div></div>
            </div>
            
            <!-- Assessments Table -->
            <div class="content-card">
                <div class="table-responsive">
                    <table id="assessmentsTable" class="table table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Title</th><th>Type</th><th>Submissions</th><th>Graded</th><th>Avg Score</th><th>Status</th><th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($assessments as $assessment): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($assessment['title']); ?></strong><br><small><?php echo htmlspecialchars(substr($assessment['description'], 0, 50)); ?></small></td>
                                <td><?php echo ucfirst($assessment['assessment_type']); ?></td>
                                <td><?php echo $assessment['submission_count']; ?></td>
                                <td><?php echo $assessment['graded_count']; ?></td>
                                <td><?php echo $assessment['avg_score'] ?: 'N/A'; ?>%</div>
                                <td><span class="badge bg-<?php echo $assessment['is_public'] ? 'success' : 'warning'; ?>"><?php echo $assessment['is_public'] ? 'Published' : 'Draft'; ?></span></div>
                                <td>
                                    <a href="deputy_assessment_submissions.php?assessment_id=<?php echo $assessment['id']; ?>&trainer_id=<?php echo $user_id; ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> View Submissions
                                    </a>
                                 </div>
                             </div>
                            <?php endforeach; ?>
                        </tbody>
                     </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="alert alert-secondary mt-3">
            <i class="fas fa-info-circle"></i> <strong>Note:</strong> This page shows all assessments created by this staff member.
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#assessmentsTable').DataTable(); });</script>
</body>
</html>