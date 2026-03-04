<?php
session_start();
include 'db.php';

// ถ้าไม่ได้ล็อกอิน ให้เด้งกลับไปหน้าแรก
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$username = mysqli_real_escape_string($conn, $_SESSION['username']);

// ดึงข้อมูลประวัติการฝึกทั้งหมด เรียงตามเวลา (เก่า -> ใหม่) เพื่อพล็อตกราฟ
$sql = "SELECT * FROM workout_history WHERE username = '$username' ORDER BY workout_date ASC";
$result = mysqli_query($conn, $sql);

$dates = [];
$scores = [];
$modes = [];
$tableData = [];

while ($row = mysqli_fetch_assoc($result)) {
    // จัดรูปแบบวันที่สำหรับกราฟ (เช่น 12/02 14:30)
    $dt = strtotime($row['workout_date']);
    $dateLabel = date('d/m H:i', $dt);
    
    $dates[] = $dateLabel;
    $scores[] = $row['score'];
    $modes[] = $row['mode']; // เอาไว้แยกสีในกราฟ (ถ้าต้องการ)
    
    // เก็บข้อมูลไว้แสดงในตาราง (กลับด้าน ใหม่ -> เก่า ทีหลัง)
    $tableData[] = [
        'mode' => $row['mode'],
        'course' => $row['course_info'],
        'score' => $row['score'],
        'date' => date('d/m/Y H:i', $dt)
    ];
}

// ข้อมูลสำหรับกราฟ (แปลงเป็น JSON เพื่อส่งให้ JavaScript)
$jsonDates = json_encode($dates);
$jsonScores = json_encode($scores);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สถิติการฝึก - NextStepMotion</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; color: #1e293b; }
    </style>
</head>
<body class="flex flex-col min-h-screen">

    <nav class="bg-white shadow-sm p-4 sticky top-0 z-10">
        <div class="max-w-4xl mx-auto flex justify-between items-center">
            <div class="flex items-center gap-3">
                <a href="index.php" class="bg-slate-100 hover:bg-slate-200 text-slate-600 p-2 rounded-full transition">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="text-lg font-bold text-slate-800">สถิติการฝึกของคุณ</h1>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold">
                    <i class="fas fa-user"></i>
                </div>
                <span class="text-sm font-medium text-slate-600 hidden md:block"><?php echo $_SESSION['username']; ?></span>
            </div>
        </div>
    </nav>

    <div class="flex-1 p-6 max-w-4xl mx-auto w-full space-y-6">

        <div class="bg-white p-6 rounded-3xl shadow-md border border-slate-100">
            <h2 class="text-xl font-bold text-slate-800 mb-4 flex items-center">
                <i class="fas fa-chart-line text-blue-500 mr-2"></i> กราฟพัฒนาการคะแนน
            </h2>
            <div class="relative h-64 w-full">
                <canvas id="progressChart"></canvas>
            </div>
            <?php if (count($dates) == 0): ?>
                <p class="text-center text-slate-400 mt-10">ยังไม่มีข้อมูลการฝึก เริ่มฝึกเพื่อดูพัฒนาการ!</p>
            <?php endif; ?>
        </div>

        <div class="bg-white p-6 rounded-3xl shadow-md border border-slate-100 overflow-hidden">
            <h2 class="text-xl font-bold text-slate-800 mb-4 flex items-center">
                <i class="fas fa-list-alt text-emerald-500 mr-2"></i> ประวัติการฝึกทั้งหมด
            </h2>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-slate-400 text-sm border-b border-slate-100">
                            <th class="py-3 font-medium">วันที่ & เวลา</th>
                            <th class="py-3 font-medium">โหมด</th>
                            <th class="py-3 font-medium">รายละเอียด</th>
                            <th class="py-3 font-medium text-right">คะแนน</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php 
                        // กลับลำดับข้อมูลให้ล่าสุดอยู่บนสุด
                        $reversedData = array_reverse($tableData);
                        
                        if (count($reversedData) > 0):
                            foreach ($reversedData as $row): 
                                $modeColor = ($row['mode'] == 'stroke') ? 'text-blue-500 bg-blue-50' : 'text-emerald-500 bg-emerald-50';
                                $modeLabel = ($row['mode'] == 'stroke') ? 'Stroke' : 'Office';
                        ?>
                        <tr class="border-b border-slate-50 last:border-0 hover:bg-slate-50 transition">
                            <td class="py-4 text-slate-600"><?php echo $row['date']; ?></td>
                            <td class="py-4">
                                <span class="<?php echo $modeColor; ?> px-2 py-1 rounded-lg text-xs font-bold uppercase">
                                    <?php echo $modeLabel; ?>
                                </span>
                            </td>
                            <td class="py-4 text-slate-700"><?php echo $row['course']; ?></td>
                            <td class="py-4 text-right font-bold text-slate-800 text-lg"><?php echo $row['score']; ?></td>
                        </tr>
                        <?php endforeach; 
                        else: ?>
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-400">ยังไม่มีประวัติการฝึก</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        // รับข้อมูลจาก PHP มาใส่ตัวแปร JS
        const dates = <?php echo $jsonDates; ?>;
        const scores = <?php echo $jsonScores; ?>;

        if (dates.length > 0) {
            const ctx = document.getElementById('progressChart').getContext('2d');
            
            // สร้างกราฟ Gradient สีสวยๆ
            const gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(59, 130, 246, 0.5)'); // สีฟ้าเข้ม
            gradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)'); // สีจางหายไป

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: dates,
                    datasets: [{
                        label: 'คะแนน',
                        data: scores,
                        borderColor: '#3b82f6', // สีเส้น Blue-500
                        backgroundColor: gradient,
                        borderWidth: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#3b82f6',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.4 // ความโค้งของเส้น (0 = เส้นตรง, 0.4 = โค้งสวย)
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }, // ซ่อนชื่อ Dataset
                        tooltip: {
                            backgroundColor: '#1e293b',
                            padding: 10,
                            titleFont: { family: 'Prompt' },
                            bodyFont: { family: 'Prompt' }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { font: { family: 'Prompt' } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: 'Prompt' } }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>