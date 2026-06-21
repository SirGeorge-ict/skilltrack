<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$user_id = $_GET['user_id'] ?? 0;
$role = $_GET['role'] ?? '';
$college_name = getCollegeName();
$school_logo = getSchoolLogo();

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$staff = $stmt->fetch();

if (!$staff) {
    header("Location: deputy_portfolios.php");
    exit();
}

// Get all assessments created by this staff member
$assessments = $pdo->prepare("
    SELECT id, title, assessment_type, max_score, passing_score 
    FROM assessments 
    WHERE trainer_id = ?
    ORDER BY created_at DESC
");
$assessments->execute([$user_id]);
$assessments = $assessments->fetchAll();

// Build marksheet data
$marksheet_data = [];

foreach($assessments as $assessment) {
    $submissions = $pdo->prepare("
        SELECT s.*, u.full_name as trainee_name, u.admission_number, u.department
        FROM assessment_submissions s
        JOIN users u ON s.trainee_id = u.id
        WHERE s.assessment_id = ?
        ORDER BY u.full_name
    ");
    $submissions->execute([$assessment['id']]);
    
    while($sub = $submissions->fetch()) {
        $key = $sub['trainee_id'];
        if (!isset($marksheet_data[$key])) {
            $marksheet_data[$key] = [
                'name' => $sub['trainee_name'],
                'admission' => $sub['admission_number'],
                'department' => $sub['department'],
                'assessments' => [],
                'total_score' => 0,
                'total_max' => 0
            ];
        }
        
        $score = $sub['score'] ?? null;
        $marksheet_data[$key]['assessments'][$assessment['id']] = [
            'title' => $assessment['title'],
            'score' => $score,
            'max_score' => $assessment['max_score'],
            'grade' => $sub['grade'] ?? null,
            'status' => $sub['status'] ?? 'pending'
        ];
        
        if ($score !== null) {
            $marksheet_data[$key]['total_score'] += $score;
            $marksheet_data[$key]['total_max'] += $assessment['max_score'];
        }
    }
}

// Calculate percentages
foreach($marksheet_data as &$data) {
    $data['percentage'] = $data['total_max'] > 0 ? round($data['total_score'] / $data['total_max'] * 100, 1) : 0;
}

// Statistics
$stats = [
    'total_assessments' => count($assessments),
    'total_submissions' => count($marksheet_data),
    'avg_percentage' => 0
];

$total_percentage = 0;
foreach($marksheet_data as $data) {
    $total_percentage += $data['percentage'];
}
$stats['avg_percentage'] = count($marksheet_data) > 0 ? round($total_percentage / count($marksheet_data), 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marksheet - <?php echo htmlspecialchars($staff['full_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .marksheet-header { text-align: center; padding: 20px; background: #2c3e50; color: white; border-radius: 10px; margin-bottom: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .grade-pass { color: #27ae60; font-weight: bold; }
        .grade-fail { color: #e74c3c; font-weight: bold; }
        @media print {
            .sidebar, .top-bar, .btn, .no-print { display: none; }
            .main-content { margin-left: 0; }
            .marksheet-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar no-print">
            <div class="page-title"><i class="fas fa-file-alt"></i> Marksheet - <?php echo htmlspecialchars($staff['full_name']); ?></div>
            <div>
                <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Print Marksheet</button>
                <a href="deputy_portfolios.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>
        
        <!-- Marksheet Header -->
        <div class="marksheet-header">
            <?php if($school_logo): ?>
                <img src="<?php echo $school_logo; ?>" alt="College Logo" style="max-width: 80px; max-height: 80px; border-radius: 50%; margin-bottom: 10px;">
            <?php else: ?>
                <i class="fas fa-graduation-cap fa-3x mb-2"></i>
            <?php endif; ?>
            <h3><?php echo htmlspecialchars($college_name); ?></h3>
            <h4>Staff Marksheet</h4>
            <p><?php echo htmlspecialchars($staff['full_name']); ?> (<?php echo ucfirst(str_replace('_', ' ', $staff['role'])); ?>)</p>
            <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_assessments']; ?></div><div>Total Assessments</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_submissions']; ?></div><div>Total Submissions</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['avg_percentage']; ?>%</div><div>Average Performance</div></div></div>
        </div>
        
        <?php if(empty($assessments)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No assessments found</h4>
                <p><?php echo htmlspecialchars($staff['full_name']); ?> has not created any assessments.</p>
            </div>
        <?php elseif(empty($marksheet_data)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No submissions yet</h4>
                <p>No trainees have submitted assessments to <?php echo htmlspecialchars($staff['full_name']); ?>.</p>
            </div>
        <?php else: ?>
            <!-- Marksheet Table -->
            <div class="content-card">
                <div class="table-responsive">
                    <table id="marksheetTable" class="table table-bordered table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Trainee Name</th><th>Admission No</th><th>Department</th>
                                <?php foreach($assessments as $assessment): ?>
                                    <th><?php echo htmlspecialchars($assessment['title']); ?><br><small>(<?php echo $assessment['max_score']; ?>)</small></th>
                                <?php endforeach; ?>
                                <th>Total<br><small>Score/Max</small></th><th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($marksheet_data as $row): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['admission']); ?></td>
                                <td><?php echo htmlspecialchars($row['department']); ?></td>
                                <?php foreach($assessments as $assessment): ?>
                                    <?php 
                                    $ass_data = $row['assessments'][$assessment['id']] ?? null;
                                    $score = $ass_data['score'] ?? null;
                                    $grade = $ass_data['grade'] ?? null;
                                    $percentage = $score ? round($score / $assessment['max_score'] * 100, 1) : 0;
                                    $passed = $percentage >= $assessment['passing_score'];
                                    ?>
                                    <td class="<?php echo $score ? ($passed ? 'grade-pass' : 'grade-fail') : 'text-muted'; ?>">
                                        <?php if($score !== null): ?>
                                            <?php echo $score; ?><br><small><?php echo $grade; ?></small>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                     </div>
                                <?php endforeach; ?>
                                <td><?php echo $row['total_score']; ?>/<?php echo $row['total_max']; ?></td>
                                <td class="<?php echo $row['percentage'] >= 50 ? 'grade-pass' : 'grade-fail'; ?>">
                                    <strong><?php echo $row['percentage']; ?>%</strong>
                                 </div>
                             </div>
                            <?php endforeach; ?>
                        </tbody>
                     </div>
                </div>
            </div>
            
            <!-- Legend -->
            <div class="content-card">
                <h6>Legend:</h6>
                <ul class="list-inline">
                    <li class="list-inline-item"><span class="text-success">●</span> Pass (≥50%)</li>
                    <li class="list-inline-item"><span class="text-danger">●</span> Fail (&lt;50%)</li>
                    <li class="list-inline-item"><span class="text-muted">-</span> Not Attempted</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#marksheetTable').DataTable({ pageLength: 25, scrollX: true }); });</script>
</body>
</html>