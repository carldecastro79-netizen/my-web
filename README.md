# Student Management System

A minimalist, modern student management system with comprehensive CRUD operations and advanced SQL subqueries for dynamic analytics and insights.

## Features

### 🎯 Core Functionality
- **Complete CRUD Operations**: Create, Read, Update, Delete students
- **Real-time Analytics**: Dynamic insights using SQL subqueries
- **Student Rankings**: Performance-based rankings with GPA calculations
- **Course Statistics**: Enrollment analytics and grade distributions
- **Age Group Analysis**: Performance insights by demographic groups
- **Recent Activity**: Latest enrollments and updates

### 📊 Advanced Analytics (SQL Subqueries)
- **Top Performing Students**: Ranked by average percentage across courses
- **Course Enrollment Statistics**: Popular courses with average grades
- **Performance by Age Group**: Demographic performance analysis
- **Recent Enrollments**: Latest student course registrations
- **Overall Statistics**: System-wide metrics and KPIs

### 🎨 Design Features
- **Minimalist UI**: Clean, modern interface with gradient backgrounds
- **Responsive Design**: Mobile-friendly layout
- **Interactive Elements**: Hover effects and smooth transitions
- **Modal Forms**: User-friendly CRUD operations
- **Color-coded Status**: Visual status indicators
- **Card-based Layout**: Organized information display

## Database Schema

The system uses a relational database with the following tables:

- **students**: Core student information
- **courses**: Course catalog
- **enrollments**: Student-course relationships
- **grades**: Academic performance data

## Setup Instructions

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- Web browser

### Installation

1. **Start XAMPP Services**
   - Start Apache and MySQL services in XAMPP Control Panel

2. **File Placement**
   - Place all files in your XAMPP htdocs directory
   - Example: `C:\xampp\htdocs\karl123\`

3. **Automatic Database Setup**
   - Open your browser and navigate to: `http://localhost/karl123/`
   - The system will automatically detect if the database needs setup
   - If setup is required, you'll be redirected to the setup page
   - Click "Run Database Setup" to create empty database tables
   - After setup, you'll be redirected to the main dashboard
   - Start adding your own students, courses, and data through the CRUD interface

4. **Alternative Setup Methods**
   - Direct setup: `http://localhost/karl123/setup.php`
   - Manual setup: Import `database.sql` via phpMyAdmin

### Configuration

The database connection is configured in `config.php`. Default settings:
- Host: localhost
- Database: student_management
- Username: root
- Password: (empty)

Modify these settings if your MySQL configuration differs.

## SQL Subqueries Implementation

### 1. Top Performing Students
```sql
SELECT 
    s.id, s.student_id,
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
```

### 2. Course Statistics with Subquery
```sql
SELECT 
    c.course_name, c.course_code,
    COUNT(e.id) as enrollment_count,
    ROUND(AVG((g.score / g.max_score) * 100), 2) as avg_grade
FROM courses c
LEFT JOIN enrollments e ON c.id = e.course_id
LEFT JOIN grades g ON e.id = g.enrollment_id
GROUP BY c.id, c.course_name, c.course_code
ORDER BY enrollment_count DESC
```

### 3. Age Group Performance Analysis
```sql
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
```

## File Structure

```
karl123/
├── index.php          # Main application file with dashboard and CRUD operations
├── config.php         # Database configuration and helper functions
├── setup.php          # Database setup script
├── demo.php           # CRUD operations demonstration and guide
├── clear_data.php     # Utility to clear all database data
├── install.php        # Welcome/setup landing page
├── database.sql       # Database schema (for manual import)
└── README.md         # This file
```

## Usage

### Main Features
1. **View Dashboard**: See overall statistics and analytics
2. **Add Students**: Click "Add New Student" to create new records
3. **Edit Students**: Click "Edit" button to modify student information
4. **Delete Students**: Click "Delete" button to remove records
5. **View Analytics**: Scroll down to see dynamic insights and rankings

### Additional Tools
- **CRUD Demo** (`demo.php`): Comprehensive guide on how to use all features
- **Clear Data** (`clear_data.php`): Remove all existing data to start fresh
- **Database Setup** (`setup.php`): Recreate database tables if needed

## Technical Features

- **PDO Database Connection**: Secure database interactions
- **Input Sanitization**: Protection against XSS attacks
- **Responsive Grid Layout**: CSS Grid for modern layouts
- **Modal Forms**: Clean user interface for CRUD operations
- **Real-time Updates**: Immediate feedback on operations
- **Error Handling**: Comprehensive error management

## Browser Compatibility

- Chrome (recommended)
- Firefox
- Safari
- Edge

## Support

For issues or questions, please check the code comments or refer to the SQL queries for understanding the analytics implementation.
