<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Get user info
$user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch();

if (!$user) {
    die("User not found.");
}

// Check if portfolio is accessible
if (!in_array($user['portfolio_visibility'], ['public', 'link'])) {
    die("This portfolio is not available for external viewing.");
}

// Get all pages
$pages = $pdo->prepare("SELECT * FROM portfolio_pages WHERE user_id = ? AND is_published = 1 ORDER BY parent_id, created_at ASC, page_order");
$pages->execute([$user_id]);
$pages = $pages->fetchAll();

$current_slug = isset($_GET['page']) ? $_GET['page'] : (isset($pages[0]) ? $pages[0]['slug'] : '');
$current_page = null;
foreach ($pages as $p) {
    if ($p['slug'] == $current_slug) {
        $current_page = $p;
        break;
    }
}
if (!$current_page && !empty($pages)) {
    $current_page = $pages[0];
}

// Get blocks
$blocks = [];
if ($current_page) {
    $stmt = $pdo->prepare("SELECT * FROM content_blocks WHERE page_id = ? ORDER BY block_order");
    $stmt->execute([$current_page['id']]);
    $blocks = $stmt->fetchAll();
}

// Get assessment count
$assessment_count = $pdo->prepare("SELECT COUNT(*) FROM assessments WHERE trainer_id = ?");
$assessment_count->execute([$user_id]);
$assessment_count = $assessment_count->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($user['full_name']); ?> - Portfolio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; }
        .verifier-badge { background: #e74c3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; position: fixed; top: 10px; right: 10px; z-index: 1000; }
        .portfolio-header { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; padding: 60px 0 40px; text-align: center; }
        .portfolio-name { font-size: 36px; margin-bottom: 10px; }
        .portfolio-nav { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100; }
        .portfolio-nav .nav-link { color: #2c3e50; font-weight: 500; padding: 15px 20px; }
        .portfolio-nav .nav-link.active { color: #3498db; border-bottom: 3px solid #3498db; }
        .content-block { background: white; border-radius: 10px; padding: 30px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; margin-top: 20px; }
        .gallery-image { width: 100%; height: 180px; object-fit: cover; border-radius: 10px; cursor: pointer; transition: transform 0.3s; }
        .gallery-image:hover { transform: scale(1.05); }
        .video-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; margin: 20px 0; }
        .video-container iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border-radius: 8px; }
        .document-viewer { width: 100%; height: 500px; border: none; border-radius: 8px; }
        @media (max-width: 768px) { .gallery-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); } .document-viewer { height: 300px; } }
    </style>
</head>
<body>
    <div class="verifier-badge">
        <i class="fas fa-user-check"></i> External Verifier View
    </div>
    
    <!-- Portfolio Header -->
    <div class="portfolio-header">
        <h1 class="portfolio-name"><?php echo htmlspecialchars($user['full_name']); ?></h1>
        <p><?php echo ucfirst($user['role']); ?> | <?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></p>
        <p><small><i class="fas fa-tasks"></i> <?php echo $assessment_count; ?> Assessments Created</small></p>
    </div>
    
    <!-- Navigation -->
    <?php if(!empty($pages)): ?>
    <div class="portfolio-nav">
        <div class="container">
            <ul class="nav justify-content-center">
                <?php foreach($pages as $page): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page && $current_page['id'] == $page['id']) ? 'active' : ''; ?>" 
                       href="?user_id=<?php echo $user_id; ?>&page=<?php echo $page['slug']; ?>">
                        <?php echo htmlspecialchars($page['title']); ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Content -->
    <div class="container py-5">
        <?php if($current_page): ?>
            <?php foreach($blocks as $block): ?>
                <div class="content-block">
                    <?php echo renderGuestBlockContent($block); ?>
                </div>
            <?php endforeach; ?>
            
            <?php if(empty($blocks)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h4>No content yet</h4>
                    <p>This portfolio page is currently empty.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No pages published</h4>
                <p>This user has not published any portfolio pages yet.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <div class="text-center text-muted py-4 border-top">
        <small><i class="fas fa-lock"></i> Reviewed by External Verifier on <?php echo date('d/m/Y H:i'); ?></small>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
function renderGuestBlockContent($block) {
    $settings = json_decode($block['settings'], true);
    
    switch($block['block_type']) {
        case 'text':
            echo '<div class="rendered-text">' . $block['content'] . '</div>';
            break;
        case 'image':
            echo '<div class="text-center">';
            echo '<img src="' . htmlspecialchars($block['content']) . '" class="img-fluid rounded" style="max-width:100%">';
            if(!empty($settings['caption'])) {
                echo '<p class="text-muted mt-2"><small>' . htmlspecialchars($settings['caption']) . '</small></p>';
            }
            echo '</div>';
            break;
        case 'video':
            $url = $block['content'];
            echo '<div class="video-container">';
            if(strpos($url, 'youtube.com/watch?v=') !== false) {
                $id = substr($url, strpos($url, 'v=') + 2);
                echo '<iframe src="https://www.youtube.com/embed/' . $id . '" allowfullscreen></iframe>';
            } elseif(strpos($url, 'youtu.be') !== false) {
                $id = substr($url, strrpos($url, '/') + 1);
                echo '<iframe src="https://www.youtube.com/embed/' . $id . '" allowfullscreen></iframe>';
            } else {
                echo '<iframe src="' . htmlspecialchars($url) . '" allowfullscreen></iframe>';
            }
            echo '</div>';
            break;
        case 'gallery':
            $images = json_decode($block['content'], true);
            if($images && is_array($images)):
                echo '<div class="gallery-grid">';
                foreach($images as $img):
                    echo '<img src="' . htmlspecialchars($img) . '" class="gallery-image" onclick="window.open(this.src)">';
                endforeach;
                echo '</div>';
            endif;
            break;
        case 'document':
            $doc = json_decode($block['content'], true);
            if($doc && isset($doc['type']) && $doc['type'] == 'upload'):
                $ext = strtolower(pathinfo($doc['name'], PATHINFO_EXTENSION));
                if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])):
                    echo '<img src="' . htmlspecialchars($doc['path']) . '" class="img-fluid rounded">';
                elseif($ext == 'pdf'):
                    echo '<iframe src="' . htmlspecialchars($doc['path']) . '" class="document-viewer"></iframe>';
                else:
                    echo '<div class="text-center p-4 border rounded bg-light">';
                    echo '<i class="fas fa-file-alt fa-3x text-primary mb-2"></i>';
                    echo '<p><strong>' . htmlspecialchars($doc['name']) . '</strong></p>';
                    echo '<a href="' . htmlspecialchars($doc['path']) . '" class="btn btn-primary" target="_blank">View Document</a>';
                    echo '</div>';
                endif;
            endif;
            break;
        case 'drive_file':
            echo '<div class="text-center p-4 border rounded bg-light">';
            echo '<i class="fab fa-google-drive fa-3x text-primary mb-2"></i>';
            echo '<h5>' . htmlspecialchars($settings['file_name'] ?? 'Google Drive File') . '</h5>';
            echo '<a href="' . htmlspecialchars($settings['drive_link']) . '" class="btn btn-primary mt-2" target="_blank">Open in Google Drive</a>';
            echo '</div>';
            break;
        case 'embed':
            echo '<div>' . $block['content'] . '</div>';
            break;
        case 'divider':
            echo '<hr class="my-3">';
            break;
        case 'spacer':
            echo '<div style="height: 30px;"></div>';
            break;
        default:
            echo '<p class="text-muted">Content block</p>';
            break;
    }
}
?>