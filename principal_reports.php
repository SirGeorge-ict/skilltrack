<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'principal') {
    header("Location: index.php");
    exit();
}

// Institution-wide statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['total_trainers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainer'")->fetchColumn();
$stats['total_trainees'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainee'")->fetchColumn();
$stats['total_hods'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hod'")->fetchColumn();
$stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn();
$stats['total_blocks'] = $pdo->query("SELECT COUNT(*) FROM content_blocks")->fetchColumn();
$stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
$stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$stats['avg_score'] = $pdo->query("SELECT ROUND(AVG(score), 1) FROM submissions WHERE score IS NOT NULL")->fetchColumn();

// Department breakdown
$departments = $pdo->query("
    SELECT department, 
           COUNT(*) as total,
           SUM(CASE WHEN role = 'trainer' THEN 1 ELSE 0 END) as trainers,
           SUM(CASE WHEN role = 'trainee' THEN 1 ELSE 0 END) as trainees,
           (SELECT COUNT(*) FROM portfolio_pages p JOIN users u ON p.user_id = u.id WHERE u.department = users.department) as portfolios
    FROM users 
    WHERE department IS NOT NULL AND department != ''
    GROUP BY department
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Institution Reports - Principal</title>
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
            <div class="page-title"><i class="fas fa-chart-line"></i> Institution Reports</div>
            <button class="btn btn-info" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
        
        <!-- User Statistics -->
        <div class="section-title"><h4><i class="fas fa-users"></i> User Statistics</h4></div>
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_users']; ?></div><div>Total Users</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_trainers']; ?></div><div>Trainers</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_trainees']; ?></div><div>Trainees</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['total_hods']; ?></div><div>HODs</div></div></div>
        </div>
        
        <!-- Portfolio Statistics -->
        <div class="section-title"><h4><i class="fas fa-folder-open"></i> Portfolio Statistics</h4></div>
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_portfolios']; ?></div><div>Portfolio Pages</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_blocks']; ?></div><div>Content Blocks</div></div></div>
        </div>
        
        <!-- Assessment Statistics -->
        <div class="section-title"><h4><i class="fas fa-tasks"></i> Assessment Statistics</h4></div>
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_submissions']; ?></div><div>Submissions</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['avg_score']; ?>%</div><div>Average Score</div></div></div>
        </div>
        
        <!-- Department Breakdown -->
        <div class="section-title"><h4><i class="fas fa-building"></i> Department Breakdown</h4></div>
        <div class="content-card">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr><th>Department</th><th>Total</th><th>Trainers</th><th>Trainees</th><th>Portfolios</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach($departments as $dept): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($dept['department']); ?></td>
                        <td><?php echo $dept['total']; ?></td>
                        <td><?php echo $dept['trainers']; ?></td>
                        <td><?php echo $dept['trainees']; ?></td>
                        <td><?php echo $dept['portfolios']; ?></td>
                        <td><a href="principal_portfolios.php?department=<?php echo urlencode($dept['department']); ?>" class="btn btn-sm btn-primary">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
             </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>