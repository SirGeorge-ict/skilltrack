<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT s.*, a.title as assessment_title, a.max_score, a.passing_score,
           u.full_name as trainee_name, u.registration_number, u.email, u.department
    FROM submissions s
    JOIN assessments a ON s.assessment_id = a.id
    JOIN users u ON s.trainee_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$sub = $stmt->fetch();

if (!$sub) {
    echo "<p>Submission not found.</p>";
    exit();
}

// Function to get grade based on percentage
function getGradeDetail($percentage) {
    if ($percentage >= 80) return 'Mastery';
    elseif ($percentage >= 65) return 'Proficiency';
    elseif ($percentage >= 50) return 'Competent';
    elseif ($percentage >= 0 && $percentage < 50) return 'Not Yet Competent';
    else return 'Y - Malpractice/Irregularity';
}

// Function to get grade color
function getGradeColorDetail($grade) {
    switch($grade) {
        case 'Mastery': return 'success';
        case 'Proficiency': return 'primary';
        case 'Competent': return 'info';
        case 'Not Yet Competent': return 'warning';
        case 'Y - Malpractice/Irregularity': return 'danger';
        default: return 'secondary';
    }
}

$percentage = $sub['score'] ? round($sub['score'] / $sub['max_score'] * 100, 1) : 0;
$grade = '';
$grade_color = '';

if ($sub['status'] == 'malpractice') {
    $grade = 'Y - Malpractice/Irregularity';
    $grade_color = 'danger';
} elseif ($sub['status'] == 'graded' && $sub['score'] !== null) {
    $grade = getGradeDetail($percentage);
    $grade_color = getGradeColorDetail($grade);
} else {
    $grade = 'Pending';
    $grade_color = 'secondary';
}

$passed = false;
if ($sub['status'] == 'graded' && $sub['score'] !== null) {
    $passed = $percentage >= 50;
}
?>

<div class="row">
    <div class="col-md-6"><strong>Trainee:</strong> <?php echo htmlspecialchars($sub['trainee_name']); ?></div>
    <div class="col-md-6"><strong>Admission No:</strong> <?php echo htmlspecialchars($sub['registration_number'] ?? 'N/A'); ?></div>
    <div class="col-md-6"><strong>Email:</strong> <?php echo htmlspecialchars($sub['email']); ?></div>
    <div class="col-md-6"><strong>Department:</strong> <?php echo htmlspecialchars($sub['department'] ?? 'N/A'); ?></div>
    <div class="col-md-12"><strong>Assessment:</strong> <?php echo htmlspecialchars($sub['assessment_title']); ?></div>
    <div class="col-md-6"><strong>Submitted:</strong> <?php echo date('d/m/Y H:i', strtotime($sub['submitted_at'])); ?></div>
    <div class="col-md-6"><strong>Status:</strong> 
        <?php if($sub['status'] == 'malpractice'): ?>
            <span class="badge bg-danger">Malpractice</span>
        <?php elseif($sub['status'] == 'graded'): ?>
            <span class="badge bg-success">Graded</span>
        <?php else: ?>
            <span class="badge bg-warning">Pending</span>
        <?php endif; ?>
    </div>
</div>
<hr>

<div class="row">
    <div class="col-md-4"><strong>Score:</strong> 
        <?php if($sub['status'] == 'malpractice'): ?>
            <span class="text-danger"><strong>MALPRACTICE</strong></span>
        <?php elseif($sub['status'] == 'graded' && $sub['score'] !== null): ?>
            <?php echo $sub['score'] . '/' . $sub['max_score'] . ' (' . $percentage . '%)'; ?>
        <?php else: ?>
            <span class="text-muted">Not graded</span>
        <?php endif; ?>
    </div>
    <div class="col-md-4"><strong>Grade:</strong> 
        <?php if($sub['status'] == 'malpractice'): ?>
            <span class="badge bg-danger">Y - Malpractice/Irregularity</span>
        <?php elseif($sub['status'] == 'graded' && $sub['score'] !== null): ?>
            <span class="badge bg-<?php echo $grade_color; ?>"><?php echo $grade; ?></span>
        <?php else: ?>
            <span class="badge bg-secondary">Pending</span>
        <?php endif; ?>
    </div>
    <div class="col-md-4">
        <?php if($sub['status'] == 'graded' && $sub['score'] !== null): ?>
            <strong>Result:</strong> 
            <?php if($passed): ?>
                <span class="text-success"><strong>PASSED</strong></span>
            <?php else: ?>
                <span class="text-danger"><strong>FAILED</strong></span>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if($sub['status'] == 'malpractice'): ?>
    <div class="mt-3">
        <div class="alert alert-danger">
            <strong><i class="fas fa-exclamation-triangle"></i> Assessment Malpractice/Irregularity Detected</strong>
            <p class="mb-0">This submission has been flagged for malpractice or irregularity.</p>
        </div>
    </div>
<?php endif; ?>

<?php if($sub['submission_content']): ?>
    <div class="mt-3"><strong>Submission Text:</strong></div>
    <div class="border rounded p-3 bg-light"><?php echo nl2br(htmlspecialchars($sub['submission_content'])); ?></div>
<?php endif; ?>

<?php if($sub['file_path']): ?>
    <div class="mt-3"><strong>Attached File:</strong> <a href="<?php echo $sub['file_path']; ?>" target="_blank" class="btn btn-sm btn-primary">View/Download File</a></div>
<?php endif; ?>

<?php if($sub['feedback']): ?>
    <div class="mt-3"><strong>Feedback:</strong></div>
    <div class="border rounded p-3 bg-info text-white"><?php echo nl2br(htmlspecialchars($sub['feedback'])); ?></div>
<?php endif; ?>

<div class="mt-3">
    <div class="row">
        <div class="col-md-12">
            <small class="text-muted">
                <strong>Grade Legend:</strong>
                <span class="badge bg-success">Mastery (80-100%)</span>
                <span class="badge bg-primary">Proficiency (65-79%)</span>
                <span class="badge bg-info">Competent (50-64%)</span>
                <span class="badge bg-warning">Not Yet Competent (0-49%)</span>
                <span class="badge bg-danger">Malpractice/Irregularity</span>
            </small>
        </div>
    </div>
</div>