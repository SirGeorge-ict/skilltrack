<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Handle comment deletion (admin only)
if (isset($_GET['delete']) && $role == 'admin') {
    $comment_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->execute([$comment_id]);
    logAction($user_id, 'Delete Comment', "Deleted comment ID: $comment_id");
    header("Location: comments.php");
    exit();
}

// Get all comments (with different views based on role)
$sql = "SELECT c.*, 
        u.full_name as commenter_name, u.role as commenter_role, u.department as commenter_dept,
        p.full_name as portfolio_owner_name, p.role as portfolio_owner_role, p.department as portfolio_owner_dept
        FROM comments c
        JOIN users u ON c.commenter_id = u.id
        JOIN users p ON c.portfolio_user_id = p.id
        WHERE 1=1";

// Role-based filtering
if ($role == 'hod') {
    $sql .= " AND p.department = '" . $_SESSION['department'] . "'";
} elseif ($role == 'trainer') {
    $sql .= " AND (p.id = $user_id OR p.id IN (SELECT trainee_id FROM assignments WHERE trainer_id = $user_id))";
} elseif ($role == 'trainee') {
    $sql .= " AND p.id = $user_id";
}

$sql .= " ORDER BY c.comment_date DESC LIMIT 500";

$comments = $pdo->query($sql)->fetchAll();

// Get comment statistics
$stats = [];
$stats['total'] = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$stats['my_comments'] = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE commenter_id = ?")->execute([$user_id]);
$stats['my_comments'] = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$stats['comments_on_me'] = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE portfolio_user_id = ?")->execute([$user_id]);
$stats['comments_on_me'] = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Comments - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .comment-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .comment-card:hover { transform: translateY(-3px); }
        .comment-header { border-bottom: 1px solid #e0e0e0; padding-bottom: 10px; margin-bottom: 10px; }
        .comment-badge { font-size: 11px; padding: 3px 8px; border-radius: 20px; }
        .comment-admin { background: #e74c3c; color: white; }
        .comment-principal { background: #2c3e50; color: white; }
        .comment-hod { background: #f39c12; color: white; }
        .comment-trainer { background: #27ae60; color: white; }
        .comment-trainee { background: #3498db; color: white; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .stat-number { font-size: 32px; font-weight: bold; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-comments"></i> Comments</div>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total']; ?></div><div>Total Comments</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['my_comments']; ?></div><div>Comments I Made</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['comments_on_me']; ?></div><div>Comments on Me</div></div></div>
        </div>
        
        <!-- Comments List -->
        <div class="content-card">
            <h4><i class="fas fa-history"></i> All Comments</h4>
            <div class="table-responsive">
                <table id="commentsTable" class="table table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th><th>From</th><th>To</th><th>Comment</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($comments as $comment): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($comment['comment_date'])); ?></div>
                            <td>
                                <strong><?php echo htmlspecialchars($comment['commenter_name']); ?></strong><br>
                                <span class="comment-badge comment-<?php echo $comment['commenter_role']; ?>">
                                    <?php echo ucfirst($comment['commenter_role']); ?>
                                </span>
                             </div>
                            <td>
                                <strong><?php echo htmlspecialchars($comment['portfolio_owner_name']); ?></strong><br>
                                <span class="comment-badge comment-<?php echo $comment['portfolio_owner_role']; ?>">
                                    <?php echo ucfirst($comment['portfolio_owner_role']); ?>
                                </span>
                             </div>
                            <td><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></div>
                            <td>
                                <a href="view_portfolio.php?user_id=<?php echo $comment['portfolio_user_id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <?php if($role == 'admin'): ?>
                                    <a href="comments.php?delete=<?php echo $comment['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this comment?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                             </div>
                         </div>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#commentsTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25
            });
        });
    </script>
</body>
</html>