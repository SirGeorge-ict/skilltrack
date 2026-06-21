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

// Create notifications table if it doesn't exist
$pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'danger', 'assessment', 'comment', 'grade') DEFAULT 'info',
    link VARCHAR(500),
    is_read BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Mark notification as read
if (isset($_GET['read'])) {
    $notif_id = (int)$_GET['read'];
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $user_id]);
    // Redirect to the link if provided
    $stmt = $pdo->prepare("SELECT link FROM notifications WHERE id = ?");
    $stmt->execute([$notif_id]);
    $link = $stmt->fetchColumn();
    if ($link) {
        header("Location: " . $link);
        exit();
    }
    header("Location: notifications.php");
    exit();
}

// Mark all as read
if (isset($_GET['read_all'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header("Location: notifications.php");
    exit();
}

// Delete notification
if (isset($_GET['delete'])) {
    $notif_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $user_id]);
    header("Location: notifications.php");
    exit();
}

// Delete all read notifications
if (isset($_GET['delete_read'])) {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = 1");
    $stmt->execute([$user_id]);
    header("Location: notifications.php");
    exit();
}

// Get all notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$unread_count = 0;
foreach ($notifications as $n) {
    if (!$n['is_read']) $unread_count++;
}

// Get notification statistics
$stats = [];
$stats['total'] = count($notifications);
$stats['unread'] = $unread_count;
$stats['read'] = $stats['total'] - $stats['unread'];

// Sample notification types for different events
$notification_types = [
    'assessment' => 'New Assessment',
    'grade' => 'Grade Released',
    'comment' => 'New Comment',
    'info' => 'Information',
    'success' => 'Success',
    'warning' => 'Warning',
    'danger' => 'Important'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .stat-number { font-size: 32px; font-weight: bold; }
        .notification-item { border-left: 4px solid #3498db; margin-bottom: 10px; transition: all 0.3s; }
        .notification-item:hover { background: #f8f9fa; transform: translateX(5px); }
        .notification-item.unread { background: #e3f2fd; border-left-color: #2196f3; }
        .notification-item.read { background: white; border-left-color: #95a5a6; opacity: 0.8; }
        .notification-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; }
        .notification-icon.assessment { background: #3498db; color: white; }
        .notification-icon.grade { background: #27ae60; color: white; }
        .notification-icon.comment { background: #e67e22; color: white; }
        .notification-icon.info { background: #3498db; color: white; }
        .notification-icon.success { background: #27ae60; color: white; }
        .notification-icon.warning { background: #f39c12; color: white; }
        .notification-icon.danger { background: #e74c3c; color: white; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-bell"></i> Notifications</div>
            <div>
                <?php if($stats['unread'] > 0): ?>
                    <a href="?read_all=1" class="btn btn-sm btn-success me-2" onclick="return confirm('Mark all notifications as read?')">
                        <i class="fas fa-check-double"></i> Mark All Read
                    </a>
                <?php endif; ?>
                <?php if($stats['read'] > 0): ?>
                    <a href="?delete_read=1" class="btn btn-sm btn-danger" onclick="return confirm('Delete all read notifications?')">
                        <i class="fas fa-trash"></i> Clear Read
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-bell fa-2x text-primary mb-2"></i>
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div>Total Notifications</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-envelope-open-text fa-2x text-warning mb-2"></i>
                    <div class="stat-number"><?php echo $stats['unread']; ?></div>
                    <div>Unread</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                    <div class="stat-number"><?php echo $stats['read']; ?></div>
                    <div>Read</div>
                </div>
            </div>
        </div>
        
        <!-- Notifications List -->
        <div class="content-card">
            <h4><i class="fas fa-list"></i> All Notifications</h4>
            <hr>
            
            <?php if(empty($notifications)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                    <h4>No Notifications</h4>
                    <p class="text-muted">You have no notifications at this time.</p>
                </div>
            <?php else: ?>
                <div class="notifications-list">
                    <?php foreach($notifications as $notif): ?>
                        <div class="notification-item p-3 rounded <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>">
                            <div class="d-flex align-items-start">
                                <div class="notification-icon <?php echo $notif['type']; ?> flex-shrink-0">
                                    <i class="fas <?php 
                                        switch($notif['type']) {
                                            case 'assessment': echo 'fa-file-alt'; break;
                                            case 'grade': echo 'fa-star'; break;
                                            case 'comment': echo 'fa-comment'; break;
                                            default: echo 'fa-info';
                                        }
                                    ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1">
                                                <?php if(!$notif['is_read']): ?>
                                                    <span class="badge bg-primary me-2">New</span>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($notif['title']); ?>
                                            </h6>
                                            <p class="mb-1 small"><?php echo nl2br(htmlspecialchars($notif['message'])); ?></p>
                                            <small class="text-muted">
                                                <i class="far fa-clock"></i> <?php echo date('F j, Y \a\t g:i A', strtotime($notif['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-link text-secondary" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <?php if(!$notif['is_read']): ?>
                                                    <li><a class="dropdown-item" href="?read=<?php echo $notif['id']; ?>">
                                                        <i class="fas fa-check"></i> Mark as Read
                                                    </a></li>
                                                <?php endif; ?>
                                                <li><a class="dropdown-item text-danger" href="?delete=<?php echo $notif['id']; ?>" onclick="return confirm('Delete this notification?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Notification Settings Info -->
        <div class="content-card">
            <h5><i class="fas fa-cog"></i> Notification Settings</h5>
            <hr>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> You will receive notifications for:
                <ul class="mb-0 mt-2">
                    <li>New assessments assigned to your units</li>
                    <li>When your submissions are graded</li>
                    <li>Comments on your portfolio</li>
                    <li>System announcements</li>
                </ul>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>