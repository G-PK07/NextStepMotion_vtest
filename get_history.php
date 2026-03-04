<?php
include 'db.php';
session_start();

header('Content-Type: application/json');

if (isset($_SESSION['username'])) {
    $user = mysqli_real_escape_string($conn, $_SESSION['username']);
    
    // ดึง 20 รายการล่าสุด
    $sql = "SELECT * FROM workout_history WHERE username = '$user' ORDER BY workout_date DESC LIMIT 20";
    $result = mysqli_query($conn, $sql);
    
    $history = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // แปลงวันที่เป็นรูปแบบไทย (เช่น 12/02/2569 14:30)
        $phpDate = strtotime($row['workout_date']);
        $dateStr = date('d/m/', $phpDate) . (date('Y', $phpDate) + 543) . date(' H:i', $phpDate);
        
        $history[] = [
            'mode' => $row['mode'],
            'courseInfo' => $row['course_info'],
            'score' => $row['score'],
            'date' => $dateStr
        ];
    }
    echo json_encode($history);
} else {
    echo json_encode([]);
}
?>