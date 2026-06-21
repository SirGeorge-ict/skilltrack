<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$block_id = $_GET['id'] ?? null;
if (!$block_id) {
    header("Location: portfolio_builder.php");
    exit();
}

// Get block data
$stmt = $pdo->prepare("SELECT * FROM content_blocks WHERE id = ?");
$stmt->execute([$block_id]);
$block = $stmt->fetch();

if (!$block) {
    header("Location: portfolio_builder.php");
    exit();
}

// Get page for redirect
$stmt = $pdo->prepare("SELECT page_id FROM content_blocks WHERE id = ?");
$stmt->execute([$block_id]);
$page_id = $stmt->fetch()['page_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $content = $_POST['content'];
    $settings = json_decode($block['settings'], true);
    
    // Handle image update
    if ($block['block_type'] == 'image' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $uploadDir = 'uploads/portfolio_images/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = time() . '_' . basename($_FILES['image_file']['name']);
        $targetPath = $uploadDir . $fileName;
        move_uploaded_file($_FILES['image_file']['tmp_name'], $targetPath);
        $content = $targetPath;
    }
    
    $stmt = $pdo->prepare("UPDATE content_blocks SET content = ?, settings = ? WHERE id = ?");
    $stmt->execute([$content, json_encode($settings), $block_id]);
    
    header("Location: portfolio_builder.php?page_id=" . $page_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Block - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="content-card" style="max-width: 800px; margin: 0 auto;">
            <h3><i class="fas fa-edit"></i> Edit <?php echo ucfirst($block['block_type']); ?> Block</h3>
            
            <form method="POST" enctype="multipart/form-data">
                <?php if($block['block_type'] == 'text'): ?>
                    <textarea class="form-control summernote" name="content" rows="15"><?php echo htmlspecialchars($block['content']); ?></textarea>
                
                <?php elseif($block['block_type'] == 'image'): ?>
                    <?php if($block['content']): ?>
                        <div class="mb-3">
                            <label>Current Image</label>
                            <img src="<?php echo $block['content']; ?>" class="img-fluid rounded" style="max-height: 200px;">
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label>Replace with new image (optional)</label>
                        <input type="file" class="form-control" name="image_file" accept="image/*">
                    </div>
                    <input type="hidden" name="content" value="<?php echo htmlspecialchars($block['content']); ?>">
                
                <?php elseif($block['block_type'] == 'video' || $block['block_type'] == 'embed'): ?>
                    <div class="mb-3">
                        <label><?php echo $block['block_type'] == 'video' ? 'Video URL' : 'Embed Code'; ?></label>
                        <textarea class="form-control" name="content" rows="6"><?php echo htmlspecialchars($block['content']); ?></textarea>
                    </div>
                
                <?php else: ?>
                    <div class="mb-3">
                        <label>Content</label>
                        <textarea class="form-control" name="content" rows="6"><?php echo htmlspecialchars($block['content']); ?></textarea>
                    </div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="portfolio_builder.php?page_id=<?php echo $page_id; ?>" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.summernote').summernote({
                height: 300,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });
        });
    </script>
</body>
</html>