<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $block_id = (int)$_POST['block_id'];
    
    $stmt = $pdo->prepare("DELETE FROM content_blocks WHERE id = ?");
    $stmt->execute([$block_id]);
    
    echo json_encode(['success' => true]);
    exit();
}
?>