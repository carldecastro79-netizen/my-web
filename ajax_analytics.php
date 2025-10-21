<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    
    // Get students data
    $students = $pdo->query("SELECT * FROM students ORDER BY created_at DESC")->fetchAll();
    
    // Get analytics data using SQL subqueries
    $analytics = [];
    
    // Check if we have any data before running analytics queries
    $hasData = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn() > 0;
    
    if ($hasData) {
        // Top performing students (GPA ranking)
        $analytics['top_students'] = $pdo->query("
            SELECT 
                s.id,
                s.student_id,
                CONCAT(s.first_name, ' ', s.last_name) as full_name,
                ROUND(AVG((g.score / g.max_score) * 100), 2) as avg_percentage,
                COUNT(DISTINCT e.course_id) as courses_taken
            FROM students s
            JOIN enrollments e ON s.id = e.student_id
            JOIN grades g ON e.id = g.enrollment_id
            WHERE s.status = 'active'
            GROUP BY s.id, s.student_id, s.first_name, s.last_name
            HAVING courses_taken >= 2
            ORDER BY avg_percentage DESC
            LIMIT 5
        ")->fetchAll();

        // Course enrollment statistics
        $analytics['course_stats'] = $pdo->query("
            SELECT 
                c.course_name,
                c.course_code,
                COUNT(e.id) as enrollment_count,
                ROUND(AVG((g.score / g.max_score) * 100), 2) as avg_grade
            FROM courses c
            LEFT JOIN enrollments e ON c.id = e.course_id
            LEFT JOIN grades g ON e.id = g.enrollment_id
            GROUP BY c.id, c.course_name, c.course_code
            ORDER BY enrollment_count DESC
        ")->fetchAll();

        // Student performance by age group
        $analytics['age_performance'] = $pdo->query("
            SELECT 
                CASE 
                    WHEN YEAR(CURDATE()) - YEAR(s.date_of_birth) < 20 THEN 'Under 20'
                    WHEN YEAR(CURDATE()) - YEAR(s.date_of_birth) BETWEEN 20 AND 22 THEN '20-22'
                    WHEN YEAR(CURDATE()) - YEAR(s.date_of_birth) > 22 THEN 'Over 22'
                END as age_group,
                COUNT(DISTINCT s.id) as student_count,
                ROUND(AVG((g.score / g.max_score) * 100), 2) as avg_performance
            FROM students s
            JOIN enrollments e ON s.id = e.student_id
            JOIN grades g ON e.id = g.enrollment_id
            WHERE s.status = 'active'
            GROUP BY age_group
            ORDER BY avg_performance DESC
        ")->fetchAll();

        // Recent enrollments
        $analytics['recent_enrollments'] = $pdo->query("
            SELECT 
                s.student_id,
                CONCAT(s.first_name, ' ', s.last_name) as student_name,
                c.course_name,
                e.enrollment_date
            FROM enrollments e
            JOIN students s ON e.student_id = s.id
            JOIN courses c ON e.course_id = c.id
            ORDER BY e.enrollment_date DESC
            LIMIT 10
        ")->fetchAll();
    } else {
        // Initialize empty arrays if no data
        $analytics['top_students'] = [];
        $analytics['course_stats'] = [];
        $analytics['age_performance'] = [];
        $analytics['recent_enrollments'] = [];
    }

    // Overall statistics
    $stats = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM students WHERE status = 'active') as active_students,
            (SELECT COUNT(*) FROM courses) as total_courses,
            (SELECT COUNT(*) FROM enrollments WHERE status = 'enrolled') as active_enrollments,
            (SELECT ROUND(AVG((score / max_score) * 100), 2) FROM grades) as overall_avg_grade
    ")->fetch();

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'analytics' => $analytics,
        'students' => $students,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
