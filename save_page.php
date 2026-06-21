<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $show_in_nav = isset($_POST['show_in_nav']) ? (int)$_POST['show_in_nav'] : 1;
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    
    // Get max page order for this parent
    if ($parent_id) {
        $stmt = $pdo->prepare("SELECT MAX(page_order) FROM portfolio_pages WHERE user_id = ? AND parent_id = ?");
        $stmt->execute([$user_id, $parent_id]);
    } else {
        $stmt = $pdo->prepare("SELECT MAX(page_order) FROM portfolio_pages WHERE user_id = ? AND parent_id IS NULL");
        $stmt->execute([$user_id]);
    }
    $max_order = $stmt->fetchColumn();
    $page_order = ($max_order ? $max_order + 1 : 0);
    
    $stmt = $pdo->prepare("INSERT INTO portfolio_pages (user_id, title, slug, parent_id, page_order, show_in_nav, is_published) VALUES (?, ?, ?, ?, ?, ?, 0)");
    $stmt->execute([$user_id, $title, $slug, $parent_id, $page_order, $show_in_nav]);
    
    header("Location: portfolio_builder.php?page_id=" . $pdo->lastInsertId() . "&message=Page created successfully!");
    exit();
}

header("Location: portfolio_builder.php");
exit();
?>