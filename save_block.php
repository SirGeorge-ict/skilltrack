<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$upload_dir = 'uploads/portfolio/';

if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
if (!file_exists($upload_dir . 'images/')) {
    mkdir($upload_dir . 'images/', 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $page_id = (int)$_POST['page_id'];
    $block_type = $_POST['block_type'];
    $content = $_POST['content'] ?? '';
    
    // Verify page belongs to user
    $check = $pdo->prepare("SELECT id FROM portfolio_pages WHERE id = ? AND user_id = ?");
    $check->execute([$page_id, $user_id]);
    if (!$check->fetch()) {
        header("Location: portfolio_builder.php?error=Invalid page");
        exit();
    }
    
    // Get max block order
    $stmt = $pdo->prepare("SELECT MAX(block_order) FROM content_blocks WHERE page_id = ?");
    $stmt->execute([$page_id]);
    $max_order = $stmt->fetchColumn();
    $block_order = ($max_order ? $max_order + 1 : 0);
    
    // Handle different block types
    if ($block_type == 'image' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['image_file']['name']);
        $filepath = $upload_dir . 'images/' . $filename;
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $filepath)) {
            $content = $filepath;
        }
    } elseif ($block_type == 'image' && !empty($_POST['image_url'])) {
        $content = $_POST['image_url'];
    } elseif ($block_type == 'gallery' && isset($_FILES['gallery_images'])) {
        $images = [];
        foreach ($_FILES['gallery_images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['gallery_images']['error'][$key] == 0) {
                $filename = time() . '_' . $key . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['gallery_images']['name'][$key]);
                $filepath = $upload_dir . 'images/' . $filename;
                if (move_uploaded_file($tmp_name, $filepath)) {
                    $images[] = $filepath;
                }
            }
        }
        $content = json_encode($images);
    }
    
    $stmt = $pdo->prepare("INSERT INTO content_blocks (page_id, block_type, content, block_order) VALUES (?, ?, ?, ?)");
    $stmt->execute([$page_id, $block_type, $content, $block_order]);
    
    header("Location: portfolio_builder.php?page_id=$page_id&message=Block added!");
    exit();
}

header("Location: portfolio_builder.php");
exit();
?>