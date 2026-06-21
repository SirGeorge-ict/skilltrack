<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$college_name = getCollegeName();
$school_logo = getSchoolLogo();

// Get statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['total_trainers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainer'")->fetchColumn();
$stats['total_trainees'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainee'")->fetchColumn();
$stats['total_hods'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hod'")->fetchColumn();
$stats['total_admins'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn();
$stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
$stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn();
$stats['total_comments'] = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Reports - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .report-header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #3498db; }
        .report-logo { max-width: 80px; max-height: 80px; margin-bottom: 10px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .btn-export { margin: 5px; }
        @media print {
            .sidebar, .top-bar, .btn, .no-print { display: none; }
            .main-content { margin-left: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar no-print">
            <div class="page-title"><i class="fas fa-chart-bar"></i> System Reports</div>
            <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
        </div>
        
        <!-- Report Header -->
        <div class="report-header">
            <?php if($school_logo): ?>
                <img src="<?php echo $school_logo; ?>" alt="College Logo" class="report-logo">
            <?php else: ?>
                <i class="fas fa-graduation-cap fa-3x text-primary"></i>
            <?php endif; ?>
            <h2><?php echo htmlspecialchars($college_name); ?></h2>
            <h4>System Administration Report</h4>
            <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_users']; ?></div><div>Total Users</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_trainers']; ?></div><div>Trainers</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_trainees']; ?></div><div>Trainees</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['total_hods']; ?></div><div>HODs</div></div></div>
        </div>
        
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-danger"><?php echo $stats['total_admins']; ?></div><div>Admins</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-secondary"><?php echo $stats['total_portfolios']; ?></div><div>Portfolio Pages</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-dark"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_submissions']; ?></div><div>Submissions</div></div></div>
        </div>
        
        <!-- Export Buttons -->
        <div class="content-card no-print">
            <h5><i class="fas fa-download"></i> Export Reports</h5>
            <div class="row">
                <div class="col-md-3"><a href="export_report.php?type=users" class="btn btn-primary w-100 btn-export"><i class="fas fa-users"></i> Users Report</a></div>
                <div class="col-md-3"><a href="export_report.php?type=portfolios" class="btn btn-success w-100 btn-export"><i class="fas fa-folder-open"></i> Portfolios Report</a></div>
                <div class="col-md-3"><a href="export_report.php?type=assessments" class="btn btn-info w-100 btn-export"><i class="fas fa-tasks"></i> Assessments Report</a></div>
                <div class="col-md-3"><a href="export_report.php?type=full" class="btn btn-danger w-100 btn-export"><i class="fas fa-file-alt"></i> Full Report</a></div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="text-center text-muted mt-4 pt-3 border-top">
            <small>This is a system-generated report. For any queries, please contact the system administrator.</small>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>