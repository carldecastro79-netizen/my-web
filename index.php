<?php
require_once 'config.php';

// Check if database is set up, if not redirect to setup
if (!checkDatabaseSetup()) {
    header('Location: setup.php');
    exit();
}

// Handle CRUD operations
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $pdo = getDBConnection();
        
        switch ($action) {
            case 'create':
                $stmt = $pdo->prepare("INSERT INTO students (student_id, first_name, last_name, email, phone, date_of_birth) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    sanitizeInput($_POST['student_id']),
                    sanitizeInput($_POST['first_name']),
                    sanitizeInput($_POST['last_name']),
                    sanitizeInput($_POST['email']),
                    sanitizeInput($_POST['phone']),
                    $_POST['date_of_birth']
                ]);
                $message = "Student created successfully!";
                $messageType = "success";
                break;
                
            case 'update':
                $stmt = $pdo->prepare("UPDATE students SET student_id=?, first_name=?, last_name=?, email=?, phone=?, date_of_birth=? WHERE id=?");
                $stmt->execute([
                    sanitizeInput($_POST['student_id']),
                    sanitizeInput($_POST['first_name']),
                    sanitizeInput($_POST['last_name']),
                    sanitizeInput($_POST['email']),
                    sanitizeInput($_POST['phone']),
                    $_POST['date_of_birth'],
                    $_POST['id']
                ]);
                $message = "Student updated successfully!";
                $messageType = "success";
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $message = "Student deleted successfully!";
                $messageType = "success";
                break;
        }
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get students data
$pdo = getDBConnection();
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            color: white;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 300;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .section h2 {
            color: #333;
            margin-bottom: 20px;
            font-weight: 400;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
        }

        .btn-success {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th,
        .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .insight-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            transition: all 0.3s ease;
        }

        .insight-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease-out;
        }

        .insight-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .insight-card.has-data {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left-color: #2ecc71;
        }

        .insight-card.no-data {
            background: linear-gradient(135deg, #f8f9fa 0%, #fff3cd 100%);
            border-left-color: #f39c12;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card {
            transition: all 0.3s ease;
            animation: slideInDown 0.6s ease-out;
        }

        .stat-card:hover {
            transform: translateY(-5px) scale(1.02);
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .live-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #2ecc71;
            border-radius: 50%;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .refresh-btn {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            margin-left: 10px;
        }

        .refresh-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        .data-count {
            background: #667eea;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: bold;
            margin-left: 8px;
        }

        .trend-up {
            color: #2ecc71;
        }

        .trend-down {
            color: #e74c3c;
        }

        .trend-neutral {
            color: #95a5a6;
        }

        .insight-card h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .insight-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .insight-item:last-child {
            border-bottom: none;
        }

        .rank {
            background: #667eea;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .table {
                font-size: 0.9rem;
            }
            
            .table th,
            .table td {
                padding: 10px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Student Management System</h1>
            <p>Comprehensive student data management with advanced analytics</p>
            <div style="margin-top: 20px;">
                <a href="demo.php" class="btn" style="background: rgba(255,255,255,0.2); border: 2px solid white;">📖 View CRUD Demo</a>
                <a href="clear_data.php" class="btn" style="background: rgba(231,76,60,0.8); border: 2px solid white;">🗑️ Clear Data</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Dashboard Statistics -->
        <div class="dashboard">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['active_students']; ?></div>
                <div class="stat-label">Active Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_courses']; ?></div>
                <div class="stat-label">Total Courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['active_enrollments']; ?></div>
                <div class="stat-label">Active Enrollments</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['overall_avg_grade']; ?>%</div>
                <div class="stat-label">Average Grade</div>
            </div>
        </div>

        <!-- Analytics Section -->
        <div class="section">
            <h2>
                <span class="live-indicator"></span>📊 Dynamic Analytics & Insights
                <button class="refresh-btn" onclick="refreshAnalytics()">🔄 Refresh</button>
            </h2>
            <div class="insight-grid" id="analyticsGrid">
                <div class="insight-card <?php echo empty($analytics['top_students']) ? 'no-data' : 'has-data'; ?>" id="topStudentsCard">
                    <h3>🏆 Top Performing Students 
                        <span class="data-count"><?php echo count($analytics['top_students']); ?></span>
                    </h3>
                    <?php if (empty($analytics['top_students'])): ?>
                        <div class="insight-item">
                            <div style="text-align: center; color: #666; padding: 20px;">
                                <p>No performance data available yet.</p>
                                <small>Add students, courses, and grades to see rankings.</small>
                                <div style="margin-top: 15px;">
                                    <button class="btn btn-success" onclick="openModal('createModal')" style="font-size: 0.8rem; padding: 8px 16px;">
                                        + Add Student
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($analytics['top_students'] as $index => $student): ?>
                            <div class="insight-item" style="animation: slideInLeft 0.5s ease-out <?php echo $index * 0.1; ?>s both;">
                                <div>
                                    <span class="rank">#<?php echo $index + 1; ?></span>
                                    <strong><?php echo $student['full_name']; ?></strong>
                                    <br><small><?php echo $student['student_id']; ?></small>
                                </div>
                                <div style="text-align: right;">
                                    <strong class="trend-up"><?php echo $student['avg_percentage']; ?>%</strong>
                                    <br><small><?php echo $student['courses_taken']; ?> courses</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="insight-card <?php echo empty($analytics['course_stats']) ? 'no-data' : 'has-data'; ?>" id="courseStatsCard">
                    <h3>📚 Course Enrollment Statistics 
                        <span class="data-count"><?php echo count($analytics['course_stats']); ?></span>
                    </h3>
                    <?php if (empty($analytics['course_stats'])): ?>
                        <div class="insight-item">
                            <div style="text-align: center; color: #666; padding: 20px;">
                                <p>No course data available yet.</p>
                                <small>Add courses and enrollments to see statistics.</small>
                                <div style="margin-top: 15px;">
                                    <button class="btn btn-warning" onclick="alert('Course management coming soon!')" style="font-size: 0.8rem; padding: 8px 16px;">
                                        + Add Course
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($analytics['course_stats'] as $index => $course): ?>
                            <div class="insight-item" style="animation: slideInRight 0.5s ease-out <?php echo $index * 0.1; ?>s both;">
                                <div>
                                    <strong><?php echo $course['course_name']; ?></strong>
                                    <br><small><?php echo $course['course_code']; ?></small>
                                </div>
                                <div style="text-align: right;">
                                    <strong class="trend-up"><?php echo $course['enrollment_count']; ?> students</strong>
                                    <br><small>Avg: <?php echo $course['avg_grade'] ?? 'N/A'; ?>%</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="insight-card <?php echo empty($analytics['age_performance']) ? 'no-data' : 'has-data'; ?>" id="agePerformanceCard">
                    <h3>👥 Performance by Age Group 
                        <span class="data-count"><?php echo count($analytics['age_performance']); ?></span>
                    </h3>
                    <?php if (empty($analytics['age_performance'])): ?>
                        <div class="insight-item">
                            <div style="text-align: center; color: #666; padding: 20px;">
                                <p>No age group data available yet.</p>
                                <small>Add students with grades to see age analysis.</small>
                                <div style="margin-top: 15px;">
                                    <button class="btn btn-success" onclick="openModal('createModal')" style="font-size: 0.8rem; padding: 8px 16px;">
                                        + Add Student
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($analytics['age_performance'] as $index => $ageGroup): ?>
                            <div class="insight-item" style="animation: slideInUp 0.5s ease-out <?php echo $index * 0.1; ?>s both;">
                                <div>
                                    <strong><?php echo $ageGroup['age_group']; ?></strong>
                                    <br><small><?php echo $ageGroup['student_count']; ?> students</small>
                                </div>
                                <div style="text-align: right;">
                                    <strong class="trend-up"><?php echo $ageGroup['avg_performance']; ?>%</strong>
                                    <br><small>average</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="insight-card <?php echo empty($analytics['recent_enrollments']) ? 'no-data' : 'has-data'; ?>" id="recentEnrollmentsCard">
                    <h3>🆕 Recent Enrollments 
                        <span class="data-count"><?php echo count($analytics['recent_enrollments']); ?></span>
                    </h3>
                    <?php if (empty($analytics['recent_enrollments'])): ?>
                        <div class="insight-item">
                            <div style="text-align: center; color: #666; padding: 20px;">
                                <p>No enrollments yet.</p>
                                <small>Enroll students in courses to see recent activity.</small>
                                <div style="margin-top: 15px;">
                                    <button class="btn btn-warning" onclick="alert('Enrollment management coming soon!')" style="font-size: 0.8rem; padding: 8px 16px;">
                                        + Enroll Student
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($analytics['recent_enrollments'] as $index => $enrollment): ?>
                            <div class="insight-item" style="animation: slideInDown 0.5s ease-out <?php echo $index * 0.1; ?>s both;">
                                <div>
                                    <strong><?php echo $enrollment['student_name']; ?></strong>
                                    <br><small><?php echo $enrollment['course_name']; ?></small>
                                </div>
                                <div style="text-align: right;">
                                    <small class="trend-neutral"><?php echo formatDate($enrollment['enrollment_date']); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Students Management Section -->
        <div class="section">
            <h2>👨‍🎓 Student Management</h2>
            <?php if (empty($students)): ?>
                <div class="alert alert-info" style="margin-bottom: 20px;">
                    <strong>🎯 Getting Started:</strong> Your database is empty! Click "Add New Student" below to add your first student, or visit the <a href="demo.php" style="color: #667eea;">CRUD Demo page</a> to learn how to use all features.
                </div>
            <?php endif; ?>
            <button class="btn btn-success" onclick="openModal('createModal')">+ Add New Student</button>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Date of Birth</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo $student['student_id']; ?></td>
                            <td><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></td>
                            <td><?php echo $student['email']; ?></td>
                            <td><?php echo $student['phone']; ?></td>
                            <td><?php echo formatDate($student['date_of_birth']); ?></td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; 
                                    background: <?php echo $student['status'] === 'active' ? '#d4edda' : '#f8d7da'; ?>; 
                                    color: <?php echo $student['status'] === 'active' ? '#155724' : '#721c24'; ?>;">
                                    <?php echo ucfirst($student['status']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn" onclick="editStudent(<?php echo htmlspecialchars(json_encode($student)); ?>)">Edit</button>
                                <button class="btn btn-danger" onclick="deleteStudent(<?php echo $student['id']; ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Student Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('createModal')">&times;</span>
            <h2>Add New Student</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-row">
                    <div class="form-group">
                        <label>Student ID</label>
                        <input type="text" name="student_id" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="date_of_birth" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-success">Create Student</button>
            </form>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editModal')">&times;</span>
            <h2>Edit Student</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Student ID</label>
                        <input type="text" name="student_id" id="edit_student_id" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="date_of_birth" id="edit_date_of_birth" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-success">Update Student</button>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            <h2>Confirm Delete</h2>
            <p>Are you sure you want to delete this student? This action cannot be undone.</p>
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <button type="submit" class="btn btn-danger">Delete</button>
                <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function editStudent(student) {
            document.getElementById('edit_id').value = student.id;
            document.getElementById('edit_student_id').value = student.student_id;
            document.getElementById('edit_first_name').value = student.first_name;
            document.getElementById('edit_last_name').value = student.last_name;
            document.getElementById('edit_email').value = student.email;
            document.getElementById('edit_phone').value = student.phone;
            document.getElementById('edit_date_of_birth').value = student.date_of_birth;
            openModal('editModal');
        }

        function deleteStudent(id) {
            document.getElementById('delete_id').value = id;
            openModal('deleteModal');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }

        // Refresh analytics function with AJAX
        function refreshAnalytics() {
            const refreshBtn = document.querySelector('.refresh-btn');
            refreshBtn.innerHTML = '⏳ Refreshing...';
            refreshBtn.disabled = true;
            
            // Add loading animation to cards
            const cards = document.querySelectorAll('.insight-card');
            cards.forEach(card => {
                card.style.opacity = '0.7';
                card.style.transform = 'scale(0.98)';
            });
            
            // Fetch updated data via AJAX
            fetch('ajax_analytics.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateDashboard(data);
                        showNotification('Analytics updated successfully!', 'success');
                    } else {
                        showNotification('Error updating analytics: ' + data.error, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error updating analytics', 'error');
                })
                .finally(() => {
                    refreshBtn.innerHTML = '🔄 Refresh';
                    refreshBtn.disabled = false;
                    
                    // Remove loading animation
                    cards.forEach(card => {
                        card.style.opacity = '1';
                        card.style.transform = 'scale(1)';
                    });
                });
        }

        // Update dashboard with new data
        function updateDashboard(data) {
            // Update statistics
            document.querySelector('.stat-card:nth-child(1) .stat-number').textContent = data.stats.active_students;
            document.querySelector('.stat-card:nth-child(2) .stat-number').textContent = data.stats.total_courses;
            document.querySelector('.stat-card:nth-child(3) .stat-number').textContent = data.stats.active_enrollments;
            document.querySelector('.stat-card:nth-child(4) .stat-number').textContent = data.stats.overall_avg_grade + '%';
            
            // Update analytics cards
            updateAnalyticsCard('topStudentsCard', data.analytics.top_students, 'top_students');
            updateAnalyticsCard('courseStatsCard', data.analytics.course_stats, 'course_stats');
            updateAnalyticsCard('agePerformanceCard', data.analytics.age_performance, 'age_performance');
            updateAnalyticsCard('recentEnrollmentsCard', data.analytics.recent_enrollments, 'recent_enrollments');
            
            // Update students table
            updateStudentsTable(data.students);
        }

        // Update individual analytics card
        function updateAnalyticsCard(cardId, data, type) {
            const card = document.getElementById(cardId);
            const dataCount = card.querySelector('.data-count');
            dataCount.textContent = data.length;
            
            // Update card class based on data availability
            card.className = `insight-card ${data.length > 0 ? 'has-data' : 'no-data'}`;
            
            // Update content based on type
            const contentArea = card.querySelector('.insight-item');
            if (data.length === 0) {
                contentArea.innerHTML = getEmptyStateHTML(type);
            } else {
                contentArea.innerHTML = getDataHTML(data, type);
            }
        }

        // Get HTML for empty state
        function getEmptyStateHTML(type) {
            const emptyStates = {
                'top_students': `
                    <div style="text-align: center; color: #666; padding: 20px;">
                        <p>No performance data available yet.</p>
                        <small>Add students, courses, and grades to see rankings.</small>
                        <div style="margin-top: 15px;">
                            <button class="btn btn-success" onclick="openModal('createModal')" style="font-size: 0.8rem; padding: 8px 16px;">
                                + Add Student
                            </button>
                        </div>
                    </div>
                `,
                'course_stats': `
                    <div style="text-align: center; color: #666; padding: 20px;">
                        <p>No course data available yet.</p>
                        <small>Add courses and enrollments to see statistics.</small>
                        <div style="margin-top: 15px;">
                            <button class="btn btn-warning" onclick="alert('Course management coming soon!')" style="font-size: 0.8rem; padding: 8px 16px;">
                                + Add Course
                            </button>
                        </div>
                    </div>
                `,
                'age_performance': `
                    <div style="text-align: center; color: #666; padding: 20px;">
                        <p>No age group data available yet.</p>
                        <small>Add students with grades to see age analysis.</small>
                        <div style="margin-top: 15px;">
                            <button class="btn btn-success" onclick="openModal('createModal')" style="font-size: 0.8rem; padding: 8px 16px;">
                                + Add Student
                            </button>
                        </div>
                    </div>
                `,
                'recent_enrollments': `
                    <div style="text-align: center; color: #666; padding: 20px;">
                        <p>No enrollments yet.</p>
                        <small>Enroll students in courses to see recent activity.</small>
                        <div style="margin-top: 15px;">
                            <button class="btn btn-warning" onclick="alert('Enrollment management coming soon!')" style="font-size: 0.8rem; padding: 8px 16px;">
                                + Enroll Student
                            </button>
                        </div>
                    </div>
                `
            };
            return emptyStates[type] || '<div>No data available</div>';
        }

        // Get HTML for data display
        function getDataHTML(data, type) {
            let html = '';
            data.forEach((item, index) => {
                const animationDelay = index * 0.1;
                switch(type) {
                    case 'top_students':
                        html += `
                            <div class="insight-item" style="animation: slideInLeft 0.5s ease-out ${animationDelay}s both;">
                                <div>
                                    <span class="rank">#${index + 1}</span>
                                    <strong>${item.full_name}</strong>
                                    <br><small>${item.student_id}</small>
                                </div>
                                <div style="text-align: right;">
                                    <strong class="trend-up">${item.avg_percentage}%</strong>
                                    <br><small>${item.courses_taken} courses</small>
                                </div>
                            </div>
                        `;
                        break;
                    case 'course_stats':
                        html += `
                            <div class="insight-item" style="animation: slideInRight 0.5s ease-out ${animationDelay}s both;">
                                <div>
                                    <strong>${item.course_name}</strong>
                                    <br><small>${item.course_code}</small>
                                </div>
                                <div style="text-align: right;">
                                    <strong class="trend-up">${item.enrollment_count} students</strong>
                                    <br><small>Avg: ${item.avg_grade || 'N/A'}%</small>
                                </div>
                            </div>
                        `;
                        break;
                    case 'age_performance':
                        html += `
                            <div class="insight-item" style="animation: slideInUp 0.5s ease-out ${animationDelay}s both;">
                                <div>
                                    <strong>${item.age_group}</strong>
                                    <br><small>${item.student_count} students</small>
                                </div>
                                <div style="text-align: right;">
                                    <strong class="trend-up">${item.avg_performance}%</strong>
                                    <br><small>average</small>
                                </div>
                            </div>
                        `;
                        break;
                    case 'recent_enrollments':
                        html += `
                            <div class="insight-item" style="animation: slideInDown 0.5s ease-out ${animationDelay}s both;">
                                <div>
                                    <strong>${item.student_name}</strong>
                                    <br><small>${item.course_name}</small>
                                </div>
                                <div style="text-align: right;">
                                    <small class="trend-neutral">${formatDate(item.enrollment_date)}</small>
                                </div>
                            </div>
                        `;
                        break;
                }
            });
            return html;
        }

        // Update students table
        function updateStudentsTable(students) {
            const tbody = document.querySelector('.table tbody');
            if (students.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 40px; color: #666;">No students found. Add your first student to get started!</td></tr>';
            } else {
                tbody.innerHTML = students.map(student => `
                    <tr>
                        <td>${student.student_id}</td>
                        <td>${student.first_name} ${student.last_name}</td>
                        <td>${student.email}</td>
                        <td>${student.phone || ''}</td>
                        <td>${formatDate(student.date_of_birth)}</td>
                        <td>
                            <span style="padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; 
                                background: ${student.status === 'active' ? '#d4edda' : '#f8d7da'}; 
                                color: ${student.status === 'active' ? '#155724' : '#721c24'};">
                                ${student.status.charAt(0).toUpperCase() + student.status.slice(1)}
                            </span>
                        </td>
                        <td>
                            <button class="btn" onclick="editStudent(${JSON.stringify(student).replace(/"/g, '&quot;')})">Edit</button>
                            <button class="btn btn-danger" onclick="deleteStudent(${student.id})">Delete</button>
                        </td>
                    </tr>
                `).join('');
            }
        }

        // Show notification
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            notification.style.minWidth = '300px';
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Format date helper
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric' 
            });
        }

        // Auto-refresh analytics every 30 seconds
        setInterval(() => {
            const liveIndicator = document.querySelector('.live-indicator');
            if (liveIndicator) {
                liveIndicator.style.animation = 'none';
                setTimeout(() => {
                    liveIndicator.style.animation = 'pulse 2s infinite';
                }, 100);
            }
            
            // Auto-refresh data silently
            fetch('ajax_analytics.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateDashboard(data);
                    }
                })
                .catch(error => {
                    console.log('Auto-refresh error:', error);
                });
        }, 30000);

        // Override form submissions to refresh analytics after CRUD operations
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    // Let the form submit normally, then refresh analytics
                    setTimeout(() => {
                        refreshAnalytics();
                    }, 1000);
                });
            });
        });

        // Add smooth animations when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Animate insight cards
            const insightCards = document.querySelectorAll('.insight-card');
            insightCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, (index + 4) * 150);
            });

            // Add hover effects to insight items
            const insightItems = document.querySelectorAll('.insight-item');
            insightItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.background = '#e9ecef';
                    this.style.transform = 'translateX(5px)';
                });
                item.addEventListener('mouseleave', function() {
                    this.style.background = '';
                    this.style.transform = 'translateX(0)';
                });
            });
        });

        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInLeft {
                from {
                    opacity: 0;
                    transform: translateX(-30px);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            
            @keyframes slideInRight {
                from {
                    opacity: 0;
                    transform: translateX(30px);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            
            @keyframes slideInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            @keyframes slideInDown {
                from {
                    opacity: 0;
                    transform: translateY(-20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .insight-item {
                transition: all 0.3s ease;
                cursor: pointer;
            }
            
            .stat-card {
                opacity: 0;
                transform: translateY(-20px);
                transition: all 0.6s ease;
            }
            
            .insight-card {
                opacity: 0;
                transform: translateY(20px);
                transition: all 0.6s ease;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
