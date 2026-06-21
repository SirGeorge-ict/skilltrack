<?php
session_start();
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

if (isset($_POST['course_id']) && !empty($_POST['course_id'])) {
    $course_id = $_POST['course_id'];
    
    $stmt = $pdo->prepare("
        SELECT u.id, u.unit_code, u.unit_name, u.unit_description, 
               m.module_number, m.module_name,
               c.course_name
        FROM units u
        JOIN modules m ON u.module_id = m.id
        JOIN courses c ON m.course_id = c.id
        WHERE c.id = ? AND u.is_active = 1
        ORDER BY m.module_number, u.unit_code
    ");
    $stmt->execute([$course_id]);
    $units = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($units);
} else {
    echo json_encode([]);
}
?>