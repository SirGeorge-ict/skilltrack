<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Comments I made
$my_comments = $pdo->prepare("
    SELECT c.*, u.full_name as receiver_name, u.role as receiver_role, u.department
    FROM comments c
    JOIN users u ON c.portfolio_user_id = u.id
    WHERE c.commenter_id = ?
    ORDER BY c.comment_date DESC
");
$my_comments->execute([$user_id]);
$my_comments = $my_comments->fetchAll();

// Comments received on my portfolio
$received_comments = $pdo->prepare("
    SELECT c.*, u.full_name as commenter_name, u.role as commenter_role
    FROM comments c
    JOIN users u ON c.commenter_id = u.id
    WHERE c.portfolio_user_id = ?
    ORDER BY c.comment_date DESC
");
$received_comments->execute([$user_id]);
$received_comments = $received_comments->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Comments - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-comment-dots"></i> My Comments</div>
        </div>
        
        <div class="row">
            <!-- Comments I Made -->
            <div class="col-md-6">
                <div class="content-card">
                    <h5><i class="fas fa-paper-plane"></i> Comments I Made (<?php echo count($my_comments); ?>)</h5>
                    <?php foreach($my_comments as $comment): ?>
                    <div class="border rounded p-3 mb-2">
                        <div class="d-flex justify-content-between">
                            <small class="text-muted">To: <strong><?php echo htmlspecialchars($comment['receiver_name']); ?></strong> (<?php echo ucfirst($comment['receiver_role']); ?>)</small>
                            <small><?php echo date('d/m/Y H:i', strtotime($comment['comment_date'])); ?></small>
                        </div>
                        <p class="mt-2"><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
                        <a href="view_portfolio.php?user_id=<?php echo $comment['portfolio_user_id']; ?>" class="btn btn-sm btn-info">View Portfolio</a>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($my_comments)): ?>
                        <div class="text-center text-muted py-3">You haven't made any comments yet.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Comments Received -->
            <div class="col-md-6">
                <div class="content-card">
                    <h5><i class="fas fa-inbox"></i> Comments Received (<?php echo count($received_comments); ?>)</h5>
                    <?php foreach($received_comments as $comment): ?>
                    <div class="border rounded p-3 mb-2">
                        <div class="d-flex justify-content-between">
                            <small class="text-muted">From: <strong><?php echo htmlspecialchars($comment['commenter_name']); ?></strong> (<?php echo ucfirst($comment['commenter_role']); ?>)</small>
                            <small><?php echo date('d/m/Y H:i', strtotime($comment['comment_date'])); ?></small>
                        </div>
                        <p class="mt-2"><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($received_comments)): ?>
                        <div class="text-center text-muted py-3">No comments received yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>