<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับค่าจากฟอร์มและป้องกัน SQL Injection
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = $_POST['password'];
    
    // รับค่าเพศและปีเกิดที่เพิ่มเข้ามาใหม่
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $birth_year = intval($_POST['birth_year']); // แปลงเป็นตัวเลขเพื่อความปลอดภัย
    
    // เข้ารหัสรหัสผ่าน
    $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

    // ปรับคำสั่ง SQL ให้บันทึกข้อมูล gender และ birth_year ด้วย
    $sql = "INSERT INTO users (username, password, gender, birth_year) 
            VALUES ('$user', '$hashed_password', '$gender', '$birth_year')";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ'); window.location='index.php';</script>";
    } else {
        // กรณีชื่อซ้ำหรือเกิดข้อผิดพลาดอื่น ๆ
        echo "<script>alert('ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว หรือเกิดข้อผิดพลาดในการลงทะเบียน'); window.history.back();</script>";
    }
}
?>