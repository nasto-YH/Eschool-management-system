<?php
// Include DB config
require_once __DIR__ . '/config/database.php';

// Set sample teacher_id and weekday (adjust as needed)
$teacher_id = 2; // Change to a valid teacher ID in your DB
$weekday = strtolower(date('l'));
$today = date('Y-m-d'); // Get today's date

try {
    // Connect to DB using constants
    $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Prepare and execute the query (add filter for today's date)
    $stmt = $conn->prepare('SELECT cs.*, c.name as class_name, s.name as subject_name, ts.start_time, ts.end_time FROM class_schedules cs JOIN classes c ON cs.class_id = c.id JOIN subjects s ON cs.subject_id = s.id JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND cs.schedule_date = ? ORDER BY ts.start_time');
    $stmt->execute([$teacher_id, $weekday, $today]);
    $todays_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Output the results
    echo "<pre>";
    if ($todays_schedule) {
        print_r($todays_schedule);
    } else {
        echo "No schedule found for teacher_id=$teacher_id on weekday=$weekday and date=$today.";
    }
    echo "</pre>";
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
} 