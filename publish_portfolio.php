<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $visibility = $_POST['visibility'];
    
    $stmt = $pdo->prepare("UPDATE users SET portfolio_visibility = ? WHERE id = ?");
    $stmt->execute([$visibility, $user_id]);
    
    header("Location: portfolio_builder.php?message=Portfolio settings saved!");
    exit();
}

header("Location: portfolio_builder.php");
exit();
?>