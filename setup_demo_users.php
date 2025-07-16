<?php
/**
 * Demo Users Setup Script for Scratch E-School
 * This script creates demo users with proper password hashing and role assignments
 */

require_once 'config/database.php';

try {
    $db = getDB();
    
    echo "<h2>Setting up Demo Users for Scratch E-School</h2>";
    echo "<hr>";
    
    // Check if users already exist
    $existingUsers = $db->fetchAll("SELECT username FROM users WHERE username IN ('admin', 'teacher', 'student', 'parent')");
    $existingUsernames = array_column($existingUsers, 'username');
    
    if (!empty($existingUsernames)) {
        echo "<p style='color: orange;'>⚠️ Some demo users already exist: " . implode(', ', $existingUsernames) . "</p>";
        echo "<p>This script will skip existing users and only create missing ones.</p>";
    }
    
    // Demo users data
    $demoUsers = [
        [
            'username' => 'admin',
            'email' => 'admin@scratcheschool.com',
            'password' => 'password123',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'phone' => '+1 (555) 123-4567',
            'role' => 'super_admin',
            'description' => 'System Administrator'
        ],
        [
            'username' => 'teacher',
            'email' => 'teacher@scratcheschool.com',
            'password' => 'password123',
            'first_name' => 'John',
            'last_name' => 'Smith',
            'phone' => '+1 (555) 234-5678',
            'role' => 'teacher',
            'description' => 'Mathematics Teacher'
        ],
        [
            'username' => 'student',
            'email' => 'student@scratcheschool.com',
            'password' => 'password123',
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'phone' => '+1 (555) 345-6789',
            'role' => 'student',
            'description' => 'Class 10A Student'
        ],
        [
            'username' => 'parent',
            'email' => 'parent@scratcheschool.com',
            'password' => 'password123',
            'first_name' => 'Michael',
            'last_name' => 'Johnson',
            'phone' => '+1 (555) 456-7890',
            'role' => 'parent',
            'description' => 'Parent of Alice Johnson'
        ]
    ];
    
    $createdUsers = [];
    $skippedUsers = [];
    
    foreach ($demoUsers as $userData) {
        $username = $userData['username'];
        
        // Check if user already exists
        if (in_array($username, $existingUsernames)) {
            $skippedUsers[] = $username;
            echo "<p style='color: orange;'>⏭️ Skipping existing user: <strong>$username</strong></p>";
            continue;
        }
        
        try {
            // Start transaction
            $db->getConnection()->beginTransaction();
            
            // Hash password
            $passwordHash = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $db->query("
                INSERT INTO users (username, email, password_hash, first_name, last_name, phone, is_active)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ", [
                $userData['username'],
                $userData['email'],
                $passwordHash,
                $userData['first_name'],
                $userData['last_name'],
                $userData['phone']
            ]);
            
            $userId = $db->lastInsertId();
            
            // Get role ID
            $role = $db->fetch("SELECT id FROM user_roles WHERE name = ?", [$userData['role']]);
            
            if ($role) {
                // Assign role
                $db->query("
                    INSERT INTO user_role_assignments (user_id, role_id)
                    VALUES (?, ?)
                ", [$userId, $role['id']]);
                
                // Create role-specific records
                switch ($userData['role']) {
                    case 'teacher':
                        // Create teacher record
                        $db->query("
                            INSERT INTO teachers (user_id, employee_id, hire_date, qualification, specialization, is_active)
                            VALUES (?, ?, CURRENT_DATE, 'Master of Education', 'Mathematics', 1)
                        ", [$userId, 'EMP' . str_pad($userId, 4, '0', STR_PAD_LEFT)]);
                        break;
                        
                    case 'student':
                        // Create student record (requires class and session)
                        // First, let's create a default class and session if they don't exist
                        $defaultClass = $db->fetch("SELECT id FROM classes LIMIT 1");
                        $defaultSession = $db->fetch("SELECT id FROM academic_sessions LIMIT 1");
                        
                        if (!$defaultClass) {
                            $db->query("INSERT INTO classes (name, description, capacity) VALUES ('Class 10A', 'Default Demo Class', 30)");
                            $defaultClass = ['id' => $db->lastInsertId()];
                        }
                        
                        if (!$defaultSession) {
                            $db->query("INSERT INTO academic_sessions (name, start_date, end_date, is_active) VALUES ('2025/2026', '2025-09-01', '2026-06-30', 1)");
                            $defaultSession = ['id' => $db->lastInsertId()];
                        }
                        
                        $db->query("
                            INSERT INTO students (user_id, student_id, class_id, academic_session_id, enrollment_date, is_active)
                            VALUES (?, ?, ?, ?, CURRENT_DATE, 1)
                        ", [
                            $userId, 
                            'STU' . str_pad($userId, 4, '0', STR_PAD_LEFT),
                            $defaultClass['id'],
                            $defaultSession['id']
                        ]);
                        break;
                        
                    case 'parent':
                        // For parent, we'll create a relationship with the student
                        $student = $db->fetch("SELECT s.id FROM students s JOIN users u ON s.user_id = u.id WHERE u.username = 'student'");
                        if ($student) {
                            $db->query("
                                INSERT INTO parent_student_relationships (parent_user_id, student_id, relationship_type, is_primary_contact)
                                VALUES (?, ?, 'father', 1)
                            ", [$userId, $student['id']]);
                        }
                        break;
                }
                
                // Commit transaction
                $db->getConnection()->commit();
                
                $createdUsers[] = $username;
                echo "<p style='color: green;'>✅ Created user: <strong>$username</strong> ($userData[description])</p>";
                
            } else {
                throw new Exception("Role '{$userData['role']}' not found");
            }
            
        } catch (Exception $e) {
            // Rollback transaction
            $db->getConnection()->rollBack();
            echo "<p style='color: red;'>❌ Error creating user $username: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<hr>";
    
    if (!empty($createdUsers)) {
        echo "<h3 style='color: green;'>🎉 Successfully Created Users:</h3>";
        echo "<ul>";
        foreach ($createdUsers as $username) {
            echo "<li><strong>$username</strong> / password123</li>";
        }
        echo "</ul>";
    }
    
    if (!empty($skippedUsers)) {
        echo "<h3 style='color: orange;'>⏭️ Skipped Existing Users:</h3>";
        echo "<ul>";
        foreach ($skippedUsers as $username) {
            echo "<li><strong>$username</strong></li>";
        }
        echo "</ul>";
    }
    
    echo "<hr>";
    echo "<h3>📋 Demo Credentials Summary:</h3>";
    echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
    echo "<p><strong>Student:</strong> student / password123</p>";
    echo "<p><strong>Teacher:</strong> teacher / password123</p>";
    echo "<p><strong>Admin:</strong> admin / password123</p>";
    echo "<p><strong>Parent:</strong> parent / password123</p>";
    echo "</div>";
    
    echo "<hr>";
    echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Go to Login Page</a></p>";
    echo "<p><a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🏠 Go to Home Page</a></p>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Setup Failed</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>Database is properly configured</li>";
    echo "<li>All tables are created (run database.sql first)</li>";
    echo "<li>Database connection is working</li>";
    echo "</ul>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo Users Setup - Scratch E-School</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            line-height: 1.6;
        }
        h2, h3 {
            color: #333;
        }
        ul {
            padding-left: 20px;
        }
        .success {
            color: green;
        }
        .warning {
            color: orange;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
    <!-- Content is generated by PHP above -->
</body>
</html> 