<?php
require_once 'config/db.php';

// Allow multiple roles
$allowed_roles = ['admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$assessment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Get assessment details with permission check
$assessment = $pdo->prepare("
    SELECT a.*, u.unit_code, u.unit_name, u.unit_type,
           u2.full_name as creator_name, u2.role as creator_role
    FROM assessments a
    JOIN course_units u ON a.unit_id = u.id
    JOIN users u2 ON a.trainer_id = u2.id
    WHERE a.id = ?
");
$assessment->execute([$assessment_id]);
$assessment = $assessment->fetch();

if (!$assessment) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? 'admin_assessments.php' : 
                           ($_SESSION['role'] == 'trainer' || $_SESSION['role'] == 'hod' ? 'trainer_assessments.php' : 
                           'my_assessments_universal.php')));
    exit();
}

// Check permission - user can view if they created it or have special role
$can_view = false;
if (in_array($user_role, ['admin', 'principal', 'deputy_academics', 'assessment_officer'])) {
    $can_view = true;
} elseif ($assessment['trainer_id'] == $user_id) {
    $can_view = true;
}

if (!$can_view) {
    header("Location: dashboard.php");
    exit();
}

// Get submissions for this assessment
$submissions = $pdo->prepare("
    SELECT s.*, u.full_name as trainee_name, u.registration_number, u.email, u.department
    FROM submissions s
    JOIN users u ON s.trainee_id = u.id
    WHERE s.assessment_id = ?
    ORDER BY s.submitted_at DESC
");
$submissions->execute([$assessment_id]);
$submissions = $submissions->fetchAll();

// Function to get grade based on percentage
function getGrade($percentage) {
    if ($percentage >= 80) return 'Mastery';
    elseif ($percentage >= 65) return 'Proficiency';
    elseif ($percentage >= 50) return 'Competent';
    elseif ($percentage >= 0 && $percentage < 50) return 'Not Yet Competent';
    else return 'Y - Malpractice/Irregularity';
}

// Function to get grade color
function getGradeColor($grade) {
    switch($grade) {
        case 'Mastery': return 'success';
        case 'Proficiency': return 'primary';
        case 'Competent': return 'info';
        case 'Not Yet Competent': return 'warning';
        case 'Y - Malpractice/Irregularity': return 'danger';
        default: return 'secondary';
    }
}

// Function to get grade badge
function getGradeBadge($grade) {
    $color = getGradeColor($grade);
    return '<span class="badge bg-' . $color . '">' . $grade . '</span>';
}

// Calculate statistics
$stats = [
    'total' => count($submissions),
    'graded' => 0,
    'pending' => 0,
    'avg_score' => 0,
    'mastery' => 0,
    'proficiency' => 0,
    'competent' => 0,
    'not_yet_competent' => 0,
    'malpractice' => 0
];

$total_score = 0;
$max_score = $assessment['max_score'] ?? 100;

foreach($submissions as $s) {
    if($s['status'] == 'graded' && $s['score'] !== null) {
        $stats['graded']++;
        $total_score += $s['score'];
        $percentage = ($s['score'] / $max_score) * 100;
        
        // Count grade distribution
        if ($percentage >= 80) $stats['mastery']++;
        elseif ($percentage >= 65) $stats['proficiency']++;
        elseif ($percentage >= 50) $stats['competent']++;
        elseif ($percentage >= 0 && $percentage < 50) $stats['not_yet_competent']++;
        
        // Check for malpractice (if score is exactly 0 or marked as malpractice)
        if ($s['status'] == 'malpractice' || $s['score'] === null) {
            $stats['malpractice']++;
        }
    } else {
        $stats['pending']++;
    }
}

// Check for malpractice status in submissions
foreach($submissions as $s) {
    if ($s['status'] == 'malpractice') {
        $stats['malpractice']++;
    }
}

$stats['avg_score'] = $stats['graded'] > 0 ? round($total_score / $stats['graded'], 1) : 0;

// Determine back link
$back_link = 'dashboard.php';
if ($user_role == 'admin') {
    $back_link = 'admin_assessments.php';
} elseif ($user_role == 'trainer' || $user_role == 'hod') {
    $back_link = 'trainer_assessments.php';
} elseif (in_array($user_role, ['principal', 'deputy_academics', 'assessment_officer'])) {
    $back_link = 'my_assessments_universal.php';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submissions - <?php echo htmlspecialchars($assessment['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-card { background: white; border-radius: 10px; padding: 15px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .stat-number { font-size: 28px; font-weight: bold; }
        .badge-mastery { background: #27ae60; }
        .badge-proficiency { background: #3498db; }
        .badge-competent { background: #1abc9c; }
        .badge-not_yet_competent { background: #f39c12; }
        .badge-malpractice { background: #e74c3c; }
        .badge-pending { background: #95a5a6; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-file-alt"></i> Submissions: <?php echo htmlspecialchars($assessment['title']); ?></div>
            <a href="<?php echo $back_link; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        
        <!-- Assessment Info -->
        <div class="content-card">
            <div class="row">
                <div class="col-md-3"><strong>Unit:</strong> <?php echo htmlspecialchars($assessment['unit_code'] . ' - ' . $assessment['unit_name']); ?></div>
                <div class="col-md-3"><strong>Creator:</strong> <?php echo htmlspecialchars($assessment['creator_name']); ?></div>
                <div class="col-md-3"><strong>Max Score:</strong> <?php echo $assessment['max_score']; ?></div>
                <div class="col-md-3"><strong>Due Date:</strong> <?php echo $assessment['due_date'] ? date('d/m/Y', strtotime($assessment['due_date'])) : 'No deadline'; ?></div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total']; ?></div><div>Total Submissions</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['graded']; ?></div><div>Graded</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['pending']; ?></div><div>Pending</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['avg_score']; ?>%</div><div>Avg Score</div></div></div>
        </div>
        
        <!-- Grade Distribution -->
        <div class="row">
            <div class="col-md-6">
                <div class="content-card">
                    <h5><i class="fas fa-chart-pie"></i> Grade Distribution</h5>
                    <canvas id="gradeChart" style="max-height: 250px;"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card">
                    <h5><i class="fas fa-info-circle"></i> Grade Legend</h5>
                    <div class="row text-center">
                        <div class="col-6 col-md-4 mb-2">
                            <div class="badge badge-mastery p-2 w-100">Mastery</div>
                            <small>80-100%</small>
                        </div>
                        <div class="col-6 col-md-4 mb-2">
                            <div class="badge badge-proficiency p-2 w-100">Proficiency</div>
                            <small>65-79%</small>
                        </div>
                        <div class="col-6 col-md-4 mb-2">
                            <div class="badge badge-competent p-2 w-100">Competent</div>
                            <small>50-64%</small>
                        </div>
                        <div class="col-6 col-md-4 mb-2">
                            <div class="badge badge-not_yet_competent p-2 w-100">Not Yet Competent</div>
                            <small>0-49%</small>
                        </div>
                        <div class="col-6 col-md-4 mb-2">
                            <div class="badge badge-malpractice p-2 w-100">Malpractice</div>
                            <small>Irregularity</small>
                        </div>
                        <div class="col-6 col-md-4 mb-2">
                            <div class="badge badge-pending p-2 w-100">Pending</div>
                            <small>Not Graded</small>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-4"><strong>Mastery:</strong> <?php echo $stats['mastery']; ?></div>
                        <div class="col-4"><strong>Proficiency:</strong> <?php echo $stats['proficiency']; ?></div>
                        <div class="col-4"><strong>Competent:</strong> <?php echo $stats['competent']; ?></div>
                        <div class="col-6"><strong>Not Yet Competent:</strong> <?php echo $stats['not_yet_competent']; ?></div>
                        <div class="col-6"><strong>Malpractice:</strong> <?php echo $stats['malpractice']; ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Submissions Table -->
        <div class="content-card">
            <h5><i class="fas fa-table"></i> All Submissions</h5>
            <hr>
            <div class="table-responsive">
                <table id="submissionsTable" class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Trainee</th>
                            <th>Registration No</th>
                            <th>Department</th>
                            <th>Submitted</th>
                            <th>Score</th>
                            <th>Grade</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($submissions as $sub): 
                            $percentage = $sub['score'] ? round($sub['score'] / $assessment['max_score'] * 100, 1) : 0;
                            $grade = '';
                            $grade_badge = '';
                            
                            if ($sub['status'] == 'malpractice') {
                                $grade = 'Y - Malpractice/Irregularity';
                                $grade_badge = '<span class="badge badge-malpractice">Y - Malpractice/Irregularity</span>';
                            } elseif ($sub['status'] == 'graded' && $sub['score'] !== null) {
                                $grade = getGrade($percentage);
                                $grade_badge = getGradeBadge($grade);
                            } else {
                                $grade_badge = '<span class="badge badge-pending">Pending</span>';
                            }
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($sub['trainee_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($sub['registration_number'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($sub['department'] ?? 'N/A'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($sub['submitted_at'])); ?></td>
                            <td>
                                <?php if($sub['status'] == 'malpractice'): ?>
                                    <span class="text-danger"><strong>MALPRACTICE</strong></span>
                                <?php elseif($sub['status'] == 'graded' && $sub['score'] !== null): ?>
                                    <?php echo $sub['score'] . '/' . $assessment['max_score'] . ' (' . $percentage . '%)'; ?>
                                <?php else: ?>
                                    <span class="text-muted">Not graded</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $grade_badge; ?></td>
                            <td>
                                <?php if($sub['status'] == 'malpractice'): ?>
                                    <span class="badge bg-danger">Malpractice</span>
                                <?php elseif($sub['status'] == 'graded'): ?>
                                    <span class="badge bg-success">Graded</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewDetails(<?php echo $sub['id']; ?>)">
                                    <i class="fas fa-eye"></i> Details
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($submissions)): ?>
                            <tr><td colspan="8" class="text-center">No submissions found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Submission Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsContent">
                    Loading...
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#submissionsTable').DataTable({ 
                order: [[3, 'desc']],
                pageLength: 25,
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
        
        // Grade Distribution Chart
        const ctx = document.getElementById('gradeChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Mastery', 'Proficiency', 'Competent', 'Not Yet Competent', 'Malpractice'],
                datasets: [{
                    label: 'Number of Students',
                    data: [<?php echo $stats['mastery']; ?>, <?php echo $stats['proficiency']; ?>, <?php echo $stats['competent']; ?>, <?php echo $stats['not_yet_competent']; ?>, <?php echo $stats['malpractice']; ?>],
                    backgroundColor: ['#27ae60', '#3498db', '#1abc9c', '#f39c12', '#e74c3c']
                }]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
        
        function viewDetails(id) {
            $.get('get_submission_details.php?id=' + id, function(data) {
                document.getElementById('detailsContent').innerHTML = data;
                new bootstrap.Modal(document.getElementById('detailsModal')).show();
            }).fail(function() {
                document.getElementById('detailsContent').innerHTML = '<div class="alert alert-danger">Failed to load submission details.</div>';
            });
        }
    </script>
</body>
</html>