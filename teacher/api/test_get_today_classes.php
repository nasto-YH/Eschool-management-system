<?php
/**
 * Test file for get_today_classes.php API
 * This file can be used to test the API functionality
 */

// Start session for testing
session_start();

// Set test teacher session (you may need to adjust these values)
$_SESSION['user_id'] = 2; // Assuming teacher user ID is 2
$_SESSION['role'] = 'teacher';

// Include the API file
require_once 'get_today_classes.php';
?> 