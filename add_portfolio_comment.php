<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $portfolio_user_id = $_POST['user_id'];
    $comment = trim($_POST['comment']);
    $commenter_id = $_SESSION['user_id'];
    $commenter_role = $_SESSION['role'];
    
    // Check permission to comment
    $can_comment = false;
    $owner = getUserById($portfolio_user_id);
    
    if ($commenter_role == 'admin') {
        $can_comment = true;
    } elseif ($commenter_role == 'principal') {
        $can_comment = true;
    } elseif ($commenter_role == 'deputy_academics' && $owner['role'] == 'trainer') {
        $can_comment = true;
    } elseif ($commenter_role == 'hod' && $owner['department'] == $_SESSION['department']) {
        $can_comment = true;
    } elseif ($commenter_role == 'trainer') {
        // Trainer can comment on their own trainees
        $check = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE trainer_id = ? AND trainee_id = ?");
        $check->execute([$commenter_id, $portfolio_user_id]);
        if ($check->fetchColumn() > 0) {
            $can_comment = true;
        }
    }
    
    if (!$can_comment) {
        $_SESSION['error'] = "You don't have permission to comment on this portfolio.";
        header("Location: view_portfolio.php?user_id=" . $portfolio_user_id);
        exit();
    }
    
    if (!empty($comment)) {
        $stmt = $pdo->prepare("INSERT INTO comments (portfolio_user_id, commenter_id, comment_text) VALUES (?, ?, ?)");
        if ($stmt->execute([$portfolio_user_id, $commenter_id, $comment])) {
            logAction($commenter_id, 'Add Comment', "Commented on portfolio of user ID: $portfolio_user_id");
            $_SESSION['message'] = "Comment added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add comment";
        }
    }
    
    // Redirect back
    $referer = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
    header("Location: $referer");
    exit();
}
?>