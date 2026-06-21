<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'] ?? 'Academics';

// Department statistics
$stats = [];
$stats['total_trainers'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainer' AND department = ?");
$stats['total_trainers']->execute([$department]);
$stats['total_trainers'] = $stats['total_trainers']->fetchColumn();

$stats['total_trainees'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainee' AND department = ?");
$stats['total_trainees']->execute([$department]);
$stats['total_trainees'] = $stats['total_trainees']->fetchColumn();

$stats['total_portfolios'] = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages WHERE user_id IN (SELECT id FROM users WHERE department = ?)");
$stats['total_portfolios']->execute([$department]);
$stats['total_portfolios'] = $stats['total_portfolios']->fetchColumn();

$stats['total_blocks'] = $pdo->prepare("SELECT COUNT(*) FROM content_blocks WHERE page_id IN (SELECT id FROM portfolio_pages WHERE user_id IN (SELECT id FROM users WHERE department = ?))");
$stats['total_blocks']->execute([$department]);
$stats['total_blocks'] = $stats['total_blocks']->fetchColumn();

$stats['total_assessments'] = $pdo->prepare("SELECT COUNT(*) FROM assessments WHERE trainer_id IN (SELECT id FROM users WHERE department = ?)");
$stats['total_assessments']->execute([$department]);
$stats['total_assessments'] = $stats['total_assessments']->fetchColumn();

$stats['total_submissions'] = $pdo->prepare("SELECT COUNT(s.id) FROM submissions s JOIN assessments a ON s.assessment_id = a.id JOIN users u ON a.trainer_id = u.id WHERE u.department = ?");
$stats['total_submissions']->execute([$department]);
$stats['total_submissions'] = $stats['total_submissions']->fetchColumn();

$stats['avg_score'] = $pdo->prepare("SELECT ROUND(AVG(s.score), 1) FROM submissions s JOIN assessments a ON s.assessment_id = a.id JOIN users u ON a.trainer_id = u.id WHERE u.department = ? AND s.score IS NOT NULL");
$stats['avg_score']->execute([$department]);
$stats['avg_score'] = $stats['avg_score']->fetchColumn();

// Trainer performance
$trainer_performance = $pdo->prepare("
    SELECT u.id, u.full_name, u.email,
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(DISTINCT s.id) as submission_count,
           ROUND(AVG(s.score), 1) as avg_score,
           COUNT(DISTINCT p.id) as portfolio_pages,
           COUNT(DISTINCT pb.id) as content_blocks
    FROM users u
    LEFT JOIN assessments a ON a.trainer_id = u.id
    LEFT JOIN submissions s ON s.assessment_id = a.id
    LEFT JOIN portfolio_pages p ON p.user_id = u.id
    LEFT JOIN content_blocks pb ON pb.page_id = p.id
    WHERE u.role = 'trainer' AND u.department = ?
    GROUP BY u.id
    ORDER BY avg_score DESC
");
$trainer_performance->execute([$department]);
$trainer_performance = $trainer_performance->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Academic Reports - Deputy Principal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .section-title { border-left: 4px solid #3498db; padding-left: 15px; margin: 20px 0; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-chart-line"></i> Academic Reports</div>
            <div>
                <span class="badge bg-primary">Department: <?php echo htmlspecialchars($department); ?></span>
                <button class="btn btn-info" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_trainers']; ?></div><div>Trainers</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_trainees']; ?></div><div>Trainees</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_portfolios']; ?></div><div>Portfolio Pages</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['total_blocks']; ?></div><div>Content Blocks</div></div></div>
        </div>
        
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-danger"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-secondary"><?php echo $stats['total_submissions']; ?></div><div>Submissions</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['avg_score'] ?: 'N/A'; ?>%</div><div>Average Score</div></div></div>
        </div>
        
        <!-- Trainer Performance Table -->
        <div class="section-title"><h4><i class="fas fa-chalkboard-teacher"></i> Trainer Performance</h4></div>
        <div class="content-card">
            <div class="table-responsive">
                <table id="trainerTable" class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Trainer</th>
                            <th>Email</th>
                            <th>Assessments</th>
                            <th>Submissions</th>
                            <th>Avg Score</th>
                            <th>Portfolio Pages</th>
                            <th>Content Blocks</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($trainer_performance as $trainer): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($trainer['full_name']); ?></strong> </div>
                            <td><?php echo htmlspecialchars($trainer['email']); ?> </div>
                            <td><span class="badge bg-primary"><?php echo $trainer['assessment_count']; ?></span> </div>
                            <td><span class="badge bg-info"><?php echo $trainer['submission_count']; ?></span> </div>
                            <td><?php echo $trainer['avg_score'] ? $trainer['avg_score'] . '%' : 'N/A'; ?> </div>
                            <td><span class="badge bg-success"><?php echo $trainer['portfolio_pages']; ?></span> </div>
                            <td><span class="badge bg-warning"><?php echo $trainer['content_blocks']; ?></span> </div>
                            <td><a href="view_portfolio.php?user_id=<?php echo $trainer['id']; ?>" class="btn btn-sm btn-info" target="_blank"><i class="fas fa-eye"></i> View</a> </div>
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
    <script>
        $(document).ready(function() {
            $('#trainerTable').DataTable({ order: [[4, 'desc']], pageLength: 10 });
        });
    </script>
</body>
</html>