<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clear Database - Student Management System</title>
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
        .clear-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 600px;
            color: #333;
        }
        .clear-container h1 {
            color: #e74c3c;
            margin-bottom: 20px;
        }
        .btn {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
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
        .btn-success {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .status {
            margin: 20px 0;
            padding: 20px;
            border-radius: 8px;
            background: #f8f9fa;
            border-left: 4px solid #e74c3c;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="clear-container">
        <h1>🗑️ Clear Database Data</h1>
        <p>This will remove all existing data from the database.</p>
        
        <div class="status">
            <h3>⚠️ Warning</h3>
            <p>This action will permanently delete:</p>
            <ul style="text-align: left; margin: 10px 0;">
                <li>All students</li>
                <li>All courses</li>
                <li>All enrollments</li>
                <li>All grades</li>
            </ul>
            <p><strong>This action cannot be undone!</strong></p>
        </div>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_clear'])) {
            try {
                require_once 'config.php';
                $pdo = getDBConnection();
                
                // Clear all data in correct order (respecting foreign key constraints)
                $pdo->exec("DELETE FROM grades");
                $pdo->exec("DELETE FROM enrollments");
                $pdo->exec("DELETE FROM courses");
                $pdo->exec("DELETE FROM students");
                
                echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
                echo "✅ All data has been successfully cleared!";
                echo "</div>";
                
                echo "<a href='index.php' class='btn btn-success'>Go to Dashboard</a>";
                
            } catch (Exception $e) {
                echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
                echo "❌ Error clearing data: " . $e->getMessage();
                echo "</div>";
            }
        } else {
            echo "<form method='POST'>";
            echo "<input type='hidden' name='confirm_clear' value='1'>";
            echo "<button type='submit' class='btn'>🗑️ Clear All Data</button>";
            echo "</form>";
            echo "<a href='index.php' class='btn btn-success'>Cancel - Go to Dashboard</a>";
        }
        ?>
    </div>
</body>
</html>
