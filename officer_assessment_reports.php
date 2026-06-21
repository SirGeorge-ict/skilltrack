<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'assessment_officer') {
    header("Location: index.php");
    exit();
}

// Overall statistics
$overall_stats = [];
$overall_stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments WHERE visible_to_officer = 1 OR is_active = 1")->fetchColumn();
$overall_stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$overall_stats['total_graded'] = $pdo->query("SELECT COUNT(*) FROM submissions WHERE status = 'graded'")->fetchColumn();
$overall_stats['total_pending'] = $pdo->query("SELECT COUNT(*) FROM submissions WHERE status = 'submitted'")->fetchColumn();
$overall_stats['avg_score'] = $pdo->query("SELECT ROUND(AVG(score), 1) FROM submissions WHERE score IS NOT NULL")->fetchColumn();
$overall_stats['pass_rate'] = $pdo->query("SELECT ROUND(SUM(CASE WHEN score >= 50 THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) FROM submissions WHERE score IS NOT NULL")->fetchColumn();

// Department performance
$dept_performance = $pdo->query("
    SELECT u.department,
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(s.id) as submission_count,
           ROUND(AVG(s.score), 1) as avg_score,
           ROUND(SUM(CASE WHEN s.score >= 50 THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate
    FROM users u
    JOIN assessments a ON a.trainer_id = u.id
    LEFT JOIN submissions s ON s.assessment_id = a.id
    WHERE a.visible_to_officer = 1 OR a.is_active = 1
    GROUP BY u.department
")->fetchAll();

// Trainer performance
$trainer_performance = $pdo->query("
    SELECT u.full_name, u.department,
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(s.id) as submission_count,
           ROUND(AVG(s.score), 1) as avg_score,
           ROUND(SUM(CASE WHEN s.score >= 50 THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate
    FROM users u
    JOIN assessments a ON a.trainer_id = u.id
    LEFT JOIN submissions s ON s.assessment_id = a.id
    WHERE a.visible_to_officer = 1 OR a.is_active = 1
    GROUP BY u.id
    ORDER BY avg_score DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessment Reports - Officer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            <div class="page-title"><i class="fas fa-chart-line"></i> Assessment Reports</div>
            <button class="btn btn-info" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
        
        <!-- Overall Statistics -->
        <div class="section-title"><h4><i class="fas fa-chart-bar"></i> Overall Statistics</h4></div>
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $overall_stats['total_assessments']; ?></div><div>Assessments</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $overall_stats['total_submissions']; ?></div><div>Submissions</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $overall_stats['total_graded']; ?></div><div>Graded</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $overall_stats['total_pending']; ?></div><div>Pending</div></div></div>
        </div>
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $overall_stats['avg_score']; ?>%</div><div>Average Score</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $overall_stats['pass_rate']; ?>%</div><div>Pass Rate</div></div></div>
        </div>
        
        <!-- Department Performance -->
        <div class="section-title"><h4><i class="fas fa-building"></i> Department Performance</h4></div>
        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr><th>Department</th><th>Assessments</th><th>Submissions</th><th>Avg Score</th><th>Pass Rate</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($dept_performance as $dept): ?>
                        <tr><td><?php echo htmlspecialchars($dept['department']); ?></td><td><?php echo $dept['assessment_count']; ?></td><td><?php echo $dept['submission_count']; ?></td><td><?php echo $dept['avg_score'] ?: 'N/A'; ?>%</td><td><?php echo $dept['pass_rate'] ?: 'N/A'; ?>%</td></tr>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
        
        <!-- Trainer Performance -->
        <div class="section-title"><h4><i class="fas fa-chalkboard-teacher"></i> Trainer Performance</h4></div>
        <div class="content-card">
            <div class="table-responsive">
                <table id="trainerTable" class="table table-bordered">
                    <thead class="table-dark">
                        <tr><th>Trainer</th><th>Department</th><th>Assessments</th><th>Submissions</th><th>Avg Score</th><th>Pass Rate</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($trainer_performance as $trainer): ?>
                        <tr><td><?php echo htmlspecialchars($trainer['full_name']); ?></td><td><?php echo htmlspecialchars($trainer['department']); ?></td><td><?php echo $trainer['assessment_count']; ?></td><td><?php echo $trainer['submission_count']; ?></td><td><?php echo $trainer['avg_score'] ?: 'N/A'; ?>%</td><td><?php echo $trainer['pass_rate'] ?: 'N/A'; ?>%</td><td><a href="officer_portfolios.php?search=<?php echo urlencode($trainer['full_name']); ?>" class="btn btn-sm btn-info">View Portfolio</a></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#trainerTable').DataTable({ order: [[4, 'desc']], pageLength: 10 }); });</script>
</body>
</html>