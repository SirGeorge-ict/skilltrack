<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'trainer' && $_SESSION['role'] != 'hod' && $_SESSION['role'] != 'admin' && $_SESSION['role'] != 'principal')) {
    header("Location: index.php");
    exit();
}

$assessment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf'; // pdf or doc

// Get assessment details - using your actual column names
$assessment = $pdo->prepare("
    SELECT a.*, u.unit_code, u.unit_name, u.unit_type, c.course_code, c.course_name
    FROM assessments a
    JOIN course_units u ON a.unit_id = u.id
    LEFT JOIN courses c ON u.course_id = c.id
    WHERE a.id = ?
");
$assessment->execute([$assessment_id]);
$assessment = $assessment->fetch();

if (!$assessment) {
    die("Assessment not found.");
}

// Get questions from the correct table
// Check if assessment_questions table exists
try {
    $questions = $pdo->prepare("SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY order_number");
    $questions->execute([$assessment_id]);
    $questions = $questions->fetchAll();
} catch (PDOException $e) {
    $questions = [];
}

// Calculate total marks
$total_marks = array_sum(array_column($questions, 'marks'));

// Set headers for download
if ($format == 'doc') {
    header('Content-Type: application/msword');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $assessment['title']) . '_' . date('Y-m-d') . '.doc"');
    header('Cache-Control: max-age=0');
} else {
    header('Content-Type: text/html');
    header('Content-Disposition: inline; filename="' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $assessment['title']) . '_' . date('Y-m-d') . '.pdf"');
}

// Generate HTML content
$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($assessment['title']) . '</title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            margin: 40px;
            line-height: 1.6;
            font-size: 12pt;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .title {
            font-size: 24pt;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .subtitle {
            font-size: 14pt;
            color: #555;
        }
        .institution {
            font-size: 16pt;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .assessment-info {
            margin: 20px 0;
            padding: 10px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            width: 100%;
        }
        .assessment-info td {
            padding: 8px;
        }
        .question {
            margin: 25px 0;
            page-break-inside: avoid;
        }
        .question-number {
            font-weight: bold;
            font-size: 14pt;
            margin-bottom: 10px;
            background: #e8e8e8;
            padding: 8px 12px;
        }
        .question-text {
            margin: 15px 0;
            padding-left: 20px;
        }
        .question-marks {
            color: #666;
            font-size: 11pt;
            margin-left: 10px;
        }
        .options {
            margin: 10px 0 10px 30px;
        }
        .option-item {
            margin: 8px 0;
        }
        .answer-space {
            margin: 20px 0;
            border-top: 1px dashed #999;
            padding-top: 10px;
        }
        .answer-lines {
            margin: 30px 0;
        }
        .answer-line {
            border-bottom: 1px dotted #ccc;
            margin: 20px 0;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10pt;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        .instructions {
            margin: 20px 0;
            padding: 15px;
            background: #f9f9f9;
            border-left: 4px solid #4CAF50;
        }
        .page-break {
            page-break-before: always;
        }
        .section-title {
            font-size: 18pt;
            font-weight: bold;
            margin: 30px 0 20px;
            background: #2c3e50;
            color: white;
            padding: 10px;
        }
        @media print {
            body { margin: 0; padding: 20px; }
            .page-break { page-break-before: always; }
        }
    </style>
</head>
<body>';

// Header
$html .= '<div class="header">
    <div class="institution">SKILLTRACK PORTFOLIO MANAGEMENT SYSTEM</div>
    <div class="title">' . htmlspecialchars($assessment['title']) . '</div>
    <div class="subtitle">Online Assessment</div>
</div>';

// Assessment Information Table
$html .= '<table class="assessment-info">
    <tr><td width="30%"><strong>Course/Unit:</strong></td><td>' . htmlspecialchars($assessment['course_code'] ?? '') . ' - ' . htmlspecialchars($assessment['unit_code']) . ' : ' . htmlspecialchars($assessment['unit_name']) . '</td></tr>
    <tr><td><strong>Assessment Type:</strong></td><td>' . ucfirst($assessment['assessment_type']) . ' / ' . ucfirst($assessment['assessment_mode']) . '</td></tr>
    <tr><td><strong>Total Marks:</strong></td><td>' . ($total_marks > 0 ? $total_marks : $assessment['max_score']) . ' marks</td></tr>
    <tr><td><strong>Passing Score:</strong></td><td>' . $assessment['passing_score'] . '%</td></tr>';

if ($assessment['due_date']) {
    $html .= '<tr><td><strong>Due Date:</strong></td><td>' . date('F d, Y', strtotime($assessment['due_date'])) . '</td></tr>';
}
$html .= '</table>';

// Instructions
if ($assessment['description']) {
    $html .= '<div class="instructions">
        <strong>📝 INSTRUCTIONS:</strong><br>' . nl2br(htmlspecialchars($assessment['description'])) . '
    </div>';
}

// Check if there are questions
if (empty($questions)) {
    $html .= '<div class="alert alert-warning">
        <strong>⚠️ No Questions Found</strong><br>
        This assessment does not have any questions added yet. Please add questions to the assessment first.
    </div>';
} else {
    // Separate questions by type for better organization
    $mc_questions = array_filter($questions, function($q) { return $q['question_type'] == 'multiple_choice'; });
    $tf_questions = array_filter($questions, function($q) { return $q['question_type'] == 'true_false'; });
    $text_questions = array_filter($questions, function($q) { return $q['question_type'] == 'text'; });
    
    // Multiple Choice Questions Section
    if (!empty($mc_questions)) {
        $html .= '<div class="section-title">SECTION A: Multiple Choice Questions</div>';
        $counter = 1;
        foreach ($mc_questions as $q) {
            $options = json_decode($q['options'], true);
            $html .= '<div class="question">
                <div class="question-number">
                    Question ' . $counter . ' 
                    <span class="question-marks">(' . $q['marks'] . ' marks)</span>
                </div>
                <div class="question-text">' . nl2br(htmlspecialchars($q['question_text'])) . '</div>
                <div class="options">';
            
            if ($options && is_array($options)) {
                $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                foreach ($options as $index => $option) {
                    $html .= '<div class="option-item">
                        <input type="radio" name="q_' . $q['id'] . '" disabled style="margin-right: 10px;"> 
                        <strong>' . $letters[$index] . '.</strong> ' . htmlspecialchars($option) . '
                    </div>';
                }
            }
            
            $html .= '</div>
                <div class="answer-space">
                    <em>Answer: _______________</em>
                </div>
            </div>';
            $counter++;
        }
    }
    
    // True/False Questions Section
    if (!empty($tf_questions)) {
        $html .= '<div class="section-title">SECTION B: True or False Questions</div>';
        foreach ($tf_questions as $q) {
            $html .= '<div class="question">
                <div class="question-number">
                    Question ' . $counter . ' 
                    <span class="question-marks">(' . $q['marks'] . ' marks)</span>
                </div>
                <div class="question-text">' . nl2br(htmlspecialchars($q['question_text'])) . '</div>
                <div class="options">
                    <div class="option-item">
                        <input type="radio" name="q_' . $q['id'] . '" disabled style="margin-right: 10px;"> 
                        <strong>True</strong>
                    </div>
                    <div class="option-item">
                        <input type="radio" name="q_' . $q['id'] . '" disabled style="margin-right: 10px;"> 
                        <strong>False</strong>
                    </div>
                </div>
                <div class="answer-space">
                    <em>Answer: _______________</em>
                </div>
            </div>';
            $counter++;
        }
    }
    
    // Text/Essay Questions Section
    if (!empty($text_questions)) {
        $html .= '<div class="page-break"></div>';
        $html .= '<div class="section-title">SECTION C: Essay / Written Answer Questions</div>';
        foreach ($text_questions as $q) {
            $html .= '<div class="question">
                <div class="question-number">
                    Question ' . $counter . ' 
                    <span class="question-marks">(' . $q['marks'] . ' marks)</span>
                </div>
                <div class="question-text">' . nl2br(htmlspecialchars($q['question_text'])) . '</div>
                <div class="answer-lines">
                    <div class="answer-line" style="height: 80px;"></div>
                    <div class="answer-line" style="height: 80px;"></div>
                    <div class="answer-line" style="height: 80px;"></div>
                </div>
            </div>';
            $counter++;
        }
    }
}

// Answer Sheet (Blank answer sheet for student responses)
$html .= '<div class="page-break"></div>';
$html .= '<div class="section-title">ANSWER SHEET</div>';
$html .= '<table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
    <thead>
        <tr>
            <th style="border: 1px solid #000; padding: 10px; background: #f0f0f0;">Question No.</th>
            <th style="border: 1px solid #000; padding: 10px; background: #f0f0f0;">Answer</th>
            <th style="border: 1px solid #000; padding: 10px; background: #f0f0f0;">Marks Obtained</th>
        </tr>
    </thead>
    <tbody>';

for ($i = 1; $i <= count($questions); $i++) {
    $html .= '<tr>
        <td style="border: 1px solid #000; padding: 15px; text-align: center;">' . $i . '</td>
        <td style="border: 1px solid #000; padding: 15px;"></td>
        <td style="border: 1px solid #000; padding: 15px; text-align: center;"></td>
    </tr>';
}

$html .= '</tbody></table>';

// Footer
$html .= '<div class="footer">
    <p>This assessment was generated by SkillTrack Portfolio Management System</p>
    <p>Generated on: ' . date('F d, Y \a\t H:i:s') . '</p>
    <p>Total Questions: ' . count($questions) . ' | Total Marks: ' . ($total_marks > 0 ? $total_marks : $assessment['max_score']) . '</p>
    <p>Good luck!</p>
</div>';

$html .= '</body></html>';

// Output based on format
if ($format == 'doc') {
    echo $html;
} else {
    // For PDF - output HTML with print optimization
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>' . htmlspecialchars($assessment['title']) . '</title>
        <style>
            @media print {
                body { margin: 0; padding: 20px; }
                .no-print { display: none; }
            }
            .print-btn {
                position: fixed;
                bottom: 20px;
                right: 20px;
                background: #3498db;
                color: white;
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
                z-index: 1000;
            }
            .print-btn:hover { background: #2980b9; }
        </style>
    </head>
    <body>
        <button class="print-btn no-print" onclick="window.print(); setTimeout(function() { window.close(); }, 1000);">
            🖨️ Print / Save as PDF
        </button>
        ' . $html . '
        <script>
            // Auto trigger print dialog after page loads
            setTimeout(function() { 
                window.print(); 
            }, 500);
        </script>
    </body>
    </html>';
}

exit();
?>