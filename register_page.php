<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - NextStepMotion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen bg-gradient-to-br from-slate-50 to-blue-50 p-6">

    <div class="bg-white p-10 rounded-[2.5rem] shadow-xl max-w-md w-full flex flex-col items-center border border-slate-100 relative overflow-hidden">
        
        <div class="mb-6 bg-emerald-100 w-24 h-24 rounded-full flex items-center justify-center shadow-inner">
            <i class="fas fa-user-plus text-5xl text-emerald-500"></i>
        </div>

        <h1 class="text-3xl font-extrabold text-slate-800 mb-2 tracking-tight">สร้างบัญชีใหม่</h1>
        <p class="text-slate-500 mb-8 text-sm">กรอกข้อมูลเพื่อเริ่มต้นใช้งาน NextStepMotion</p>

        <form action="save_user.php" method="POST" class="w-full">
            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2 ml-1">ชื่อผู้ใช้งาน</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fas fa-user text-slate-400"></i>
                    </div>
                    <input type="text" name="username" placeholder="ตั้งชื่อผู้ใช้งานของคุณ" 
                        class="w-full pl-11 pr-4 py-3.5 border border-slate-200 rounded-xl outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition bg-slate-50" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2 ml-1">รหัสผ่าน</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fas fa-lock text-slate-400"></i>
                    </div>
                    <input type="password" name="password" placeholder="ตั้งรหัสผ่านของคุณ" 
                        class="w-full pl-11 pr-4 py-3.5 border border-slate-200 rounded-xl outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition bg-slate-50" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2 ml-1">เพศ</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fas fa-venus-mars text-slate-400"></i>
                    </div>
                    <select name="gender" class="w-full pl-11 pr-4 py-3.5 border border-slate-200 rounded-xl outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition bg-slate-50 appearance-none" required>
                        <option value="" disabled selected>เลือกเพศ</option>
                        <option value="ชาย">ชาย</option>
                        <option value="หญิง">หญิง</option>
                        <option value="ไม่ระบุ">ไม่ระบุ</option>
                    </select>
                </div>
            </div>

            <div class="mb-8">
                <label class="block text-slate-700 text-sm font-bold mb-2 ml-1">ปีเกิด (พ.ศ.)</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fas fa-calendar-alt text-slate-400"></i>
                    </div>
                    <select name="birth_year" class="w-full pl-11 pr-4 py-3.5 border border-slate-200 rounded-xl outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition bg-slate-50 appearance-none" required>
                        <option value="" disabled selected>เลือกปี พ.ศ.</option>
                        <?php 
                            // แสดงปี พ.ศ. ย้อนหลัง 100 ปี
                            $currentYearBE = date("Y") + 543;
                            for($i = $currentYearBE; $i >= $currentYearBE - 100; $i--) {
                                echo "<option value='$i'>$i</option>";
                            }
                        ?>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-4 rounded-2xl shadow-lg shadow-emerald-500/30 flex items-center justify-center gap-3 transition transform hover:-translate-y-1 text-lg">
                สมัครสมาชิก <i class="fas fa-check-circle"></i>
            </button>
        </form>

        <div class="mt-8 text-center w-full">
            <p class="text-sm text-slate-500">มีบัญชีอยู่แล้ว?</p>
            <a href="index.php" class="text-emerald-600 font-bold hover:underline mt-1 inline-block">กลับไปหน้าเข้าสู่ระบบ</a>
        </div>
    </div>

</body>
</html>