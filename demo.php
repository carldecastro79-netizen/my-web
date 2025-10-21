<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Demo - Student Management System</title>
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
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }

        .btn-success {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }

        .demo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .demo-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }

        .demo-card h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .demo-card p {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .demo-card .btn {
            margin: 5px 5px 5px 0;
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

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .step-number {
            background: #667eea;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎓 CRUD Operations Demo</h1>
            <p>Learn how to Create, Read, Update, and Delete student data</p>
        </div>

        <div class="section">
            <h2>📋 Quick Actions</h2>
            <div class="demo-grid">
                <div class="demo-card">
                    <h3>🗑️ Clear All Data</h3>
                    <p>Remove all existing students, courses, and data to start fresh.</p>
                    <a href="clear_data.php" class="btn btn-danger">Clear Database</a>
                </div>
                <div class="demo-card">
                    <h3>📊 View Dashboard</h3>
                    <p>Go to the main dashboard to see analytics and manage students.</p>
                    <a href="index.php" class="btn">Go to Dashboard</a>
                </div>
                <div class="demo-card">
                    <h3>🔧 Setup Database</h3>
                    <p>Recreate database tables if needed.</p>
                    <a href="setup.php" class="btn btn-warning">Run Setup</a>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>📝 How to Use CRUD Operations</h2>
            
            <div class="alert alert-info">
                <strong>💡 Tip:</strong> The system supports full CRUD operations. Here's how to use each feature:
            </div>

            <div class="demo-grid">
                <div class="demo-card">
                    <h3><span class="step-number">1</span>CREATE - Add New Students</h3>
                    <p><strong>How to:</strong></p>
                    <ol style="margin-left: 20px; color: #666;">
                        <li>Go to the main dashboard</li>
                        <li>Click the "Add New Student" button</li>
                        <li>Fill in the student information form</li>
                        <li>Click "Create Student" to save</li>
                    </ol>
                    <p><strong>Required fields:</strong> Student ID, First Name, Last Name, Email, Date of Birth</p>
                    <a href="index.php" class="btn btn-success">Try Adding a Student</a>
                </div>

                <div class="demo-card">
                    <h3><span class="step-number">2</span>READ - View Student Data</h3>
                    <p><strong>How to:</strong></p>
                    <ol style="margin-left: 20px; color: #666;">
                        <li>All students are displayed in the main table</li>
                        <li>View student details, status, and enrollment date</li>
                        <li>Use the dashboard analytics for insights</li>
                        <li>Data updates automatically as you add students</li>
                    </ol>
                    <p><strong>Features:</strong> Real-time analytics, performance rankings, enrollment statistics</p>
                    <a href="index.php" class="btn">View Students</a>
                </div>

                <div class="demo-card">
                    <h3><span class="step-number">3</span>UPDATE - Edit Student Information</h3>
                    <p><strong>How to:</strong></p>
                    <ol style="margin-left: 20px; color: #666;">
                        <li>Find the student in the table</li>
                        <li>Click the "Edit" button next to their name</li>
                        <li>Modify any information in the form</li>
                        <li>Click "Update Student" to save changes</li>
                    </ol>
                    <p><strong>Editable fields:</strong> All student information can be updated</p>
                    <a href="index.php" class="btn btn-warning">Edit Students</a>
                </div>

                <div class="demo-card">
                    <h3><span class="step-number">4</span>DELETE - Remove Students</h3>
                    <p><strong>How to:</strong></p>
                    <ol style="margin-left: 20px; color: #666;">
                        <li>Find the student you want to remove</li>
                        <li>Click the "Delete" button (red button)</li>
                        <li>Confirm the deletion in the popup</li>
                        <li>Student and all related data will be removed</li>
                    </ol>
                    <p><strong>Warning:</strong> This action cannot be undone!</p>
                    <a href="index.php" class="btn btn-danger">Delete Students</a>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>🎯 Sample Data for Testing</h2>
            <div class="alert alert-warning">
                <strong>🧪 Testing:</strong> Here are some sample students you can add to test the system:
            </div>
            
            <div class="demo-grid">
                <div class="demo-card">
                    <h3>Sample Student 1</h3>
                    <p><strong>Student ID:</strong> STU001<br>
                    <strong>Name:</strong> John Doe<br>
                    <strong>Email:</strong> john.doe@email.com<br>
                    <strong>Phone:</strong> 555-0101<br>
                    <strong>DOB:</strong> 2000-05-15</p>
                </div>
                
                <div class="demo-card">
                    <h3>Sample Student 2</h3>
                    <p><strong>Student ID:</strong> STU002<br>
                    <strong>Name:</strong> Jane Smith<br>
                    <strong>Email:</strong> jane.smith@email.com<br>
                    <strong>Phone:</strong> 555-0102<br>
                    <strong>DOB:</strong> 1999-08-22</p>
                </div>
                
                <div class="demo-card">
                    <h3>Sample Student 3</h3>
                    <p><strong>Student ID:</strong> STU003<br>
                    <strong>Name:</strong> Mike Johnson<br>
                    <strong>Email:</strong> mike.johnson@email.com<br>
                    <strong>Phone:</strong> 555-0103<br>
                    <strong>DOB:</strong> 2001-03-10</p>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>📊 Analytics Features</h2>
            <div class="alert alert-success">
                <strong>✨ Dynamic Analytics:</strong> The system provides real-time insights using SQL subqueries:
            </div>
            
            <div class="demo-grid">
                <div class="demo-card">
                    <h3>🏆 Performance Rankings</h3>
                    <p>Students are automatically ranked by their average performance across courses. Rankings update in real-time as you add grades.</p>
                </div>
                
                <div class="demo-card">
                    <h3>📚 Course Statistics</h3>
                    <p>View enrollment counts and average grades for each course. Statistics are calculated using complex SQL subqueries.</p>
                </div>
                
                <div class="demo-card">
                    <h3>👥 Age Group Analysis</h3>
                    <p>Performance analysis grouped by age demographics. Automatically categorizes students into age groups.</p>
                </div>
                
                <div class="demo-card">
                    <h3>🆕 Recent Activity</h3>
                    <p>Track the latest enrollments and student activities. Shows the most recent 10 enrollments.</p>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>🚀 Getting Started</h2>
            <div style="text-align: center;">
                <p style="margin-bottom: 20px; font-size: 1.1rem; color: #666;">
                    Ready to start managing students? Click below to go to the main dashboard and begin adding your data!
                </p>
                <a href="index.php" class="btn" style="font-size: 1.2rem; padding: 15px 40px;">
                    🎓 Go to Student Dashboard
                </a>
            </div>
        </div>
    </div>
</body>
</html>
