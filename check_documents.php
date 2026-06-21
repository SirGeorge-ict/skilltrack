<?php
require_once 'config/db.php';

echo "<h2>Document Debug - Check Database</h2>";

// Check if content_blocks table exists
$tables = $pdo->query("SHOW TABLES LIKE 'content_blocks'");
if ($tables->rowCount() == 0) {
    echo "<p style='color:red'>ERROR: content_blocks table does not exist!</p>";
    exit();
}

// Get all document blocks
$stmt = $pdo->query("SELECT * FROM content_blocks WHERE block_type = 'document' ORDER BY id DESC LIMIT 5");
$documents = $stmt->fetchAll();

if (empty($documents)) {
    echo "<p>No document blocks found in database.</p>";
} else {
    echo "<h3>Found " . count($documents) . " document blocks:</h3>";
    foreach($documents as $doc) {
        echo "<div style='border:1px solid #ccc; padding:10px; margin:10px 0;'>";
        echo "<strong>ID:</strong> " . $doc['id'] . "<br>";
        echo "<strong>Page ID:</strong> " . $doc['page_id'] . "<br>";
        echo "<strong>Block Type:</strong> " . $doc['block_type'] . "<br>";
        echo "<strong>Raw Content:</strong> <pre>" . htmlspecialchars($doc['content']) . "</pre>";
        
        $decoded = json_decode($doc['content'], true);
        if ($decoded) {
            echo "<strong>Decoded Content:</strong><br>";
            echo "<pre>";
            print_r($decoded);
            echo "</pre>";
            
            if (isset($decoded['path'])) {
                $full_path = __DIR__ . '/' . $decoded['path'];
                echo "<strong>File exists at:</strong> " . $full_path . "<br>";
                echo "<strong>File exists:</strong> " . (file_exists($full_path) ? 'YES' : 'NO') . "<br>";
                
                if (file_exists($full_path)) {
                    echo "<strong>File size:</strong> " . filesize($full_path) . " bytes<br>";
                    echo "<strong>File type:</strong> " . mime_content_type($full_path) . "<br>";
                    echo "<strong>Test URL:</strong> <a href='/" . $decoded['path'] . "' target='_blank'>Click to view</a><br>";
                }
            }
        }
        echo "</div>";
    }
}

// Check if uploads folder exists and has files
echo "<h3>Uploads Directory Check:</h3>";
$upload_dirs = ['uploads/documents/', 'uploads/portfolio_images/', 'uploads/profile_images/'];
foreach($upload_dirs as $dir) {
    $full_dir = __DIR__ . '/' . $dir;
    echo "<strong>$dir</strong> - " . (is_dir($full_dir) ? 'EXISTS' : 'MISSING') . "<br>";
    if (is_dir($full_dir)) {
        $files = scandir($full_dir);
        $file_count = count(array_diff($files, ['.', '..']));
        echo "Files in directory: $file_count<br>";
    }
}
?>