<?php
$conn = mysqli_connect("localhost", "root", "", "nextstep_db");
if (!$conn) { die("เชื่อมต่อฐานข้อมูลล้มเหลว"); }
mysqli_set_charset($conn, "utf8mb4");
?>