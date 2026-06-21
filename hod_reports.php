<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hod') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'];
$college_name = getCollegeName();
$school_logo = getSchoolLogo();

// Get statistics
$stats = [];
$stats['trainers'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainer' AND department = ?");
$stats['trainers']->execute([$department]);
$stats['trainers'] = $stats['trainers']->fetchColumn();

$stats['trainees'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainee' AND department = ?");
$stats['trainees']->execute([$department]);
$stats['trainees'] = $stats['trainees']->fetchColumn();

$stats['assigned'] = $pdo->prepare("SELECT COUNT(*) FROM assignments a JOIN users u ON a.trainee_id = u.id WHERE u.department = ?");
$stats['assigned']->execute([$department]);
$stats['assigned'] = $stats['assigned']->fetchColumn();

$stats['portfolios'] = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages p JOIN users u ON p.user_id = u.id WHERE u.department = ?");
$stats['portfolios']->execute([$department]);
$stats['portfolios'] = $stats['portfolios']->fetchColumn();

$stats['assessments'] = $pdo->prepare("SELECT COUNT(*) FROM assessments a JOIN users u ON a.trainer_id = u.id WHERE u.department = ?");
$stats['assessments']->execute([$department]);
$stats['assessments'] = $stats['assessments']->fetchColumn();

$stats['submissions'] = $pdo->prepare("SELECT COUNT(*) FROM assessment_submissions s JOIN assessments a ON s.assessment_id = a.id JOIN users u ON a.trainer_id = u.id WHERE u.department = ?");
$stats['submissions']->execute([$department]);
$stats['submissions'] = $stats['submissions']->fetchColumn();

// Get trainer performance
$trainer_performance = $pdo->prepare("
    SELECT u.id, u.full_name, u.email, 
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(DISTINCT s.id) as submission_count,
           COUNT(DISTINCT ass.trainee_id) as trainee_count,
           ROUND(AVG(s.score), 1) as avg_score
    FROM users u
    LEFT JOIN assessments a ON a.trainer_id = u.id
    LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
    LEFT JOIN assignments ass ON ass.trainer_id = u.id
    WHERE u.role = 'trainer' AND u.department = ?
    GROUP BY u.id
");
$trainer_performance->execute([$department]);
$trainer_performance = $trainer_performance->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Reports - HOD Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .report-header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #3498db; }
        .report-logo { max-width: 80px; max-height: 80px; margin-bottom: 10px; }
        .report-title { color: #2c3e50; margin-bottom: 5px; }
        .report-subtitle { color: #7f8c8d; font-size: 14px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        @media print {
            .sidebar, .top-bar, .btn, .no-print { display: none; }
            .main-content { margin-left: 0; padding: 0; }
            .stat-card, .content-card { box-shadow: none; border: 1px solid #ddd; }
            .report-header { margin-top: 0; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar no-print">
            <div class="page-title"><i class="fas fa-chart-line"></i> Department Reports - <?php echo htmlspecialchars($department); ?></div>
            <div>
                <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
                <a href="export_dept_report.php" class="btn btn-info"><i class="fas fa-download"></i> Export CSV</a>
            </div>
        </div>
        
        <!-- Report Header with Logo and College Name -->
        <div class="report-header">
            <?php if($school_logo): ?>
                <img src="<?php echo $school_logo; ?>" alt="College Logo" class="report-logo">
            <?php else: ?>
                <i class="fas fa-graduation-cap fa-3x text-primary"></i>
            <?php endif; ?>
            <h2 class="report-title"><?php echo htmlspecialchars($college_name); ?></h2>
            <h4 class="report-subtitle">Department of <?php echo htmlspecialchars($department); ?></h4>
            <p class="report-subtitle">Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['trainers']; ?></div><div>Trainers</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['trainees']; ?></div><div>Trainees</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['assigned']; ?></div><div>Assigned Trainees</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['portfolios']; ?></div><div>Portfolios</div></div></div>
        </div>
        
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-danger"><?php echo $stats['assessments']; ?></div><div>Assessments</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-secondary"><?php echo $stats['submissions']; ?></div><div>Submissions</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-dark"><?php echo $stats['trainees'] - $stats['assigned']; ?></div><div>Unassigned Trainees</div></div></div>
        </div>
        
        <!-- Trainer Performance Table -->
        <div class="content-card">
            <h4><i class="fas fa-chalkboard-teacher"></i> Trainer Performance</h4>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>Trainer</th><th>Email</th><th>Trainees</th><th>Assessments</th><th>Submissions</th><th>Avg Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($trainer_performance as $tp): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tp['full_name']); ?></td>
                            <td><?php echo $tp['email']; ?></td>
                            <td><?php echo $tp['trainee_count']; ?></td>
                            <td><?php echo $tp['assessment_count']; ?></td>
                            <td><?php echo $tp['submission_count']; ?></td>
                            <td><?php echo $tp['avg_score'] ? $tp['avg_score'] . '%' : 'N/A'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="text-center text-muted mt-4 pt-3 border-top">
            <small>This is a system-generated report. For any queries, please contact the ICT department.</small>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>