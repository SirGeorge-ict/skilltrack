<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$comment_id = $_GET['id'] ?? 0;
$user_id = $_GET['user_id'] ?? 0;
$role = $_SESSION['role'];

// Check permission (admin or comment owner can delete)
$stmt = $pdo->prepare("SELECT commenter_id FROM comments WHERE id = ?");
$stmt->execute([$comment_id]);
$comment = $stmt->fetch();

if ($role == 'admin' || ($comment && $comment['commenter_id'] == $_SESSION['user_id'])) {
    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->execute([$comment_id]);
    logAction($_SESSION['user_id'], 'Delete Comment', "Deleted comment ID: $comment_id");
    $_SESSION['message'] = "Comment deleted successfully!";
} else {
    $_SESSION['error'] = "You don't have permission to delete this comment.";
}

header("Location: view_portfolio.php?user_id=" . $user_id);
exit();
?>