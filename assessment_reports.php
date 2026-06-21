<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'assessment_officer') {
    header("Location: index.php");
    exit();
}

$assessment_id = $_GET['assessment_id'] ?? 0;

// Get all assessments for dropdown
$assessments = $pdo->query("
    SELECT a.*, u.full_name as trainer_name 
    FROM assessments a 
    JOIN users u ON a.trainer_id = u.id 
    WHERE a.visible_to_officer = 1 OR a.is_public = 1
    ORDER BY a.created_at DESC
")->fetchAll();

// If specific assessment selected, get its data
$selected_assessment = null;
$submissions = [];
$stats = [];

if ($assessment_id) {
    $stmt = $pdo->prepare("SELECT a.*, u.full_name as trainer_name FROM assessments a JOIN users u ON a.trainer_id = u.id WHERE a.id = ?");
    $stmt->execute([$assessment_id]);
    $selected_assessment = $stmt->fetch();
    
    if ($selected_assessment) {
        $submissions = $pdo->prepare("
            SELECT s.*, u.full_name as trainee_name, u.admission_number, u.department
            FROM assessment_submissions s
            JOIN users u ON s.trainee_id = u.id
            WHERE s.assessment_id = ?
            ORDER BY s.submitted_at DESC
        ");
        $submissions->execute([$assessment_id]);
        $submissions = $submissions->fetchAll();
        
        $stats['total'] = count($submissions);
        $stats['graded'] = 0;
        $stats['pending'] = 0;
        $total_score = 0;
        foreach($submissions as $s) {
            if($s['status'] == 'graded') {
                $stats['graded']++;
                $total_score += $s['score'];
            } else {
                $stats['pending']++;
            }
        }
        $stats['avg_score'] = $stats['graded'] > 0 ? round($total_score / $stats['graded'], 1) : 0;
    }
}

// Overall statistics
$overall_stats = [
    'total_assessments' => $pdo->query("SELECT COUNT(*) FROM assessments WHERE visible_to_officer = 1 OR is_public = 1")->fetchColumn(),
    'total_submissions' => $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn(),
    'avg_overall_score' => $pdo->query("SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE score IS NOT NULL")->fetchColumn(),
    'total_trainers' => $pdo->query("SELECT COUNT(DISTINCT trainer_id) FROM assessments WHERE visible_to_officer = 1 OR is_public = 1")->fetchColumn()
];

// Department performance
$dept_performance = $pdo->query("
    SELECT u.department,
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(s.id) as submission_count,
           ROUND(AVG(s.score), 1) as avg_score,
           ROUND(SUM(CASE WHEN s.score >= a.passing_score THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate
    FROM assessments a
    JOIN users u ON a.trainer_id = u.id
    LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
    WHERE a.visible_to_officer = 1 OR a.is_public = 1
    GROUP BY u.department
")->fetchAll();

// Trainer performance
$trainer_performance = $pdo->query("
    SELECT u.full_name, u.department,
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(s.id) as submission_count,
           ROUND(AVG(s.score), 1) as avg_score,
           ROUND(SUM(CASE WHEN s.score >= a.passing_score THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate
    FROM users u
    JOIN assessments a ON a.trainer_id = u.id
    LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
    WHERE a.visible_to_officer = 1 OR a.is_public = 1
    GROUP BY u.id
    ORDER BY avg_score DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessment Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .stat-number { font-size: 32px; font-weight: bold; }
        .section-title { border-left: 4px solid #3498db; padding-left: 15px; margin: 25px 0 20px; }
        @media print { .no-print, .sidebar, .top-bar { display: none; } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-chart-line"></i> Assessment Reports</div>
            <div class="no-print">
                <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                <a href="export_assessment_report.php" class="btn btn-info"><i class="fas fa-download"></i> Export CSV</a>
            </div>
        </div>
        
        <!-- Select Assessment -->
        <div class="content-card no-print">
            <h5><i class="fas fa-filter"></i> Select Assessment</h5>
            <form method="GET" class="row g-2">
                <div class="col-md-10">
                    <select name="assessment_id" class="form-select">
                        <option value="">-- Select an assessment for detailed report --</option>
                        <?php foreach($assessments as $a): ?>
                            <option value="<?php echo $a['id']; ?>" <?php echo $assessment_id == $a['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($a['title']); ?> (<?php echo htmlspecialchars($a['trainer_name']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">View Report</button>
                </div>
            </form>
        </div>
        
        <!-- Overall Statistics -->
        <div class="section-title"><h4><i class="fas fa-chart-bar"></i> Overall Statistics</h4></div>
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $overall_stats['total_assessments']; ?></div><div>Total Assessments</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $overall_stats['total_submissions']; ?></div><div>Total Submissions</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $overall_stats['avg_overall_score']; ?>%</div><div>Average Score</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $overall_stats['total_trainers']; ?></div><div>Active Trainers</div></div></div>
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
                        <tr>
                            <td><?php echo htmlspecialchars($dept['department']); ?> </div>
                            <td><?php echo $dept['assessment_count']; ?> </div>
                            <td><?php echo $dept['submission_count']; ?> </div>
                            <td><?php echo $dept['avg_score'] ?: 'N/A'; ?>%</div>
                            <td><?php echo $dept['pass_rate'] ?: 'N/A'; ?>%</div>
                         </div>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
        
        <!-- Trainer Performance -->
        <div class="section-title"><h4><i class="fas fa-chalkboard-teacher"></i> Trainer Performance</h4></div>
        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr><th>Trainer</th><th>Department</th><th>Assessments</th><th>Submissions</th><th>Avg Score</th><th>Pass Rate</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($trainer_performance as $trainer): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($trainer['full_name']); ?> </div>
                            <td><?php echo htmlspecialchars($trainer['department']); ?> </div>
                            <td><?php echo $trainer['assessment_count']; ?> </div>
                            <td><?php echo $trainer['submission_count']; ?> </div>
                            <td><?php echo $trainer['avg_score'] ?: 'N/A'; ?>%</div>
                            <td><?php echo $trainer['pass_rate'] ?: 'N/A'; ?>%</div>
                         </div>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
        
        <!-- Selected Assessment Detailed Report -->
        <?php if($selected_assessment && !empty($submissions)): ?>
        <div class="section-title"><h4><i class="fas fa-file-alt"></i> Detailed Report: <?php echo htmlspecialchars($selected_assessment['title']); ?></h4></div>
        
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total']; ?></div><div>Submissions</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['graded']; ?></div><div>Graded</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['avg_score']; ?>%</div><div>Average Score</div></div></div>
        </div>
        
        <div class="content-card">
            <table class="table table-striped">
                <thead>
                    <tr><th>Trainee</th><th>Admission No</th><th>Score</th><th>Grade</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach($submissions as $sub): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($sub['trainee_name']); ?> </div>
                        <td><?php echo htmlspecialchars($sub['admission_number']); ?> </div>
                        <td><?php echo $sub['score'] ? $sub['score'] . '/' . $selected_assessment['max_score'] : 'Pending'; ?> </div>
                        <td><?php echo $sub['grade'] ?: '-'; ?> </div>
                        <td><span class="badge bg-<?php echo $sub['status'] == 'graded' ? 'success' : 'warning'; ?>"><?php echo ucfirst($sub['status']); ?></span></div>
                     </div>
                    <?php endforeach; ?>
                </tbody>
             </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>