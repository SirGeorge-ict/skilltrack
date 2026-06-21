<?php
session_start();

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    exit();
}

require_once 'config/db.php';

$id = $_GET['id'] ?? 0;
$max_score = $_GET['max_score'] ?? 100;

$stmt = $pdo->prepare("
    SELECT s.*, a.title as assessment_title, a.max_score, a.passing_score,
           u.full_name as trainee_name, u.admission_number, u.email, u.department
    FROM assessment_submissions s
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

$percentage = $sub['score'] ? round($sub['score'] / $sub['max_score'] * 100, 1) : 0;
$passed = $percentage >= $sub['passing_score'];
$base_url = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/skilltrack/';
?>

<div class="row">
    <div class="col-md-6">
        <h5>Trainee Information</h5>
        <table class="table table-sm">
            <tr><th>Name:</th><td><?php echo htmlspecialchars($sub['trainee_name']); ?></td></tr>
            <tr><th>Admission No:</th><td><?php echo htmlspecialchars($sub['admission_number']); ?></td></tr>
            <tr><th>Email:</th><td><?php echo htmlspecialchars($sub['email']); ?></td></tr>
            <tr><th>Department:</th><td><?php echo htmlspecialchars($sub['department']); ?></td></tr>
        </table>
    </div>
    <div class="col-md-6">
        <h5>Assessment Information</h5>
        <table class="table table-sm">
            <tr><th>Assessment:</th><td><?php echo htmlspecialchars($sub['assessment_title']); ?></td></tr>
            <tr><th>Submitted:</th><td><?php echo date('d/m/Y H:i:s', strtotime($sub['submitted_at'])); ?></td></tr>
            <tr><th>Score:</th>
                <td>
                    <?php if($sub['status'] == 'graded'): ?>
                        <strong><?php echo $sub['score']; ?>/<?php echo $sub['max_score']; ?></strong> (<?php echo $percentage; ?>%)
                        <br><span class="<?php echo $passed ? 'text-success' : 'text-danger'; ?>">
                            <?php echo $passed ? 'PASSED' : 'FAILED'; ?>
                        </span>
                    <?php else: ?>
                        <span class="text-muted">Not graded yet</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr><th>Grade:</th><td><?php echo $sub['grade'] ?: 'Not graded'; ?></td></tr>
        </table>
    </div>
</div>

<?php if($sub['submission_text']): ?>
<div class="mt-3">
    <h5>Trainee's Answer / Submission</h5>
    <div class="border rounded p-3 bg-light">
        <?php echo nl2br(htmlspecialchars($sub['submission_text'])); ?>
    </div>
</div>
<?php endif; ?>

<?php if($sub['file_path']): ?>
<div class="mt-3">
    <h5>Attached File</h5>
    <a href="<?php echo $sub['file_path']; ?>" class="btn btn-primary" target="_blank">
        <i class="fas fa-download"></i> Download Attachment
    </a>
</div>
<?php endif; ?>

<?php if($sub['feedback']): ?>
<div class="mt-3">
    <h5>Trainer Feedback</h5>
    <div class="alert alert-info">
        <i class="fas fa-comment-dots"></i> <?php echo nl2br(htmlspecialchars($sub['feedback'])); ?>
    </div>
</div>
<?php endif; ?>