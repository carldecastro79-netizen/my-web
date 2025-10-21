<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'student_management');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        // If database doesn't exist, redirect to setup
        if ($e->getCode() == 1049) {
            header('Location: setup.php');
            exit();
        }
        die("Connection failed: " . $e->getMessage());
    }
}

// Check if database is properly set up
function checkDatabaseSetup() {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("SHOW TABLES LIKE 'students'");
        return $stmt->rowCount() > 0;
    } catch(Exception $e) {
        return false;
    }
}

// Helper function to sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Helper function to format date
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

// Helper function to calculate GPA
function calculateGPA($grades) {
    if (empty($grades)) return 0;
    
    $totalPoints = 0;
    $totalCredits = 0;
    
    foreach ($grades as $grade) {
        $percentage = ($grade['score'] / $grade['max_score']) * 100;
        $gpaPoints = 0;
        
        if ($percentage >= 90) $gpaPoints = 4.0;
        elseif ($percentage >= 80) $gpaPoints = 3.0;
        elseif ($percentage >= 70) $gpaPoints = 2.0;
        elseif ($percentage >= 60) $gpaPoints = 1.0;
        
        $totalPoints += $gpaPoints * $grade['credits'];
        $totalCredits += $grade['credits'];
    }
    
    return $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;
}
?>
