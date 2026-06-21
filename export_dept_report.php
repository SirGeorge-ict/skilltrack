<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hod') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'];
$type = $_GET['type'] ?? 'full';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="department_report_' . $department . '_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

if ($type == 'trainers') {
    // Export trainers only
    fputcsv($output, ['Trainer Name', 'Email', 'Mobile', 'Trainees Assigned', 'Assessments Created', 'Submissions Received', 'Average Score']);
    
    $trainers = $pdo->prepare("
        SELECT u.full_name, u.email, u.mobile_number,
               COUNT(DISTINCT ass.trainee_id) as trainee_count,
               COUNT(DISTINCT a.id) as assessment_count,
               COUNT(DISTINCT s.id) as submission_count,
               ROUND(AVG(s.score), 1) as avg_score
        FROM users u
        LEFT JOIN assignments ass ON ass.trainer_id = u.id
        LEFT JOIN assessments a ON a.trainer_id = u.id
        LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
        WHERE u.role = 'trainer' AND u.department = ?
        GROUP BY u.id
    ");
    $trainers->execute([$department]);
    
    while($row = $trainers->fetch()) {
        fputcsv($output, [
            $row['full_name'], $row['email'], $row['mobile_number'],
            $row['trainee_count'], $row['assessment_count'], 
            $row['submission_count'], $row['avg_score'] . '%'
        ]);
    }
    
} elseif ($type == 'trainees') {
    // Export trainees only
    fputcsv($output, ['Trainee Name', 'Admission Number', 'Email', 'Mobile', 'Assigned Trainer', 'Portfolio Pages', 'Submissions']);
    
    $trainees = $pdo->prepare("
        SELECT u.full_name, u.admission_number, u.email, u.mobile_number,
               t.full_name as trainer_name,
               COUNT(DISTINCT p.id) as portfolio_count,
               COUNT(DISTINCT s.id) as submission_count
        FROM users u
        LEFT JOIN assignments a ON a.trainee_id = u.id
        LEFT JOIN users t ON a.trainer_id = t.id
        LEFT JOIN portfolio_pages p ON p.user_id = u.id
        LEFT JOIN assessment_submissions s ON s.trainee_id = u.id
        WHERE u.role = 'trainee' AND u.department = ?
        GROUP BY u.id
    ");
    $trainees->execute([$department]);
    
    while($row = $trainees->fetch()) {
        fputcsv($output, [
            $row['full_name'], $row['admission_number'], $row['email'], 
            $row['mobile_number'], $row['trainer_name'] ?? 'Not Assigned',
            $row['portfolio_count'], $row['submission_count']
        ]);
    }
    
} elseif ($type == 'assessments') {
    // Export assessments only
    fputcsv($output, ['Assessment Title', 'Trainer', 'Type', 'Max Score', 'Submissions', 'Average Score', 'Pass Rate']);
    
    $assessments = $pdo->prepare("
        SELECT a.title, u.full_name as trainer_name, a.assessment_type, a.max_score,
               COUNT(s.id) as submission_count,
               ROUND(AVG(s.score), 1) as avg_score,
               ROUND(SUM(CASE WHEN s.score >= a.passing_score THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate
        FROM assessments a
        JOIN users u ON a.trainer_id = u.id
        LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
        WHERE u.department = ?
        GROUP BY a.id
    ");
    $assessments->execute([$department]);
    
    while($row = $assessments->fetch()) {
        fputcsv($output, [
            $row['title'], $row['trainer_name'], ucfirst($row['assessment_type']),
            $row['max_score'], $row['submission_count'], 
            $row['avg_score'] . '%', $row['pass_rate'] . '%'
        ]);
    }
    
} else {
    // Full department report
    fputcsv($output, ['DEPARTMENT REPORT - ' . strtoupper($department)]);
    fputcsv($output, ['Generated on:', date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // Summary
    fputcsv($output, ['SUMMARY STATISTICS']);
    $stats = [];
    $stats['trainers'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainer' AND department = ?");
    $stats['trainers']->execute([$department]);
    fputcsv($output, ['Total Trainers:', $stats['trainers']->fetchColumn()]);
    
    $stats['trainees'] = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'trainee' AND department = ?");
    $stats['trainees']->execute([$department]);
    fputcsv($output, ['Total Trainees:', $stats['trainees']->fetchColumn()]);
    
    $stats['assigned'] = $pdo->prepare("SELECT COUNT(*) FROM assignments a JOIN users u ON a.trainee_id = u.id WHERE u.department = ?");
    $stats['assigned']->execute([$department]);
    fputcsv($output, ['Assigned Trainees:', $stats['assigned']->fetchColumn()]);
    
    $stats['portfolios'] = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages p JOIN users u ON p.user_id = u.id WHERE u.department = ?");
    $stats['portfolios']->execute([$department]);
    fputcsv($output, ['Total Portfolio Pages:', $stats['portfolios']->fetchColumn()]);
    
    fputcsv($output, []);
    
    // Trainer Details
    fputcsv($output, ['TRAINER DETAILS']);
    fputcsv($output, ['Trainer Name', 'Email', 'Mobile', 'Trainees', 'Assessments', 'Submissions', 'Avg Score']);
    
    $trainers = $pdo->prepare("
        SELECT u.full_name, u.email, u.mobile_number,
               COUNT(DISTINCT ass.trainee_id) as trainee_count,
               COUNT(DISTINCT a.id) as assessment_count,
               COUNT(DISTINCT s.id) as submission_count,
               ROUND(AVG(s.score), 1) as avg_score
        FROM users u
        LEFT JOIN assignments ass ON ass.trainer_id = u.id
        LEFT JOIN assessments a ON a.trainer_id = u.id
        LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
        WHERE u.role = 'trainer' AND u.department = ?
        GROUP BY u.id
    ");
    $trainers->execute([$department]);
    
    while($row = $trainers->fetch()) {
        fputcsv($output, [
            $row['full_name'], $row['email'], $row['mobile_number'],
            $row['trainee_count'], $row['assessment_count'], 
            $row['submission_count'], $row['avg_score'] . '%'
        ]);
    }
    
    fputcsv($output, []);
    
    // Trainee Details
    fputcsv($output, ['TRAINEE DETAILS']);
    fputcsv($output, ['Trainee Name', 'Admission Number', 'Email', 'Mobile', 'Assigned Trainer', 'Portfolios']);
    
    $trainees = $pdo->prepare("
        SELECT u.full_name, u.admission_number, u.email, u.mobile_number,
               t.full_name as trainer_name,
               COUNT(DISTINCT p.id) as portfolio_count
        FROM users u
        LEFT JOIN assignments a ON a.trainee_id = u.id
        LEFT JOIN users t ON a.trainer_id = t.id
        LEFT JOIN portfolio_pages p ON p.user_id = u.id
        WHERE u.role = 'trainee' AND u.department = ?
        GROUP BY u.id
    ");
    $trainees->execute([$department]);
    
    while($row = $trainees->fetch()) {
        fputcsv($output, [
            $row['full_name'], $row['admission_number'], $row['email'],
            $row['mobile_number'], $row['trainer_name'] ?? 'Not Assigned', $row['portfolio_count']
        ]);
    }
}

fclose($output);
exit();
?>