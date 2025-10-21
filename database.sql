-- Student Management System Database Schema
CREATE DATABASE IF NOT EXISTS student_management;
USE student_management;

-- Students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    date_of_birth DATE,
    enrollment_date DATE DEFAULT (CURRENT_DATE),
    status ENUM('active', 'inactive', 'graduated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Courses table
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    credits INT NOT NULL,
    instructor VARCHAR(100),
    semester VARCHAR(20),
    academic_year VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Enrollments table
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    enrollment_date DATE DEFAULT (CURRENT_DATE),
    status ENUM('enrolled', 'dropped', 'completed') DEFAULT 'enrolled',
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (student_id, course_id)
);

-- Grades table
CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    assignment_type ENUM('quiz', 'midterm', 'final', 'project', 'homework') NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    max_score DECIMAL(5,2) NOT NULL,
    grade_date DATE DEFAULT (CURRENT_DATE),
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO students (student_id, first_name, last_name, email, phone, date_of_birth) VALUES
('STU001', 'John', 'Doe', 'john.doe@email.com', '555-0101', '2000-05-15'),
('STU002', 'Jane', 'Smith', 'jane.smith@email.com', '555-0102', '1999-08-22'),
('STU003', 'Mike', 'Johnson', 'mike.johnson@email.com', '555-0103', '2001-03-10'),
('STU004', 'Sarah', 'Wilson', 'sarah.wilson@email.com', '555-0104', '2000-11-18'),
('STU005', 'David', 'Brown', 'david.brown@email.com', '555-0105', '1999-12-05');

INSERT INTO courses (course_code, course_name, credits, instructor, semester, academic_year) VALUES
('CS101', 'Introduction to Computer Science', 3, 'Dr. Alice Johnson', 'Fall', '2024'),
('MATH201', 'Calculus II', 4, 'Prof. Bob Smith', 'Fall', '2024'),
('ENG101', 'English Composition', 3, 'Dr. Carol Davis', 'Fall', '2024'),
('PHYS101', 'Physics I', 4, 'Prof. David Wilson', 'Fall', '2024'),
('CS201', 'Data Structures', 3, 'Dr. Alice Johnson', 'Spring', '2024');

INSERT INTO enrollments (student_id, course_id) VALUES
(1, 1), (1, 2), (1, 3),
(2, 1), (2, 4), (2, 5),
(3, 2), (3, 3), (3, 4),
(4, 1), (4, 2), (4, 5),
(5, 3), (5, 4), (5, 5);

INSERT INTO grades (enrollment_id, assignment_type, score, max_score) VALUES
-- John Doe's grades
(1, 'quiz', 85, 100), (1, 'midterm', 78, 100), (1, 'final', 82, 100),
(2, 'quiz', 92, 100), (2, 'midterm', 88, 100), (2, 'final', 90, 100),
(3, 'quiz', 75, 100), (3, 'midterm', 80, 100), (3, 'final', 77, 100),
-- Jane Smith's grades
(4, 'quiz', 90, 100), (4, 'midterm', 85, 100), (4, 'final', 88, 100),
(5, 'quiz', 88, 100), (5, 'midterm', 92, 100), (5, 'final', 89, 100),
(6, 'quiz', 95, 100), (6, 'midterm', 90, 100), (6, 'final', 93, 100),
-- Mike Johnson's grades
(7, 'quiz', 70, 100), (7, 'midterm', 75, 100), (7, 'final', 72, 100),
(8, 'quiz', 82, 100), (8, 'midterm', 78, 100), (8, 'final', 80, 100),
(9, 'quiz', 85, 100), (9, 'midterm', 88, 100), (9, 'final', 86, 100),
-- Sarah Wilson's grades
(10, 'quiz', 88, 100), (10, 'midterm', 85, 100), (10, 'final', 87, 100),
(11, 'quiz', 92, 100), (11, 'midterm', 90, 100), (11, 'final', 91, 100),
(12, 'quiz', 90, 100), (12, 'midterm', 88, 100), (12, 'final', 89, 100),
-- David Brown's grades
(13, 'quiz', 80, 100), (13, 'midterm', 82, 100), (13, 'final', 81, 100),
(14, 'quiz', 85, 100), (14, 'midterm', 87, 100), (14, 'final', 86, 100),
(15, 'quiz', 88, 100), (15, 'midterm', 90, 100), (15, 'final', 89, 100);
