<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { header("Location: index.php"); exit(); }

$user_id = $_SESSION['user_id'];
$assessment_id = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;
$message = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['grade_submission'])) {
    $submission_id = (int)$_POST['submission_id']; $score = (float)$_POST['score']; $feedback = trim($_POST['feedback']);
    $stmt = $pdo->prepare("UPDATE submissions SET score = ?, feedback = ?, status = 'graded', graded_by = ?, graded_at = NOW() WHERE id = ?");
    if ($stmt->execute([$score, $feedback, $user_id, $submission_id])) { $message = "Graded successfully!"; } else { $error = "Failed to grade."; }
}

$submissions = $pdo->prepare("SELECT s.*, u.full_name, u.registration_number FROM submissions s JOIN users u ON s.trainee_id = u.id WHERE s.assessment_id = ? ORDER BY s.submitted_at");
$submissions->execute([$assessment_id]); $submissions = $submissions->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head><title>Grade Submissions - Admin</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"><style>body{background:#f4f6f9}.main-content{margin-left:260px;padding:20px}.content-card{background:white;border-radius:10px;padding:20px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}@media(max-width:768px){.main-content{margin-left:0}}</style></head>
<body><?php include 'sidebar.php'; ?>
<div class="main-content"><div class="top-bar"><div class="page-title"><i class="fas fa-check-double"></i> Grade Submissions</div></div>
<?php if($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
<div class="content-card">
<?php if(empty($submissions)): ?><div class="alert alert-info">No submissions yet.</div>
<?php else: foreach($submissions as $sub): ?>
<div class="card mb-3"><div class="card-body"><h5><?php echo htmlspecialchars($sub['full_name']); ?> (<?php echo $sub['registration_number']; ?>)</h5><p>Submitted: <?php echo date('d M Y H:i', strtotime($sub['submitted_at'])); ?></p>
<?php if($sub['status'] == 'graded'): ?><div class="alert alert-success">Score: <?php echo $sub['score']; ?>%<br>Feedback: <?php echo htmlspecialchars($sub['feedback']); ?></div>
<?php else: ?><form method="POST"><input type="hidden" name="submission_id" value="<?php echo $sub['id']; ?>"><div class="row"><div class="col-md-4"><input type="number" step="0.5" class="form-control" name="score" placeholder="Score" required></div><div class="col-md-6"><input type="text" class="form-control" name="feedback" placeholder="Feedback (optional)"></div><div class="col-md-2"><button type="submit" name="grade_submission" class="btn btn-success w-100">Grade</button></div></div></form><?php endif; ?>
</div></div><?php endforeach; endif; ?>
</div></div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script></body>
</html>