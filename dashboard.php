<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$department = $_SESSION['department'] ?? '';
$stats = [];

if ($role == 'admin') {
    // Admin statistics
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['pending_approvals'] = $pdo->query("SELECT COUNT(*) FROM registration_requests WHERE status = 'pending'")->fetchColumn();
    $stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn();
    $stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
    $stats['total_comments'] = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
    
} elseif ($role == 'principal') {
    // Principal statistics
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('trainer', 'trainee', 'hod')")->fetchColumn();
    $stats['total_trainers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainer'")->fetchColumn();
    $stats['total_trainees'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainee'")->fetchColumn();
    $stats['total_departments'] = $pdo->query("SELECT COUNT(DISTINCT department) FROM users WHERE department IS NOT NULL AND department != ''")->fetchColumn();
    $stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn();
    $stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
    
} elseif ($role == 'deputy_academics') {
    // Deputy Principal Academics statistics
    $stats['total_trainers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainer'")->fetchColumn();
    $stats['trainers_with_portfolios'] = $pdo->query("SELECT COUNT(DISTINCT u.id) FROM users u JOIN portfolio_pages p ON u.id = p.user_id WHERE u.role = 'trainer'")->fetchColumn();
    $stats['total_units'] = $pdo->query("SELECT COUNT(*) FROM trainer_units")->fetchColumn();
    $stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
    $stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn();
    
} elseif ($role == 'assessment_officer') {
    // Assessment Officer statistics
    $stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
    $stats['published_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments WHERE is_public = 1")->fetchColumn();
    $stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn();
    $stats['graded_submissions'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions WHERE status = 'graded'")->fetchColumn();
    $stats['pending_grading'] = $pdo->query("SELECT COUNT(*) FROM assessment_submissions WHERE status = 'submitted'")->fetchColumn();
    $stats['average_score'] = $pdo->query("SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE score IS NOT NULL")->fetchColumn();
    
} elseif ($role == 'hod') {
    // HOD statistics
    $stats['trainers'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainer' AND department = ?");
    $stats['trainers']->execute([$department]);
    $stats['trainers'] = $stats['trainers']->fetchColumn();
    
    $stats['trainees'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainee' AND department = ?");
    $stats['trainees']->execute([$department]);
    $stats['trainees'] = $stats['trainees']->fetchColumn();
    
    $stats['assigned_trainees'] = $pdo->prepare("SELECT COUNT(*) FROM assignments a JOIN users u ON a.trainee_id = u.id WHERE u.department = ?");
    $stats['assigned_trainees']->execute([$department]);
    $stats['assigned_trainees'] = $stats['assigned_trainees']->fetchColumn();
    
    $stats['dept_portfolios'] = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages p JOIN users u ON p.user_id = u.id WHERE u.department = ?");
    $stats['dept_portfolios']->execute([$department]);
    $stats['dept_portfolios'] = $stats['dept_portfolios']->fetchColumn();
    
} elseif ($role == 'trainer') {
    // Trainer statistics
    $stats['my_trainees'] = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE trainer_id = ?");
    $stats['my_trainees']->execute([$userId]);
    $stats['my_trainees'] = $stats['my_trainees']->fetchColumn();
    
    $stats['my_assessments'] = $pdo->prepare("SELECT COUNT(*) FROM assessments WHERE trainer_id = ?");
    $stats['my_assessments']->execute([$userId]);
    $stats['my_assessments'] = $stats['my_assessments']->fetchColumn();
    
    $stats['pending_submissions'] = $pdo->prepare("SELECT COUNT(*) FROM assessment_submissions s JOIN assessments a ON s.assessment_id = a.id WHERE a.trainer_id = ? AND s.status = 'submitted'");
    $stats['pending_submissions']->execute([$userId]);
    $stats['pending_submissions'] = $stats['pending_submissions']->fetchColumn();
    
    $stats['my_units'] = $pdo->prepare("SELECT COUNT(*) FROM trainer_units WHERE trainer_id = ?");
    $stats['my_units']->execute([$userId]);
    $stats['my_units'] = $stats['my_units']->fetchColumn();
    
} elseif ($role == 'trainee') {
    // Trainee statistics
    $stats['my_trainer'] = $pdo->prepare("SELECT u.full_name FROM assignments a JOIN users u ON a.trainer_id = u.id WHERE a.trainee_id = ?");
    $stats['my_trainer']->execute([$userId]);
    $stats['my_trainer'] = $stats['my_trainer']->fetchColumn();
    
    $stats['pending_assessments'] = $pdo->prepare("SELECT COUNT(*) FROM assessments WHERE is_public = 1 AND id NOT IN (SELECT assessment_id FROM assessment_submissions WHERE trainee_id = ?)");
    $stats['pending_assessments']->execute([$userId]);
    $stats['pending_assessments'] = $stats['pending_assessments']->fetchColumn();
    
    $stats['completed_assessments'] = $pdo->prepare("SELECT COUNT(*) FROM assessment_submissions WHERE trainee_id = ? AND status = 'graded'");
    $stats['completed_assessments']->execute([$userId]);
    $stats['completed_assessments'] = $stats['completed_assessments']->fetchColumn();
    
    $stats['average_grade'] = $pdo->prepare("SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE trainee_id = ? AND score IS NOT NULL");
    $stats['average_grade']->execute([$userId]);
    $stats['average_grade'] = $stats['average_grade']->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .stats-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.3s; cursor: pointer; text-align: center; }
        .stats-card:hover { transform: translateY(-5px); }
        .stats-icon { font-size: 40px; margin-bottom: 10px; }
        .stats-number { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .stats-label { color: #7f8c8d; font-size: 14px; }
        .welcome-banner { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; padding: 30px; border-radius: 10px; margin-bottom: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-tachometer-alt"></i> Dashboard</div>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <span class="badge bg-primary"><?php echo strtoupper(str_replace('_', ' ', $role)); ?></span>
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></div>
            </div>
        </div>
        
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
            <p class="mb-0">Role: <?php echo ucfirst(str_replace('_', ' ', $role)); ?> | Department: <?php echo $department ?: 'N/A'; ?></p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <?php if($role == 'admin'): ?>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='admin_users.php'"><div class="stats-icon text-primary"><i class="fas fa-users"></i></div><div class="stats-number"><?php echo $stats['total_users']; ?></div><div class="stats-label">Total Users</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='admin_approvals.php'"><div class="stats-icon text-warning"><i class="fas fa-clock"></i></div><div class="stats-number"><?php echo $stats['pending_approvals']; ?></div><div class="stats-label">Pending Approvals</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='admin_portfolios.php'"><div class="stats-icon text-success"><i class="fas fa-folder-open"></i></div><div class="stats-number"><?php echo $stats['total_portfolios']; ?></div><div class="stats-label">Portfolios</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='admin_reports.php'"><div class="stats-icon text-info"><i class="fas fa-chart-line"></i></div><div class="stats-number"><?php echo $stats['total_assessments']; ?></div><div class="stats-label">Assessments</div></div></div>
            
            <?php elseif($role == 'principal'): ?>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='principal_portfolios.php'"><div class="stats-icon text-primary"><i class="fas fa-users"></i></div><div class="stats-number"><?php echo $stats['total_users']; ?></div><div class="stats-label">Total Users</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-success"><i class="fas fa-chalkboard-teacher"></i></div><div class="stats-number"><?php echo $stats['total_trainers']; ?></div><div class="stats-label">Trainers</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-info"><i class="fas fa-user-graduate"></i></div><div class="stats-number"><?php echo $stats['total_trainees']; ?></div><div class="stats-label">Trainees</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-warning"><i class="fas fa-building"></i></div><div class="stats-number"><?php echo $stats['total_departments']; ?></div><div class="stats-label">Departments</div></div></div>
            
            <?php elseif($role == 'deputy_academics'): ?>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='deputy_portfolios.php'"><div class="stats-icon text-primary"><i class="fas fa-chalkboard-teacher"></i></div><div class="stats-number"><?php echo $stats['total_trainers']; ?></div><div class="stats-label">Total Trainers</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-success"><i class="fas fa-folder-open"></i></div><div class="stats-number"><?php echo $stats['trainers_with_portfolios']; ?></div><div class="stats-label">Have Portfolios</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-info"><i class="fas fa-layer-group"></i></div><div class="stats-number"><?php echo $stats['total_units']; ?></div><div class="stats-label">Teaching Units</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-warning"><i class="fas fa-tasks"></i></div><div class="stats-number"><?php echo $stats['total_assessments']; ?></div><div class="stats-label">Assessments</div></div></div>
            
            <?php elseif($role == 'assessment_officer'): ?>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='assessments.php'"><div class="stats-icon text-primary"><i class="fas fa-tasks"></i></div><div class="stats-number"><?php echo $stats['total_assessments']; ?></div><div class="stats-label">Assessments</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-success"><i class="fas fa-paper-plane"></i></div><div class="stats-number"><?php echo $stats['total_submissions']; ?></div><div class="stats-label">Submissions</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-warning"><i class="fas fa-clock"></i></div><div class="stats-number"><?php echo $stats['pending_grading']; ?></div><div class="stats-label">Pending</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-info"><i class="fas fa-chart-line"></i></div><div class="stats-number"><?php echo $stats['average_score'] ?: 'N/A'; ?>%</div><div class="stats-label">Avg Score</div></div></div>
            
            <?php elseif($role == 'hod'): ?>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='hod_trainers.php'"><div class="stats-icon text-primary"><i class="fas fa-chalkboard-teacher"></i></div><div class="stats-number"><?php echo $stats['trainers']; ?></div><div class="stats-label">Trainers</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='hod_trainees.php'"><div class="stats-icon text-success"><i class="fas fa-user-graduate"></i></div><div class="stats-number"><?php echo $stats['trainees']; ?></div><div class="stats-label">Trainees</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='hod_assign.php'"><div class="stats-icon text-info"><i class="fas fa-tasks"></i></div><div class="stats-number"><?php echo $stats['assigned_trainees']; ?></div><div class="stats-label">Assigned</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='hod_portfolios.php'"><div class="stats-icon text-warning"><i class="fas fa-folder-open"></i></div><div class="stats-number"><?php echo $stats['dept_portfolios']; ?></div><div class="stats-label">Portfolios</div></div></div>
            
            <?php elseif($role == 'trainer'): ?>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='trainer_trainees.php'"><div class="stats-icon text-primary"><i class="fas fa-users"></i></div><div class="stats-number"><?php echo $stats['my_trainees']; ?></div><div class="stats-label">My Trainees</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='trainer_assessments.php'"><div class="stats-icon text-success"><i class="fas fa-tasks"></i></div><div class="stats-number"><?php echo $stats['my_assessments']; ?></div><div class="stats-label">Assessments</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='trainer_grade.php'"><div class="stats-icon text-warning"><i class="fas fa-clock"></i></div><div class="stats-number"><?php echo $stats['pending_submissions']; ?></div><div class="stats-label">To Grade</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='trainer_units.php'"><div class="stats-icon text-info"><i class="fas fa-layer-group"></i></div><div class="stats-number"><?php echo $stats['my_units']; ?></div><div class="stats-label">My Units</div></div></div>
            
            <?php elseif($role == 'trainee'): ?>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-primary"><i class="fas fa-chalkboard-teacher"></i></div><div class="stats-number"><?php echo $stats['my_trainer'] ?: 'Not Assigned'; ?></div><div class="stats-label">My Trainer</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='trainee_assessments.php'"><div class="stats-icon text-warning"><i class="fas fa-clock"></i></div><div class="stats-number"><?php echo $stats['pending_assessments']; ?></div><div class="stats-label">Pending</div></div></div>
                <div class="col-md-3"><div class="stats-card" onclick="location.href='trainee_submissions.php'"><div class="stats-icon text-success"><i class="fas fa-check-circle"></i></div><div class="stats-number"><?php echo $stats['completed_assessments']; ?></div><div class="stats-label">Completed</div></div></div>
                <div class="col-md-3"><div class="stats-card"><div class="stats-icon text-info"><i class="fas fa-chart-line"></i></div><div class="stats-number"><?php echo $stats['average_grade'] ?: 'N/A'; ?>%</div><div class="stats-label">Average Grade</div></div></div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="content-card">
            <h4><i class="fas fa-bolt"></i> Quick Actions</h4>
            <div class="row mt-3">
                <div class="col-md-3 mb-2"><a href="portfolio_builder.php" class="btn btn-primary w-100"><i class="fas fa-edit"></i> Edit My Portfolio</a></div>
                <div class="col-md-3 mb-2"><a href="view_portfolio.php?user_id=<?php echo $userId; ?>" class="btn btn-success w-100"><i class="fas fa-eye"></i> View My Portfolio</a></div>
                <?php if($role == 'admin'): ?>
                <div class="col-md-3 mb-2"><a href="admin_users.php" class="btn btn-info w-100"><i class="fas fa-user-plus"></i> Add User</a></div>
                <div class="col-md-3 mb-2"><a href="admin_approvals.php" class="btn btn-warning w-100"><i class="fas fa-check"></i> Approve Users</a></div>
                <?php elseif($role == 'deputy_academics'): ?>
                <div class="col-md-3 mb-2"><a href="deputy_portfolios.php" class="btn btn-info w-100"><i class="fas fa-folder-open"></i> View Trainer Portfolios</a></div>
                <div class="col-md-3 mb-2"><a href="admin_reports.php" class="btn btn-warning w-100"><i class="fas fa-chart-line"></i> View Reports</a></div>
                <?php elseif($role == 'trainer'): ?>
                <div class="col-md-3 mb-2"><a href="trainer_assessments.php" class="btn btn-info w-100"><i class="fas fa-plus"></i> Create Assessment</a></div>
                <div class="col-md-3 mb-2"><a href="trainer_trainees.php" class="btn btn-warning w-100"><i class="fas fa-comment"></i> Grade Trainees</a></div>
                <?php elseif($role == 'trainee'): ?>
                <div class="col-md-3 mb-2"><a href="trainee_assessments.php" class="btn btn-info w-100"><i class="fas fa-pen"></i> Attempt Assessment</a></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>