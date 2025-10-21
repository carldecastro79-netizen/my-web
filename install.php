<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management System - Setup</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            color: white;
        }
        .setup-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            color: #333;
        }
        .setup-container h1 {
            color: #667eea;
            margin-bottom: 20px;
        }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
            transition: transform 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .status {
            margin: 20px 0;
            padding: 15px;
            border-radius: 8px;
            background: #f8f9fa;
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1>🎓 Student Management System</h1>
        <p>Welcome! Let's set up your database and get started.</p>
        
        <div class="status">
            <h3>Setup Required</h3>
            <p>The database needs to be initialized with tables and sample data.</p>
        </div>
        
        <a href="setup.php" class="btn">🚀 Run Database Setup</a>
        <a href="index.php" class="btn">📊 Go to Dashboard</a>
        
        <div style="margin-top: 30px; font-size: 0.9rem; color: #666;">
            <p><strong>What will be created:</strong></p>
            <ul style="text-align: left; margin: 10px 0;">
                <li>Database: student_management</li>
                <li>Tables: students, courses, enrollments, grades</li>
                <li>Sample data for testing</li>
            </ul>
        </div>
    </div>
</body>
</html>
