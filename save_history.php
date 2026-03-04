<?php
include 'db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['username'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $mode = mysqli_real_escape_string($conn, $_POST['mode']);
    $course = mysqli_real_escape_string($conn, $_POST['courseInfo']);
    $score = intval($_POST['score']);
    
    // รับค่า rating ที่ส่งมาจากหน้า index.php
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;

    // เพิ่มคอลัมน์ rating ในคำสั่ง INSERT
    $sql = "INSERT INTO workout_history (username, mode, course_info, score, rating) 
            VALUES ('$username', '$mode', '$course', '$score', '$rating')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
}
?>