<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'timetabler') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';
$generation_result = null;

// Get current term
$current_term_id = $_GET['term_id'] ?? null;
if (!$current_term_id) {
    $active_term = $pdo->query("SELECT id, term_name, academic_year FROM academic_terms WHERE is_active = 1 LIMIT 1")->fetch();
    if ($active_term) $current_term_id = $active_term['id'];
}

$terms = $pdo->query("SELECT * FROM academic_terms ORDER BY academic_year DESC, term_number")->fetchAll();

// Handle generation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_timetable'])) {
    $term_id = $_POST['term_id'];
    
    // Clear existing timetable for this term
    $pdo->prepare("DELETE FROM timetable_entries WHERE term_id = ?")->execute([$term_id]);
    
    // Log generation start
    $log_stmt = $pdo->prepare("INSERT INTO generation_logs (term_id, status, generation_time, generated_by) VALUES (?, 'started', 0, ?)");
    $log_stmt->execute([$term_id, $_SESSION['user_id']]);
    $log_id = $pdo->lastInsertId();
    
    $start_time = microtime(true);
    $total_lessons = 0;
    $assigned_lessons = 0;
    $conflicts = 0;
    
    // Get all classes
    $classes = $pdo->query("SELECT * FROM school_classes WHERE is_active = 1")->fetchAll();
    
    // Get all days and periods
    $days = $pdo->query("SELECT * FROM days WHERE is_active = 1 ORDER BY day_order")->fetchAll();
    $periods = $pdo->query("SELECT * FROM periods WHERE is_active = 1 ORDER BY period_number")->fetchAll();
    
    // Get teacher-subject mapping
    $teacher_subject_map = [];
    $ts_data = $pdo->query("SELECT teacher_id, subject_id FROM teacher_subjects")->fetchAll();
    foreach($ts_data as $ts) {
        $teacher_subject_map[$ts['subject_id']][] = $ts['teacher_id'];
    }
    
    foreach($classes as $class) {
        // Get class subjects with lesson counts
        $class_subjects = $pdo->prepare("
            SELECT cs.*, s.subject_code, s.subject_name 
            FROM class_subjects cs
            JOIN subjects s ON cs.subject_id = s.id
            WHERE cs.class_id = ? AND cs.lessons_per_week > 0
        ");
        $class_subjects->execute([$class['id']]);
        $subjects_to_schedule = $class_subjects->fetchAll();
        
        foreach($subjects_to_schedule as $subject) {
            $lessons_needed = $subject['lessons_per_week'];
            $total_lessons += $lessons_needed;
            
            // Get available teachers for this subject
            $available_teachers = $teacher_subject_map[$subject['subject_id']] ?? [];
            
            if(empty($available_teachers)) {
                $conflicts++;
                continue;
            }
            
            $lessons_assigned = 0;
            $assigned_slots = [];
            
            // Simple scheduling algorithm
            foreach($days as $day) {
                foreach($periods as $period) {
                    if($lessons_assigned >= $lessons_needed) break 2;
                    
                    // Check if slot already taken for this class
                    $slot_taken = $pdo->prepare("SELECT id FROM timetable_entries WHERE class_id = ? AND day_id = ? AND period_id = ? AND term_id = ?");
                    $slot_taken->execute([$class['id'], $day['id'], $period['id'], $term_id]);
                    if($slot_taken->fetch()) continue;
                    
                    // Try each available teacher
                    foreach($available_teachers as $teacher_id) {
                        // Check if teacher is available at this time
                        $teacher_busy = $pdo->prepare("SELECT id FROM timetable_entries WHERE teacher_id = ? AND day_id = ? AND period_id = ? AND term_id = ?");
                        $teacher_busy->execute([$teacher_id, $day['id'], $period['id'], $term_id]);
                        if($teacher_busy->fetch()) continue;
                        
                        // Find available room
                        $rooms = $pdo->query("SELECT id FROM venues WHERE is_active = 1 LIMIT 1")->fetch();
                        $room_id = $rooms['id'] ?? null;
                        
                        if($room_id) {
                            $room_busy = $pdo->prepare("SELECT id FROM timetable_entries WHERE room_id = ? AND day_id = ? AND period_id = ? AND term_id = ?");
                            $room_busy->execute([$room_id, $day['id'], $period['id'], $term_id]);
                            if($room_busy->fetch()) continue;
                        }
                        
                        // Assign the lesson
                        $stmt = $pdo->prepare("
                            INSERT INTO timetable_entries (class_id, subject_id, teacher_id, room_id, day_id, period_id, term_id) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$class['id'], $subject['subject_id'], $teacher_id, $room_id, $day['id'], $period['id'], $term_id]);
                        $lessons_assigned++;
                        $assigned_lessons++;
                        break;
                    }
                }
            }
            
            if($lessons_assigned < $lessons_needed) {
                $conflicts++;
            }
        }
    }
    
    $generation_time = round(microtime(true) - $start_time, 2);
    
    // Update log
    $pdo->prepare("UPDATE generation_logs SET status = 'completed', total_lessons = ?, assigned_lessons = ?, conflicts = ?, generation_time = ? WHERE id = ?")
        ->execute([$total_lessons, $assigned_lessons, $conflicts, $generation_time, $log_id]);
    
    $message = "Timetable generated successfully! $assigned_lessons lessons assigned out of $total_lessons. Conflicts: $conflicts";
}

// Get generation statistics
$stats = $pdo->prepare("
    SELECT COUNT(*) as total_lessons,
           SUM(CASE WHEN te.id IS NOT NULL THEN 1 ELSE 0 END) as scheduled
    FROM class_subjects cs
    LEFT JOIN timetable_entries te ON cs.class_id = te.class_id AND cs.subject_id = te.subject_id AND te.term_id = ?
    WHERE cs.lessons_per_week > 0
");
$stats->execute([$current_term_id]);
$stats = $stats->fetch();

$total_to_schedule = $stats['total_lessons'] ?? 0;
$scheduled = $stats['scheduled'] ?? 0;
$percentage = $total_to_schedule > 0 ? round($scheduled / $total_to_schedule * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate Timetable - aSc Style</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stats-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .stats-number { font-size: 48px; font-weight: bold; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-magic"></i> Auto-Generate Timetable</div>
            <a href="timetabler_master_timetable.php" class="btn btn-info">View Timetable</a>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-number text-primary"><?php echo $total_to_schedule; ?></div>
                    <div>Total Lessons to Schedule</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-number text-success"><?php echo $scheduled; ?></div>
                    <div>Lessons Scheduled</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stats-number text-info"><?php echo $percentage; ?>%</div>
                    <div>Completion Rate</div>
                </div>
            </div>
        </div>
        
        <div class="setup-card">
            <h4><i class="fas fa-cogs"></i> Generate Timetable</h4>
            <p class="text-muted">The system will automatically schedule all lessons based on:</p>
            <ul>
                <li>✓ Lessons per week per class</li>
                <li>✓ Teacher availability</li>
                <li>✓ Room availability</li>
                <li>✓ Teacher-subject assignments</li>
            </ul>
            
            <form method="POST" class="mt-3">
                <div class="row">
                    <div class="col-md-6">
                        <label>Select Term</label>
                        <select name="term_id" class="form-select" required>
                            <?php foreach($terms as $term): ?>
                                <option value="<?php echo $term['id']; ?>" <?php echo ($current_term_id == $term['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($term['term_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>&nbsp;</label>
                        <button type="submit" name="generate_timetable" class="btn btn-success w-100" onclick="return confirm('This will replace any existing timetable for this term. Continue?')">
                            <i class="fas fa-play"></i> Start Generation
                        </button>
                    </div>
                </div>
            </form>
            
            <div class="alert alert-info mt-3">
                <i class="fas fa-info-circle"></i> <strong>How it works:</strong> The algorithm processes each class and subject sequentially, finding available time slots, teachers, and rooms. If conflicts arise, they are reported for manual resolution.
            </div>
        </div>
        
        <div class="setup-card">
            <h4><i class="fas fa-chart-line"></i> Generation Logs</h4>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Total Lessons</th><th>Scheduled</th><th>Conflicts</th><th>Time (s)</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $logs = $pdo->prepare("SELECT * FROM generation_logs WHERE term_id = ? ORDER BY id DESC LIMIT 10");
                        $logs->execute([$current_term_id]);
                        while($log = $logs->fetch()):
                        ?>
                        <tr>
                            <td><?php echo $log['created_at']; ?></td>
                            <td><?php echo $log['total_lessons']; ?></td>
                            <td><?php echo $log['assigned_lessons']; ?></td>
                            <td><?php echo $log['conflicts']; ?></td>
                            <td><?php echo $log['generation_time']; ?>s</div>
                            <td><span class="badge bg-<?php echo $log['status'] == 'completed' ? 'success' : 'warning'; ?>"><?php echo $log['status']; ?></span></div>
                         </div>
                        <?php endwhile; ?>
                    </tbody>
                 </div>
            </div>
        </div>
    </div>
</body>
</html>