<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$message = '';
$error = '';

// Create upload directories
$upload_dir = 'uploads/portfolio/';
if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
if (!file_exists($upload_dir . 'images/')) mkdir($upload_dir . 'images/', 0777, true);
if (!file_exists($upload_dir . 'files/')) mkdir($upload_dir . 'files/', 0777, true);

// ============================================
// HANDLE PAGE OPERATIONS
// ============================================

// Handle page deletion
if (isset($_GET['delete_page'])) {
    $delete_id = (int)$_GET['delete_page'];
    $check = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages WHERE parent_id = ? AND user_id = ?");
    $check->execute([$delete_id, $user_id]);
    if ($check->fetchColumn() > 0) {
        $error = "Cannot delete page with subpages. Delete subpages first.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM portfolio_pages WHERE id = ? AND user_id = ?");
        $stmt->execute([$delete_id, $user_id]);
        $message = "Page deleted successfully!";
        header("Location: portfolio_builder.php");
        exit();
    }
}

// Save page settings
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_page'])) {
    $title = trim($_POST['title']);
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $page_order = (int)$_POST['page_order'];
    $show_in_nav = isset($_POST['show_in_nav']) ? 1 : 0;
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    
    $cover_image = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $filename = time() . '_cover.' . pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_dir . 'images/' . $filename)) {
            $cover_image = $upload_dir . 'images/' . $filename;
        }
    }
    
    if (isset($_POST['page_id']) && !empty($_POST['page_id'])) {
        $page_id = (int)$_POST['page_id'];
        if ($cover_image) {
            $stmt = $pdo->prepare("UPDATE portfolio_pages SET title=?, slug=?, parent_id=?, page_order=?, show_in_nav=?, cover_image=?, is_published=? WHERE id=? AND user_id=?");
            $stmt->execute([$title, $slug, $parent_id, $page_order, $show_in_nav, $cover_image, $is_published, $page_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE portfolio_pages SET title=?, slug=?, parent_id=?, page_order=?, show_in_nav=?, is_published=? WHERE id=? AND user_id=?");
            $stmt->execute([$title, $slug, $parent_id, $page_order, $show_in_nav, $is_published, $page_id, $user_id]);
        }
        $message = "Page updated!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO portfolio_pages (user_id, title, slug, parent_id, page_order, show_in_nav, is_published) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $title, $slug, $parent_id, $page_order, $show_in_nav, $is_published]);
        $message = "Page created!";
    }
    header("Location: portfolio_builder.php");
    exit();
}

// Toggle publish status
if (isset($_GET['publish']) && isset($_GET['page_id'])) {
    $page_id = (int)$_GET['page_id'];
    $new_status = (int)$_GET['publish'];
    $stmt = $pdo->prepare("UPDATE portfolio_pages SET is_published = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$new_status, $page_id, $user_id]);
    $message = $new_status ? "Page published!" : "Page unpublished!";
    header("Location: portfolio_builder.php?page_id=$page_id");
    exit();
}

// ============================================
// HANDLE CONTENT BLOCKS
// ============================================

// Add content block
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_block'])) {
    $page_id = (int)$_POST['page_id'];
    $block_type = $_POST['block_type'];
    $content = $_POST['content'] ?? '';
    $settings = [];
    
    if ($block_type == 'text') {
        $content = $_POST['text_content'] ?? '';
    }
    
    if ($block_type == 'image') {
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
            $filename = time() . '_img_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['image_file']['name']);
            $filepath = $upload_dir . 'images/' . $filename;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $filepath)) {
                $content = $filepath;
            }
        } elseif (!empty($_POST['image_url'])) {
            $content = $_POST['image_url'];
        }
    }
    
    if ($block_type == 'video') {
        $content = $_POST['video_url'] ?? '';
    }
    
    if ($block_type == 'embed') {
        $content = $_POST['embed_code'] ?? '';
    }
    
    if ($block_type == 'gallery' && isset($_FILES['gallery_images'])) {
        $images = [];
        foreach ($_FILES['gallery_images']['tmp_name'] as $key => $tmp) {
            if ($_FILES['gallery_images']['error'][$key] == 0) {
                $filename = time() . '_gal_' . $key . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['gallery_images']['name'][$key]);
                $filepath = $upload_dir . 'images/' . $filename;
                if (move_uploaded_file($tmp, $filepath)) {
                    $images[] = $filepath;
                }
            }
        }
        $content = json_encode($images);
    }
    
    if ($block_type == 'document') {
        if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] == 0) {
            $filename = time() . '_doc_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['doc_file']['name']);
            $filepath = $upload_dir . 'files/' . $filename;
            if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $filepath)) {
                $content = json_encode(['type' => 'upload', 'path' => $filepath, 'name' => $_FILES['doc_file']['name']]);
            }
        }
    }
    
    if ($block_type == 'drive_file') {
        $settings = ['drive_link' => $_POST['drive_link'] ?? '', 'file_name' => $_POST['file_name'] ?? ''];
        $content = 'drive_file';
    }
    
    if ($block_type == 'divider') {
        $content = '---';
    }
    
    if ($block_type == 'spacer') {
        $content = 'spacer';
    }
    
    $stmt = $pdo->prepare("SELECT MAX(block_order) FROM content_blocks WHERE page_id = ?");
    $stmt->execute([$page_id]);
    $max_order = $stmt->fetchColumn();
    $block_order = ($max_order ? $max_order + 1 : 0);
    
    $stmt = $pdo->prepare("INSERT INTO content_blocks (page_id, block_type, content, settings, block_order) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$page_id, $block_type, $content, json_encode($settings), $block_order]);
    $message = "Block added!";
    header("Location: portfolio_builder.php?page_id=$page_id");
    exit();
}

// Delete block
if (isset($_GET['delete_block'])) {
    $block_id = (int)$_GET['delete_block'];
    $page_id = (int)$_GET['page_id'];
    $stmt = $pdo->prepare("DELETE FROM content_blocks WHERE id = ?");
    $stmt->execute([$block_id]);
    header("Location: portfolio_builder.php?page_id=$page_id");
    exit();
}

// Update block order (AJAX)
if (isset($_POST['update_order'])) {
    $blocks = json_decode($_POST['blocks'], true);
    foreach ($blocks as $block) {
        $stmt = $pdo->prepare("UPDATE content_blocks SET block_order = ? WHERE id = ?");
        $stmt->execute([$block['order'], $block['id']]);
    }
    exit();
}

// ============================================
// GET DATA FOR DISPLAY - ORDERED BY CREATION DATE (OLDEST FIRST)
// ============================================

// Get all pages ordered by parent_id, then created_at ASC (oldest first), then page_order
$pages = $pdo->prepare("SELECT * FROM portfolio_pages WHERE user_id = ? ORDER BY parent_id, created_at ASC, page_order");
$pages->execute([$user_id]);
$all_pages = $pages->fetchAll();

function buildTree($items, $parentId = null) {
    $branch = [];
    foreach ($items as $item) {
        if ($item['parent_id'] == $parentId) {
            $children = buildTree($items, $item['id']);
            if ($children) $item['children'] = $children;
            $branch[] = $item;
        }
    }
    return $branch;
}

$page_tree = buildTree($all_pages);

// Get current page
$current_page_id = isset($_GET['page_id']) ? (int)$_GET['page_id'] : (isset($all_pages[0]) ? $all_pages[0]['id'] : 0);
$current_page = null;
foreach ($all_pages as $p) {
    if ($p['id'] == $current_page_id) {
        $current_page = $p;
        break;
    }
}

// Get blocks for current page
$blocks = [];
if ($current_page) {
    $stmt = $pdo->prepare("SELECT * FROM content_blocks WHERE page_id = ? ORDER BY block_order");
    $stmt->execute([$current_page_id]);
    $blocks = $stmt->fetchAll();
}

$user_info = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_info->execute([$user_id]);
$user_info = $user_info->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Portfolio Builder - <?php echo htmlspecialchars($user_info['full_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .page-item { padding: 10px; border-bottom: 1px solid #eee; cursor: pointer; transition: all 0.3s; }
        .page-item:hover { background: #e3f2fd; }
        .page-item.active { background: #3498db; color: white; border-radius: 5px; }
        .children { margin-left: 20px; }
        .block { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; margin-bottom: 15px; position: relative; }
        .block:hover { border-color: #3498db; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .block-handle { cursor: move; background: #e9ecef; padding: 8px 12px; margin: -15px -15px 15px -15px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center; }
        .sortable-ghost { opacity: 0.4; background: #e3f2fd; }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; margin-top: 15px; }
        .gallery-img { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; }
        .video-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; margin: 15px 0; }
        .video-container iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
        .btn-sm-custom { padding: 2px 8px; font-size: 12px; }
        .page-date { font-size: 10px; color: #6c757d; margin-left: 5px; }
        .active .page-date { color: rgba(255,255,255,0.8); }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <!-- Top Bar -->
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
            <h2><i class="fas fa-folder-open"></i> Portfolio Builder</h2>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#pageModal" onclick="resetPageForm()">
                    <i class="fas fa-plus"></i> New Page
                </button>
                <?php if($current_page): ?>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#blockModal" onclick="setPageId(<?php echo $current_page['id']; ?>)">
                    <i class="fas fa-plus-circle"></i> Add Block
                </button>
                <?php endif; ?>
                <button class="btn btn-info" onclick="window.open('view_portfolio.php?user_id=<?php echo $user_id; ?>', '_blank')">
                    <i class="fas fa-eye"></i> View Live
                </button>
            </div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success alert-dismissible fade show"><?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Left Sidebar - Pages Tree (Ordered by creation date - oldest first) -->
            <div class="col-md-3">
                <div class="card">
                    <h5><i class="fas fa-sitemap"></i> Pages <small class="text-muted">(Oldest first)</small></h5>
                    <hr>
                    <div id="pagesTree">
                        <?php if(empty($page_tree)): ?>
                            <p class="text-muted text-center">No pages yet. Click "New Page" to start.</p>
                        <?php else: ?>
                            <?php echo renderPageTree($page_tree, $current_page_id); ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <h6><i class="fas fa-info-circle"></i> Tips</h6>
                    <ul class="small">
                        <li>Click on a page to edit its content</li>
                        <li>Drag blocks to reorder them</li>
                        <li>Use the Publish button to make pages visible</li>
                        <li>Subpages are created by selecting a parent page</li>
                        <li><strong>Pages appear in order of creation</strong> (oldest at top)</li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content - Page Editor -->
            <div class="col-md-9">
                <?php if($current_page): ?>
                    <!-- Page Header -->
                    <div class="card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <h4><i class="fas fa-file-alt"></i> <?php echo htmlspecialchars($current_page['title']); ?></h4>
                                <small class="text-muted">
                                    Slug: <?php echo $current_page['slug']; ?> | 
                                    Order: <?php echo $current_page['page_order']; ?> |
                                    Created: <?php echo date('d M Y', strtotime($current_page['created_at'])); ?>
                                </small>
                            </div>
                            <div class="mt-2 mt-sm-0">
                                <?php if($current_page['is_published']): ?>
                                    <a href="?publish=0&page_id=<?php echo $current_page['id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Unpublish this page?')">
                                        <i class="fas fa-eye-slash"></i> Unpublish
                                    </a>
                                <?php else: ?>
                                    <a href="?publish=1&page_id=<?php echo $current_page['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-globe"></i> Publish
                                    </a>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#pageModal" onclick="editPage(<?php echo $current_page['id']; ?>, '<?php echo addslashes($current_page['title']); ?>', <?php echo $current_page['parent_id'] ?? 'null'; ?>, <?php echo $current_page['page_order']; ?>, <?php echo $current_page['show_in_nav'] ?? 0; ?>, <?php echo $current_page['is_published']; ?>)">
                                    <i class="fas fa-edit"></i> Edit Page
                                </button>
                                <a href="?delete_page=<?php echo $current_page['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this page and all its content?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                        <?php if($current_page['cover_image']): ?>
                            <div class="mt-3">
                                <img src="<?php echo $current_page['cover_image']; ?>" class="img-fluid rounded" style="max-height: 150px;">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Content Blocks -->
                    <div class="card">
                        <h5><i class="fas fa-layer-group"></i> Content Blocks <span class="badge bg-secondary"><?php echo count($blocks); ?></span></h5>
                        <hr>
                        
                        <div id="blocks-container">
                            <?php if(empty($blocks)): ?>
                                <div class="alert alert-info text-center p-5">
                                    <i class="fas fa-plus-circle fa-3x mb-3"></i>
                                    <h5>No content yet</h5>
                                    <p>Click "Add Block" to add text, images, videos, galleries, and more.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach($blocks as $block): ?>
                                    <div class="block" data-block-id="<?php echo $block['id']; ?>">
                                        <div class="block-handle">
                                            <span><i class="fas fa-grip-vertical"></i> <?php echo ucfirst($block['block_type']); ?> Block</span>
                                            <a href="?delete_block=<?php echo $block['id']; ?>&page_id=<?php echo $current_page['id']; ?>" class="text-danger" onclick="return confirm('Delete this block?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                        <div class="block-content">
                                            <?php renderBlockContent($block); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="card text-center p-5">
                        <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
                        <h4>No Page Selected</h4>
                        <p>Select a page from the left sidebar or create a new page.</p>
                        <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#pageModal" onclick="resetPageForm()">
                            <i class="fas fa-plus"></i> Create Your First Page
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Share Portfolio Link -->
        <div class="card text-center mt-3">
            <h5><i class="fas fa-share-alt"></i> Share Your Portfolio</h5>
            <div class="input-group mt-2">
                <input type="text" class="form-control" id="shareLink" value="<?php echo "http://" . $_SERVER['HTTP_HOST'] . "/skilltrack/view_portfolio.php?user_id=" . $user_id; ?>" readonly>
                <button class="btn btn-primary" onclick="copyLink()">Copy Link</button>
            </div>
            <small class="text-muted mt-2">Only published pages are visible to the public. Pages appear in creation order (oldest first).</small>
        </div>
    </div>
    
    <!-- Page Modal -->
    <div class="modal fade" id="pageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Create New Page</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="page_id" id="page_id" value="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Page Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" id="title" required>
                        </div>
                        <div class="mb-3">
                            <label>Parent Page</label>
                            <select class="form-select" name="parent_id" id="parent_id">
                                <option value="">-- No Parent (Top Level) --</option>
                                <?php echo renderParentOptions($all_pages, 0); ?>
                            </select>
                            <small>Select a parent to create a subpage</small>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Display Order</label>
                                    <input type="number" class="form-control" name="page_order" id="page_order" value="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3 form-check mt-4">
                                    <input type="checkbox" class="form-check-input" name="show_in_nav" id="show_in_nav" checked>
                                    <label class="form-check-label">Show in Navigation</label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="is_published" id="is_published">
                            <label class="form-check-label">Publish immediately</label>
                        </div>
                        <div class="mb-3">
                            <label>Cover Image</label>
                            <input type="file" class="form-control" name="cover_image" accept="image/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_page" class="btn btn-primary">Save Page</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Block Modal -->
    <div class="modal fade" id="blockModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add Content Block</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="page_id" id="block_page_id" value="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Block Type</label>
                            <select class="form-select" name="block_type" id="block_type" onchange="toggleBlockFields()">
                                <option value="text">📝 Text Block</option>
                                <option value="image">🖼️ Image Block</option>
                                <option value="video">🎥 Video Block</option>
                                <option value="gallery">🖼️ Image Gallery</option>
                                <option value="document">📄 Document (PDF/Word)</option>
                                <option value="drive_file">☁️ Google Drive File</option>
                                <option value="embed">🔌 Embed Code</option>
                                <option value="divider">➖ Divider Line</option>
                                <option value="spacer">⬜ Spacer</option>
                            </select>
                        </div>
                        
                        <div id="text_fields">
                            <div class="mb-3">
                                <label>Content</label>
                                <div id="text_editor" style="min-height: 200px; background: white; border: 1px solid #ddd; border-radius: 5px;"></div>
                                <textarea name="text_content" id="text_content" style="display: none;"></textarea>
                            </div>
                        </div>
                        
                        <div id="image_fields" style="display: none;">
                            <div class="mb-3">
                                <label>Upload Image</label>
                                <input type="file" class="form-control" name="image_file" accept="image/*">
                            </div>
                            <div class="mb-3">
                                <label>OR Image URL</label>
                                <input type="url" class="form-control" name="image_url" placeholder="https://...">
                            </div>
                        </div>
                        
                        <div id="video_fields" style="display: none;">
                            <div class="mb-3">
                                <label>Video URL (YouTube/Vimeo)</label>
                                <input type="url" class="form-control" name="video_url" placeholder="https://www.youtube.com/watch?v=...">
                            </div>
                        </div>
                        
                        <div id="gallery_fields" style="display: none;">
                            <div class="mb-3">
                                <label>Select Multiple Images</label>
                                <input type="file" class="form-control" name="gallery_images[]" multiple accept="image/*">
                                <small>Hold Ctrl to select multiple images</small>
                            </div>
                        </div>
                        
                        <div id="document_fields" style="display: none;">
                            <div class="mb-3">
                                <label>Upload Document</label>
                                <input type="file" class="form-control" name="doc_file" accept=".pdf,.doc,.docx">
                                <small>PDF, Word documents</small>
                            </div>
                        </div>
                        
                        <div id="drive_fields" style="display: none;">
                            <div class="mb-3">
                                <label>File Name</label>
                                <input type="text" class="form-control" name="file_name" placeholder="Display name">
                            </div>
                            <div class="mb-3">
                                <label>Google Drive Link</label>
                                <input type="url" class="form-control" name="drive_link" placeholder="https://drive.google.com/file/d/.../view">
                            </div>
                        </div>
                        
                        <div id="embed_fields" style="display: none;">
                            <div class="mb-3">
                                <label>Embed Code</label>
                                <textarea class="form-control" name="embed_code" rows="5" placeholder="<iframe src='...'></iframe>"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_block" class="btn btn-primary">Add Block</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Quill Editor
        var quill = new Quill('#text_editor', {
            theme: 'snow',
            placeholder: 'Write your content here...',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link', 'image'],
                    ['clean']
                ]
            }
        });
        
        document.querySelector('#blockModal form').addEventListener('submit', function() {
            document.getElementById('text_content').value = quill.root.innerHTML;
        });
        
        function setPageId(pageId) {
            document.getElementById('block_page_id').value = pageId;
        }
        
        function resetPageForm() {
            document.getElementById('modalTitle').innerHTML = 'Create New Page';
            document.getElementById('page_id').value = '';
            document.getElementById('title').value = '';
            document.getElementById('parent_id').value = '';
            document.getElementById('page_order').value = '0';
            document.getElementById('show_in_nav').checked = true;
            document.getElementById('is_published').checked = false;
        }
        
        function editPage(id, title, parentId, order, showNav, isPublished) {
            document.getElementById('modalTitle').innerHTML = 'Edit Page';
            document.getElementById('page_id').value = id;
            document.getElementById('title').value = title;
            document.getElementById('parent_id').value = parentId;
            document.getElementById('page_order').value = order;
            document.getElementById('show_in_nav').checked = showNav == 1;
            document.getElementById('is_published').checked = isPublished == 1;
        }
        
        function toggleBlockFields() {
            var type = document.getElementById('block_type').value;
            var fields = ['text_fields', 'image_fields', 'video_fields', 'gallery_fields', 'document_fields', 'drive_fields', 'embed_fields'];
            fields.forEach(f => document.getElementById(f).style.display = 'none');
            document.getElementById('text_fields').style.display = 'block';
            
            if (type == 'image') { document.getElementById('image_fields').style.display = 'block'; document.getElementById('text_fields').style.display = 'none'; }
            else if (type == 'video') { document.getElementById('video_fields').style.display = 'block'; document.getElementById('text_fields').style.display = 'none'; }
            else if (type == 'gallery') { document.getElementById('gallery_fields').style.display = 'block'; document.getElementById('text_fields').style.display = 'none'; }
            else if (type == 'document') { document.getElementById('document_fields').style.display = 'block'; document.getElementById('text_fields').style.display = 'none'; }
            else if (type == 'drive_file') { document.getElementById('drive_fields').style.display = 'block'; document.getElementById('text_fields').style.display = 'none'; }
            else if (type == 'embed') { document.getElementById('embed_fields').style.display = 'block'; document.getElementById('text_fields').style.display = 'none'; }
            else if (type == 'divider' || type == 'spacer') { document.getElementById('text_fields').style.display = 'none'; }
        }
        
        // Sortable drag-drop for blocks
        var container = document.getElementById('blocks-container');
        if (container) {
            new Sortable(container, {
                handle: '.block-handle',
                animation: 150,
                ghostClass: 'sortable-ghost',
                onEnd: function() { saveBlockOrder(); }
            });
        }
        
        function saveBlockOrder() {
            var blocks = [];
            document.querySelectorAll('.block').forEach(function(block, index) {
                blocks.push({ id: block.getAttribute('data-block-id'), order: index });
            });
            $.post('portfolio_builder.php', { update_order: 1, blocks: JSON.stringify(blocks) });
        }
        
        function copyLink() {
            var copyText = document.getElementById("shareLink");
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            document.execCommand("copy");
            alert("Portfolio link copied to clipboard!");
        }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
function renderPageTree($items, $current_id = 0) {
    $html = '<ul style="list-style:none; padding-left:0;">';
    foreach ($items as $item) {
        $active = ($current_id == $item['id']) ? 'active' : '';
        $has_children = isset($item['children']) && !empty($item['children']);
        $icon = $has_children ? 'folder-open' : 'file-alt';
        
        $html .= '<li>';
        $html .= '<div class="page-item ' . $active . '" onclick="window.location.href=\'?page_id=' . $item['id'] . '\'">';
        $html .= '<i class="fas fa-' . $icon . ' me-2"></i>' . htmlspecialchars($item['title']);
        if ($item['is_published']) {
            $html .= ' <span class="badge bg-success" style="font-size: 9px;">Published</span>';
        } else {
            $html .= ' <span class="badge bg-secondary" style="font-size: 9px;">Draft</span>';
        }
        $html .= ' <span class="page-date">(' . date('d M Y', strtotime($item['created_at'])) . ')</span>';
        $html .= '</div>';
        if ($has_children) {
            $html .= '<div class="children">' . renderPageTree($item['children'], $current_id) . '</div>';
        }
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

function renderParentOptions($items, $current = 0, $level = 0, $exclude_id = 0) {
    $html = '';
    foreach ($items as $item) {
        if ($item['id'] != $exclude_id) {
            $indent = str_repeat('— ', $level);
            $selected = ($current == $item['id']) ? 'selected' : '';
            $html .= '<option value="' . $item['id'] . '" ' . $selected . '>' . $indent . htmlspecialchars($item['title']) . '</option>';
            if (isset($item['children'])) {
                $html .= renderParentOptions($item['children'], $current, $level + 1, $exclude_id);
            }
        }
    }
    return $html;
}

function renderBlockContent($block) {
    $settings = json_decode($block['settings'], true);
    
    switch($block['block_type']) {
        case 'text':
            echo '<div class="rendered-text">' . $block['content'] . '</div>';
            break;
        case 'image':
            echo '<div class="text-center"><img src="' . htmlspecialchars($block['content']) . '" class="img-fluid rounded" style="max-width:100%; max-height:400px;"></div>';
            break;
        case 'video':
            $url = $block['content'];
            echo '<div class="video-container">';
            if (strpos($url, 'youtube.com/watch?v=') !== false) {
                $id = substr($url, strpos($url, 'v=') + 2);
                echo '<iframe src="https://www.youtube.com/embed/' . $id . '" allowfullscreen></iframe>';
            } elseif (strpos($url, 'youtu.be') !== false) {
                $id = substr($url, strrpos($url, '/') + 1);
                echo '<iframe src="https://www.youtube.com/embed/' . $id . '" allowfullscreen></iframe>';
            } else {
                echo '<iframe src="' . htmlspecialchars($url) . '" allowfullscreen></iframe>';
            }
            echo '</div>';
            break;
        case 'gallery':
            $images = json_decode($block['content'], true);
            if ($images && is_array($images)) {
                echo '<div class="gallery-grid">';
                foreach ($images as $img) {
                    echo '<div><img src="' . htmlspecialchars($img) . '" class="gallery-img"></div>';
                }
                echo '</div>';
            }
            break;
        case 'document':
            $doc = json_decode($block['content'], true);
            if ($doc && isset($doc['type']) && $doc['type'] == 'upload') {
                $ext = strtolower(pathinfo($doc['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    echo '<img src="' . htmlspecialchars($doc['path']) . '" class="img-fluid rounded">';
                } elseif ($ext == 'pdf') {
                    echo '<iframe src="' . htmlspecialchars($doc['path']) . '" style="width:100%; height:500px; border:none;"></iframe>';
                } else {
                    echo '<div class="text-center p-4 border rounded bg-light">';
                    echo '<i class="fas fa-file-alt fa-3x text-primary mb-2"></i>';
                    echo '<p><strong>' . htmlspecialchars($doc['name']) . '</strong></p>';
                    echo '<a href="' . htmlspecialchars($doc['path']) . '" class="btn btn-primary" download><i class="fas fa-download"></i> Download</a>';
                    echo '</div>';
                }
            }
            break;
        case 'drive_file':
            echo '<div class="text-center p-4 border rounded bg-light">';
            echo '<i class="fab fa-google-drive fa-3x text-primary mb-2"></i>';
            echo '<p><strong>' . htmlspecialchars($settings['file_name'] ?? 'Google Drive File') . '</strong></p>';
            echo '<a href="' . htmlspecialchars($settings['drive_link']) . '" class="btn btn-primary" target="_blank"><i class="fab fa-google-drive"></i> Open in Google Drive</a>';
            echo '</div>';
            break;
        case 'embed':
            echo '<div>' . $block['content'] . '</div>';
            break;
        case 'divider':
            echo '<hr class="my-4">';
            break;
        case 'spacer':
            echo '<div style="height: 30px;"></div>';
            break;
    }
}
?>