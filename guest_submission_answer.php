<?php
session_start();

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    exit();
}

require_once 'config/db.php';

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT s.submission_text, s.file_path, a.title as assessment_title
    FROM assessment_submissions s
    JOIN assessments a ON s.assessment_id = a.id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$sub = $stmt->fetch();

if (!$sub) {
    echo "<p>Submission not found.</p>";
    exit();
}
?>

<div class="row">
    <div class="col-12">
        <h5>Assessment: <?php echo htmlspecialchars($sub['assessment_title']); ?></h5>
        <hr>
        
        <?php if($sub['submission_text']): ?>
            <h6>Trainee's Answer:</h6>
            <div class="border rounded p-3 bg-light">
                <?php echo nl2br(htmlspecialchars($sub['submission_text'])); ?>
            </div>
        <?php else: ?>
            <p class="text-muted">No text answer provided.</p>
        <?php endif; ?>
        
        <?php if($sub['file_path']): ?>
            <div class="mt-3">
                <h6>Attached File:</h6>
                <a href="<?php echo $sub['file_path']; ?>" class="btn btn-primary" target="_blank">
                    <i class="fas fa-download"></i> Download Attachment
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>