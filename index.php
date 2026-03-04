<?php session_start(); ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>NextStepMotion (Hybrid System)</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/control_utils/control_utils.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/drawing_utils/drawing_utils.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/pose/pose.js" crossorigin="anonymous"></script>

    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; overscroll-behavior-y: none; height: 100dvh; color: #1e293b; overflow: hidden; }
        
        /* Layout & Video */
        #dashboard-screen { -webkit-overflow-scrolling: touch; scroll-behavior: smooth; height: 100%; overflow-y: auto; padding-bottom: 5rem; }
        #video-wrapper { position: relative; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #0f172a; overflow: hidden; }
        #input-video { display: none; }
        #output-canvas { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); border-radius: 1rem; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.5); }

        /* Grid Overlay */
        #grid-overlay { 
            position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); 
            display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: repeat(3, 1fr); 
            z-index: 10; pointer-events: none; opacity: 0; transition: opacity 0.4s ease; 
        }
        #grid-overlay.visible { opacity: 1; }
        
        .grid-cell { border: 1px solid rgba(255, 255, 255, 0.2); display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: bold; color: rgba(255, 255, 255, 0.2); position: relative; transition: all 0.3s ease; }
        .grid-cell.target { background-color: rgba(239, 68, 68, 0.15); border: 3px solid #ef4444; color: white; animation: pulse-target 1.5s infinite; }
        .grid-cell.near { border: 4px dashed #3b82f6 !important; background-color: rgba(59, 130, 246, 0.2) !important; box-shadow: inset 0 0 20px rgba(59, 130, 246, 0.4); animation: pulse-near 1s infinite; }
        .grid-cell.hovering { background-color: rgba(16, 185, 129, 0.4) !important; border: 4px solid #10b981 !important; transform: scale(0.96); box-shadow: inset 0 0 30px rgba(16, 185, 129, 0.6); }
        
        /* Animations */
        @keyframes pulse-target { 0% { box-shadow: inset 0 0 10px rgba(239, 68, 68, 0.2); } 50% { box-shadow: inset 0 0 30px rgba(239, 68, 68, 0.6); } 100% { box-shadow: inset 0 0 10px rgba(239, 68, 68, 0.2); } }
        @keyframes pulse-near { 0% { border-color: rgba(59, 130, 246, 0.5); } 50% { border-color: rgba(59, 130, 246, 1); } 100% { border-color: rgba(59, 130, 246, 0.5); } }
        @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .slide-in { animation: slideInRight 0.5s ease-out forwards; }

        /* UI Helpers */
        #office-ui { pointer-events: none; }
        #hold-progress-container { pointer-events: none; }
        .modal-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; z-index: 9999; }
        .safe-area-bottom { padding-bottom: env(safe-area-inset-bottom, 20px); }
        #video-status { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 5; text-align: center; pointer-events: none; }
        
        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="flex flex-col h-full w-full">

    <div id="login-screen" class="flex-1 flex flex-col items-center justify-center p-6 text-center bg-gradient-to-br from-slate-50 to-blue-50 w-full h-full overflow-y-auto <?php echo isset($_SESSION['username']) ? 'hidden' : 'flex'; ?>">
        <div class="bg-white p-10 rounded-[2.5rem] shadow-xl max-w-md w-full flex flex-col items-center border border-slate-100 relative overflow-hidden">
            
            <div class="mb-6 bg-blue-100 w-24 h-24 rounded-full flex items-center justify-center shadow-inner">
                <i class="fas fa-heartbeat text-5xl text-blue-500 animate-pulse"></i>
            </div>
            <h1 class="text-4xl font-extrabold text-slate-800 mb-2 tracking-tight">NextStepMotion</h1>
            <p class="text-slate-500 mb-6 text-sm md:text-base">ระบบกายภาพบำบัดทางไกลด้วย AI</p>
            
            <form id="loginForm" class="w-full">
                <input type="text" name="username" placeholder="ชื่อผู้ใช้งาน" class="w-full p-3.5 mb-3 border border-slate-200 rounded-xl outline-none focus:border-blue-500 bg-slate-50" required>
                <input type="password" name="password" placeholder="รหัสผ่าน" class="w-full p-3.5 mb-6 border border-slate-200 rounded-xl outline-none focus:border-blue-500 bg-slate-50" required>
                
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 px-10 rounded-2xl shadow-lg shadow-blue-600/30 flex items-center justify-center gap-3 transition transform hover:-translate-y-1 text-lg mb-4">
                    เข้าสู่ระบบ <i class="fas fa-sign-in-alt text-sm"></i>
                </button>
            </form>

            <div class="w-full flex items-center justify-between text-xs text-slate-400 mb-6">
                <span class="w-1/3 border-b border-slate-200"></span>
                <span>หรือ</span>
                <span class="w-1/3 border-b border-slate-200"></span>
            </div>

            <button id="btn-guest-mode" class="w-full bg-white border-2 border-slate-200 hover:border-slate-300 text-slate-600 font-bold py-3.5 px-10 rounded-2xl flex items-center justify-center gap-3 transition transform hover:-translate-y-1 text-lg">
                ทดลองใช้งาน (ไม่ล็อกอิน) <i class="fas fa-arrow-right text-sm"></i>
            </button>

            <p class="mt-6 text-sm text-slate-500">ยังไม่มีบัญชี? <a href="register_page.php" class="text-blue-600 font-bold hover:underline">สมัครสมาชิกฟรี</a></p>
        </div>
        <p id="ai-status" class="text-xs text-slate-400 mt-6 font-medium tracking-wide">System & AI Ready</p>
    </div>

    <div id="dashboard-screen" class="<?php echo isset($_SESSION['username']) ? 'flex' : 'hidden'; ?> flex-1 flex-col bg-slate-50 w-full h-full overflow-y-auto">
        <header class="bg-white p-4 shadow-sm flex justify-between items-center border-b border-slate-200 sticky top-0 z-10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-lg border border-blue-200">U</div>
                <div>
                    <h2 class="font-bold text-slate-800 text-sm">หน้าหลัก</h2>
                    <p class="text-xs text-slate-500">เลือกโหมดการบำบัด</p>
                </div>
            </div>
            
            <div class="flex gap-2 items-center">
                <?php if (isset($_SESSION['username'])): ?>
                    <div class="relative group">
                        <button class="flex items-center gap-2 bg-slate-100 hover:bg-slate-200 py-1.5 px-3 rounded-full transition text-slate-700">
                            <div class="w-7 h-7 bg-blue-500 text-white rounded-full flex items-center justify-center text-xs"><i class="fas fa-user"></i></div>
                            <span class="text-sm font-medium"><?php echo $_SESSION['username']; ?></span>
                            <i class="fas fa-chevron-down text-xs opacity-50"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white border border-slate-100 rounded-xl shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                            <div class="p-3 border-b border-slate-50 text-left">
                                <p class="text-xs text-slate-400">เข้าสู่ระบบโดย</p>
                                <p class="text-sm font-bold text-slate-700"><?php echo $_SESSION['username']; ?></p>
                            </div>
                            <a href="logout.php" class="w-full text-left p-3 text-sm text-red-500 hover:bg-red-50 rounded-b-xl transition flex items-center gap-2">
                                <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <button onclick="window.location.href='index.php'" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-full text-sm font-bold transition flex items-center gap-2 shadow-md">
                        <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
                    </button>
                <?php endif; ?>

                <button id="btn-settings" class="text-slate-400 hover:text-blue-600 hover:bg-blue-50 p-2 rounded-full transition relative z-20"><i class="fas fa-cog text-xl"></i></button>
            </div>
        </header>

        <div class="p-6 flex-1 flex flex-col space-y-6 max-w-3xl mx-auto w-full">
            
            <div class="grid grid-cols-1 gap-5">
                <div onclick="openStrokeArmModal()" class="cursor-pointer bg-white p-6 rounded-3xl shadow-md border border-slate-200 border-l-8 border-l-blue-500 hover:shadow-lg hover:-translate-y-1 transition group relative overflow-hidden">
                    <div class="flex items-center justify-between mb-3 relative z-10">
                        <h3 class="text-xl font-bold text-slate-800 flex items-center"><i class="fas fa-universal-access mr-3 text-blue-500 text-2xl"></i>ฟื้นฟูผู้ป่วย (Stroke)</h3>
                        <span class="bg-blue-100 text-blue-700 text-xs px-3 py-1 rounded-full font-bold">WMFT</span>
                    </div>
                    <p class="text-slate-500 text-sm mb-5 relative z-10">ฝึกการเอื้อมแขนตามช่องตารางจำลอง (ระบบแรนด้อมเป้าหมายตามข้างที่อ่อนแรงอัตโนมัติ)</p>
                    <button class="bg-slate-100 group-hover:bg-blue-50 text-blue-600 font-semibold text-sm py-2.5 px-4 rounded-xl w-full transition relative z-10">เริ่มการทดสอบ</button>
                </div>

                <div onclick="openCourseModal()" class="cursor-pointer bg-white p-6 rounded-3xl shadow-md border border-slate-200 border-l-8 border-l-emerald-500 hover:shadow-lg hover:-translate-y-1 transition group relative overflow-hidden">
                    <div class="flex items-center justify-between mb-3 relative z-10">
                        <h3 class="text-xl font-bold text-slate-800 flex items-center"><i class="fas fa-chair mr-3 text-emerald-500 text-2xl"></i>ออฟฟิศซินโดรม</h3>
                        <span class="bg-emerald-100 text-emerald-700 text-xs px-3 py-1 rounded-full font-bold">Stretching</span>
                    </div>
                    <p class="text-slate-500 text-sm mb-5 relative z-10">เลือกคอร์สกายบริหารแก้อาการปวดคอ บ่า ไหล่ พร้อมระบบเช็คความถูกต้องอัตโนมัติ</p>
                    <button class="bg-slate-100 group-hover:bg-emerald-50 text-emerald-600 font-semibold text-sm py-2.5 px-4 rounded-xl w-full transition relative z-10">เลือกคอร์ส</button>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm mt-4">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-bold text-slate-800 flex items-center">
                        <i class="fas fa-history text-slate-400 mr-2"></i>ประวัติล่าสุด 
                        <span id="history-badge" class="ml-2 text-xs bg-slate-100 text-slate-500 px-2 py-1 rounded"></span>
                    </h3>
                    
                    <?php if(isset($_SESSION['username'])): ?>
                    <a href="stats.php" class="text-xs font-bold text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-full transition">
                        ดูทั้งหมด <i class="fas fa-chevron-right ml-1"></i>
                    </a>
                    <?php endif; ?>
                </div>
                
                <div id="history-list" class="space-y-3 max-h-60 overflow-y-auto pr-2 pb-2">
                    <p class="text-center text-slate-400 text-sm py-6">กำลังโหลดข้อมูล...</p>
                </div>
            </div>
        </div>
    </div>

    <div id="stroke-arm-modal" class="hidden modal-overlay">
        <div class="bg-white p-8 rounded-3xl shadow-2xl max-w-md w-full mx-4 border border-slate-100">
            <h2 class="text-2xl font-bold text-slate-800 mb-2 text-center">เลือกแขนที่ต้องการฝึก</h2>
            <div class="space-y-3 mb-8">
                <div onclick="selectStrokeArm('left')" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 rounded-2xl p-4 cursor-pointer transition flex justify-between items-center group">
                    <h3 class="text-slate-700 font-bold group-hover:text-blue-600">ฝึกแขนซ้าย</h3><div class="w-10 h-10 rounded-full bg-white flex items-center justify-center shadow-sm"><i class="fas fa-hand-point-left text-blue-400"></i></div>
                </div>
                <div onclick="selectStrokeArm('right')" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 rounded-2xl p-4 cursor-pointer transition flex justify-between items-center group">
                    <h3 class="text-slate-700 font-bold group-hover:text-blue-600">ฝึกแขนขวา</h3><div class="w-10 h-10 rounded-full bg-white flex items-center justify-center shadow-sm"><i class="fas fa-hand-point-right text-blue-400"></i></div>
                </div>
                <div onclick="selectStrokeArm('both')" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 rounded-2xl p-4 cursor-pointer transition flex justify-between items-center group">
                    <h3 class="text-slate-700 font-bold group-hover:text-blue-600">ฝึกอิสระ (สองข้าง)</h3><div class="flex gap-1 bg-white px-3 py-2 rounded-full shadow-sm"><i class="fas fa-hand-paper text-blue-400"></i><i class="fas fa-hand-paper text-blue-400"></i></div>
                </div>
            </div>
            <button onclick="document.getElementById('stroke-arm-modal').classList.add('hidden')" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-3.5 rounded-xl transition">ยกเลิก</button>
        </div>
    </div>

    <div id="course-selection-modal" class="hidden modal-overlay">
        <div class="bg-white p-8 rounded-3xl shadow-2xl max-w-md w-full mx-4 border border-slate-100">
            <h2 class="text-2xl font-bold text-slate-800 mb-6 text-center">เลือกคอร์สออฟฟิศซินโดรม</h2>
            <div class="space-y-3 mb-8">
                <div onclick="selectOfficeCourse('all')" class="bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 rounded-2xl p-4 cursor-pointer transition group">
                    <h3 class="text-slate-700 font-bold group-hover:text-emerald-600 mb-1">คอร์สเต็มรูปแบบ (5 ท่า)</h3><p class="text-xs text-slate-500">ทำ 1 เซ็ต ยืดเหยียดครบทุกส่วน คอ บ่า ไหล่</p>
                </div>
                <div onclick="selectOfficeCourse('neck')" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-300 rounded-2xl p-4 cursor-pointer transition group">
                    <h3 class="text-slate-700 font-bold group-hover:text-blue-600 mb-1">คอร์สแก้ปวดคอ (3 ท่า x 3 เซ็ต)</h3><p class="text-xs text-slate-500">เน้นกล้ามเนื้อคอด้านหลังและด้านข้าง ทำวน 3 รอบ</p>
                </div>
                <div onclick="selectOfficeCourse('shoulder')" class="bg-slate-50 hover:bg-orange-50 border border-slate-200 hover:border-orange-300 rounded-2xl p-4 cursor-pointer transition group">
                    <h3 class="text-slate-700 font-bold group-hover:text-orange-600 mb-1">คอร์สแก้ปวดบ่าไหล่ (2 ท่า x 3 เซ็ต)</h3><p class="text-xs text-slate-500">เน้นยืดสะบักและยืดเหยียดลำตัว ทำวน 3 รอบ</p>
                </div>
            </div>
            <button onclick="document.getElementById('course-selection-modal').classList.add('hidden')" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-3.5 rounded-xl transition">ยกเลิก</button>
        </div>
    </div>

    <div id="camera-setup-modal" class="hidden modal-overlay">
        <div class="bg-white p-8 rounded-3xl shadow-2xl max-w-sm w-full mx-4 text-center border border-slate-100">
            <div class="w-24 h-24 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-6"><i class="fas fa-camera text-4xl text-blue-500"></i></div>
            <h2 class="text-2xl font-bold text-slate-800 mb-3">การตั้งกล้อง</h2>
            <ul class="text-left text-slate-600 space-y-4 mb-8 text-sm bg-slate-50 p-5 rounded-2xl border border-slate-100">
                <li class="flex items-start gap-3"><i class="fas fa-ruler-horizontal text-blue-400 mt-1"></i><span>ห่างจากกล้อง <strong>1 - 1.5 เมตร</strong></span></li>
                <li class="flex items-start gap-3"><i class="fas fa-user text-blue-400 mt-1"></i><span>ให้เห็น <strong>ครึ่งตัวบน</strong> ชัดเจน</span></li>
                <li class="flex items-start gap-3"><i class="fas fa-sun text-blue-400 mt-1"></i><span>ทำในที่ <strong>สว่างเพียงพอ</strong></span></li>
            </ul>
            <div class="flex gap-3">
                <button onclick="document.getElementById('camera-setup-modal').classList.add('hidden')" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-600 py-3.5 rounded-xl font-bold transition">กลับ</button>
                <button onclick="confirmSetupAndStart()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3.5 rounded-xl font-bold shadow-lg shadow-blue-500/30 transition">เริ่มฝึกเลย</button>
            </div>
        </div>
    </div>

    <div id="game-screen" class="hidden fixed inset-0 bg-slate-900 flex flex-col z-50">
        <div class="absolute top-0 left-0 w-full p-4 flex justify-between items-start z-30 pointer-events-none">
            <div class="bg-white/95 backdrop-blur-sm rounded-2xl p-3 px-5 border border-slate-200/50 shadow-lg text-center min-w-[90px]">
                <div id="hud-label-left" class="text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-1">เวลา</div>
                <div id="game-timer" class="text-2xl md:text-3xl font-bold text-blue-600 font-mono leading-none">0</div>
            </div>
            <div class="flex flex-col items-center gap-3 max-w-[50%] md:max-w-[60%] z-50 mt-2">
                <div id="instruction-text" class="text-lg md:text-xl font-bold text-slate-800 bg-white/95 px-8 py-3 rounded-full shadow-xl border border-slate-100 backdrop-blur-md text-center leading-tight transition-all duration-300">เตรียมตัว...</div>
                <div id="feedback-text" class="hidden text-white font-bold text-lg drop-shadow-md animate-bounce bg-emerald-500/90 px-4 py-1.5 rounded-full shadow-lg">ค้างไว้!</div>
            </div>
            <div class="bg-white/95 backdrop-blur-sm rounded-2xl p-3 px-5 border border-slate-200/50 shadow-lg text-center min-w-[90px]">
                <div id="hud-label-right" class="text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-1">คะแนน</div>
                <div id="game-score" class="text-2xl md:text-3xl font-bold text-emerald-500 font-mono leading-none">0</div>
            </div>
        </div>
        
        <div id="pose-guide-box" class="hidden absolute top-28 right-4 w-40 md:w-56 bg-white/95 backdrop-blur-md border border-slate-200 rounded-2xl overflow-hidden shadow-2xl z-30 pointer-events-none transition-all duration-300">
            <div class="relative w-full h-32 md:h-44 bg-slate-100 flex items-center justify-center overflow-hidden border-b border-slate-100">
                <img id="pose-guide-img" src="" alt="ท่าตัวอย่าง" class="w-full h-full object-contain" referrerpolicy="no-referrer">
            </div>
            <div class="p-3 text-center"><p id="pose-guide-name" class="text-xs md:text-sm font-bold text-slate-700 leading-tight">ท่าที่ 1</p></div>
        </div>

        <div id="video-wrapper" class="flex-1 w-full relative">
            <video id="input-video" playsinline></video>
            <canvas id="output-canvas"></canvas>
            
            <div id="video-status" class="text-slate-300 animate-pulse absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 pointer-events-none z-10 bg-slate-900/80 px-6 py-3 rounded-full backdrop-blur">
                <i class="fas fa-video mr-2"></i> กำลังเปิดกล้อง...
            </div>

            <div id="grid-overlay"></div>
            
            <div id="office-ui" class="hidden absolute inset-0 flex flex-col items-center justify-end pb-36 pointer-events-none z-20">
                <div id="hold-progress-container" class="opacity-0 transition-opacity duration-300 bg-white/95 p-5 rounded-3xl border border-slate-200 backdrop-blur-md flex flex-col items-center shadow-2xl">
                    <p id="progress-status-text" class="text-blue-600 font-bold mb-3 text-lg"><i class="fas fa-check-circle mr-2"></i>กำลังตรวจสอบความถูกต้อง...</p>
                    <div class="w-72 h-4 bg-slate-100 rounded-full overflow-hidden border border-slate-200 shadow-inner">
                        <div id="hold-bar" class="h-full bg-gradient-to-r from-blue-400 to-blue-600 w-0 transition-all duration-100 ease-linear relative"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="absolute bottom-0 left-0 w-full flex justify-center gap-4 z-[60] p-6 safe-area-bottom bg-gradient-to-t from-slate-900 to-transparent pointer-events-auto">
            <button id="btn-pause-game" class="bg-white hover:bg-slate-50 text-slate-700 px-8 py-3.5 rounded-2xl font-bold shadow-lg flex items-center gap-2 transition hover:-translate-y-1 cursor-pointer border border-slate-200">
                <i class="fas fa-pause text-slate-400"></i> พัก
            </button>
            <button id="btn-stop-game" class="bg-red-500 hover:bg-red-600 text-white px-8 py-3.5 rounded-2xl font-bold shadow-lg shadow-red-500/30 flex items-center gap-2 transition hover:-translate-y-1 cursor-pointer">
                <i class="fas fa-stop text-red-200"></i> จบการฝึก
            </button>
        </div>
    </div>

    <div id="settings-overlay" class="hidden modal-overlay">
        <div class="bg-white p-8 rounded-3xl border border-slate-100 shadow-2xl max-w-sm w-full mx-4">
            <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center"><i class="fas fa-sliders-h text-blue-500 mr-3"></i>ตั้งค่าการฝึก</h2>
            <div class="mb-6 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                <label class="block text-slate-700 font-bold text-sm mb-3">เวลาค้างมือในช่องเป้าหมาย</label>
                <input type="range" id="setting-hold" min="15" max="150" value="30" class="w-full h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-blue-600">
                <div class="flex justify-between text-xs text-slate-500 mt-2 font-medium"><span>เร็ว (0.5s)</span><span id="hold-val" class="text-blue-600 font-bold bg-blue-100 px-2 py-0.5 rounded">1.0s</span><span>ช้า (5.0s)</span></div>
            </div>
            <div class="mb-8 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                <label class="block text-slate-700 font-bold text-sm mb-3">เวลาการทดสอบรวม</label>
                <select id="setting-time" class="w-full bg-white text-slate-700 font-medium border border-slate-300 rounded-xl p-3 outline-none focus:border-blue-500">
                    <option value="60">1 นาที</option>
                    <option value="120" selected>2 นาที</option>
                    <option value="180">3 นาที</option>
                </select>
            </div>
            <div class="flex gap-3">
                <button id="btn-cancel-settings" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-600 py-3.5 rounded-xl font-bold transition">ยกเลิก</button>
                <button id="btn-save-settings" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3.5 rounded-xl font-bold shadow-md shadow-blue-500/30 transition">บันทึก</button>
            </div>
        </div>
    </div>

    <div id="pause-overlay" class="hidden modal-overlay">
        <div class="text-center p-10 bg-white rounded-3xl shadow-2xl max-w-sm w-full mx-4 border border-slate-100">
            <div class="w-20 h-20 bg-yellow-50 rounded-full flex items-center justify-center mx-auto mb-6"><i class="fas fa-pause text-4xl text-yellow-500"></i></div>
            <h2 class="text-3xl font-bold text-slate-800 mb-8">พักชั่วคราว</h2>
            <button id="btn-resume" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-8 rounded-2xl shadow-lg shadow-blue-500/30 w-full mb-3 transition">ทำต่อ</button>
            <button id="btn-exit-pause" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-4 px-8 rounded-2xl w-full transition">ออกจากการฝึก</button>
        </div>
    </div>

    <div id="summary-overlay" class="hidden modal-overlay">
        <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full mx-4 overflow-hidden text-center p-8 border border-slate-100">
            <div class="w-24 h-24 bg-emerald-50 rounded-full flex items-center justify-center mx-auto mb-6"><i class="fas fa-trophy text-5xl text-emerald-500 animate-bounce"></i></div>
            <h2 class="text-3xl font-bold text-slate-800 mb-2">สรุปผลการฝึก</h2>
            <p id="summary-text" class="text-slate-500 mb-6 text-lg">-</p>

            <div class="mb-8 p-4 bg-slate-50 rounded-2xl border border-slate-100">
                <p class="text-slate-600 font-bold mb-3 text-sm">ความพึงพอใจต่อการฝึก</p>
                <div id="star-rating" class="flex justify-center gap-3 text-3xl text-slate-300">
                    <i class="fas fa-star cursor-pointer hover:scale-110 transition" data-value="1"></i>
                    <i class="fas fa-star cursor-pointer hover:scale-110 transition" data-value="2"></i>
                    <i class="fas fa-star cursor-pointer hover:scale-110 transition" data-value="3"></i>
                    <i class="fas fa-star cursor-pointer hover:scale-110 transition" data-value="4"></i>
                    <i class="fas fa-star cursor-pointer hover:scale-110 transition" data-value="5"></i>
                </div>
                <input type="hidden" id="user-rating" value="0">
            </div>

            <div class="flex flex-col gap-3">
                <button id="btn-save-summary" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-4 px-6 rounded-2xl shadow-lg shadow-emerald-500/30 transition">
                    <i class="fas fa-save mr-2"></i> บันทึกประวัติ
                </button>
                <button id="btn-discard-summary" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-4 px-6 rounded-2xl transition">
                    กลับหน้าหลัก (ไม่บันทึก)
                </button>
            </div>
        </div>
    </div>

    <div id="exit-overlay" class="hidden modal-overlay">
        <div class="bg-white p-8 rounded-3xl border border-slate-100 shadow-2xl max-w-sm w-full mx-4 text-center">
            <div class="w-20 h-20 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-6"><i class="fas fa-exclamation text-4xl text-red-500"></i></div>
            <h2 class="text-2xl font-bold text-slate-800 mb-2">ต้องการจบการฝึก?</h2>
            <p class="text-slate-500 mb-8">ระบบจะทำการสรุปคะแนนทันที</p>
            <div class="flex gap-3">
                <button id="btn-cancel-exit" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-600 py-3.5 rounded-xl font-bold transition">ยกเลิก</button>
                <button id="btn-confirm-exit" class="flex-1 bg-red-500 hover:bg-red-600 text-white py-3.5 rounded-xl font-bold shadow-md shadow-red-500/30 transition">จบการฝึก</button>
            </div>
        </div>
    </div>

    <script>
        // --- AUTH & HYBRID LOGIC ---
        let loggedInUser = "<?php echo isset($_SESSION['username']) ? $_SESSION['username'] : ''; ?>";

        const btnGuest = document.getElementById('btn-guest-mode');
        if(btnGuest) {
            btnGuest.addEventListener('click', () => {
                document.getElementById('login-screen').classList.add('hidden');
                const dashboard = document.getElementById('dashboard-screen');
                dashboard.classList.remove('hidden');
                dashboard.classList.add('flex');
                document.getElementById('history-badge').innerText = "(Guest - ในเครื่อง)";
                loadHistoryData(); 
            });
        }

        const loginForm = document.getElementById('loginForm'); 
        if(loginForm) {
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                const response = await fetch('login_process.php', { method: 'POST', body: formData });
                const result = await response.json();
                if(result.status === 'success') {
                    alert("ยินดีต้อนรับคุณ " + result.username);
                    location.reload(); 
                } else {
                    alert(result.message);
                }
            });
        }

        // --- เพิ่มระบบ Rating ---
        let currentRating = 0;
        document.querySelectorAll('#star-rating i').forEach(star => {
            star.addEventListener('click', function() {
                currentRating = parseInt(this.dataset.value);
                document.getElementById('user-rating').value = currentRating;
                document.querySelectorAll('#star-rating i').forEach(s => {
                    if (parseInt(s.dataset.value) <= currentRating) {
                        s.classList.remove('text-slate-300');
                        s.classList.add('text-yellow-400');
                    } else {
                        s.classList.remove('text-yellow-400');
                        s.classList.add('text-slate-300');
                    }
                });
            });
        });

        function resetStars() {
            currentRating = 0;
            document.getElementById('user-rating').value = 0;
            document.querySelectorAll('#star-rating i').forEach(s => {
                s.classList.remove('text-yellow-400');
                s.classList.add('text-slate-300');
            });
        }

        function loadHistoryData() {
            const list = document.getElementById('history-list');
            list.innerHTML = ''; 
            if(loggedInUser) {
                fetch('get_history.php')
                    .then(res => res.json())
                    .then(data => renderHistoryList(data, "(Database)"))
                    .catch(() => list.innerHTML = '<p class="text-center text-red-400">โหลดข้อมูลไม่สำเร็จ</p>');
            } else {
                const localData = JSON.parse(localStorage.getItem('nsm_history') || '[]');
                renderHistoryList(localData.reverse(), "(Local)");
            }
        }

        function renderHistoryList(data, sourceLabel) {
            const list = document.getElementById('history-list');
            if(data.length === 0) {
                list.innerHTML = '<p class="text-center text-slate-400 text-sm py-6">ยังไม่มีประวัติการฝึก</p>';
                return;
            }
            const badge = document.getElementById('history-badge');
            if(badge) badge.innerText = sourceLabel;

            data.forEach(item => {
                let mName = item.mode === 'office' ? 'ออฟฟิศซินโดรม' : 'ฟื้นฟู Stroke';
                if(item.courseInfo) mName += ` (${item.courseInfo})`;
                let scoreText = item.score + (item.mode === 'stroke' ? ' คะแนน' : ' ผ่าน');
                
                list.innerHTML += `
                    <div class="bg-slate-50 border border-slate-100 p-3 rounded-xl mb-2 flex justify-between items-center shadow-sm">
                        <div>
                            <span class="text-slate-700 font-bold text-sm block">${mName}</span>
                            <span class="text-xs text-slate-400">${item.date}</span>
                        </div>
                        <span class="text-blue-600 font-bold text-lg">${scoreText}</span>
                    </div>`;
            });
        }

        function saveHistoryData(mode, score, courseInfo) {
            const dateStr = new Date().toLocaleDateString('th-TH') + ' ' + new Date().toLocaleTimeString('th-TH', {hour: '2-digit', minute:'2-digit'});
            const rating = document.getElementById('user-rating').value; // ค่าคะแนนดาว

            if(loggedInUser) {
                const fd = new FormData();
                fd.append('username', loggedInUser);
                fd.append('mode', mode);
                fd.append('score', score);
                fd.append('courseInfo', courseInfo);
                fd.append('rating', rating); // ส่ง rating
                fetch('save_history.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(d => {
                        if(d.status === 'success') {
                            alert('บันทึกผลลงระบบเรียบร้อย');
                            resetStars();
                            returnToDashboard();
                        }
                    });
            } else {
                const h = JSON.parse(localStorage.getItem('nsm_history') || '[]');
                h.push({ mode: mode, courseInfo: courseInfo, score: score, date: dateStr, rating: rating });
                localStorage.setItem('nsm_history', JSON.stringify(h));
                alert('บันทึกผลลงเครื่องเรียบร้อย');
                resetStars();
                returnToDashboard();
            }
        }

        // --- GAME VARIABLES & LOGIC ---
        let MODE = 'stroke', GAME_DURATION = 120, isPlaying = false, isPaused = false, score = 0, timeLeft = 0, timerInterval, pose = null, animationFrameId = null;
        let strokeTargetArm = 'both', hasSpokenNear = false, framesNearTarget = 0;
        let selectedOfficeCourse = [], currentOfficeIndex = 0, officeTotalSets = 1, currentOfficeSet = 0, audioCtx = null; 
        let isWarmup = false, activeWarmupSteps = [], warmupIndex = 0, warmupProgress = 0;
        let currentTargetIndex = -1, framesInTarget = 0, HOLD_DURATION_FRAMES = 30;
        let officeHoldTime = 0, TARGET_OFFICE_HOLD = 10.0, lastOfficeFrameTime = 0, lastSpokenSecond = -1; 
        let thaiVoice = null;

        function initVoices() { const voices = window.speechSynthesis.getVoices(); thaiVoice = voices.find(v => v.lang === 'th-TH' || v.lang === 'th') || null; }
        window.speechSynthesis.onvoiceschanged = initVoices;
        
        const ALL_OFFICE_POSES = [
            { name: "ท่าที่ 1: กล้ามเนื้อคอด้านหลัง", short: "กดท้ายทอย", desc: "ประสานมือท้ายทอย ก้มหน้าลง", img: "https://www.manarom.com/blog/img/upper_body_stretches_neck_entensor_muscle.jpg" },
            { name: "ท่าที่ 2: กล้ามเนื้อคอด้านข้าง (ขวา)", short: "เอียงคอขวา", desc: "มือขวาจับศีรษะ เอียงคอขวา", img: "https://www.manarom.com/blog/img/upper_body_stretches_Neck%20rotator_Neck_lateral_flexor.jpg" },
            { name: "ท่าที่ 3: กล้ามเนื้อคอด้านข้าง (ซ้าย)", short: "เอียงคอซ้าย", desc: "มือซ้ายจับศีรษะ เอียงคอซ้าย", img: "https://www.manarom.com/blog/img/upper_body_stretches_Neck%20rotator_Neck_lateral_flexor.jpg" },
            { name: "ท่าที่ 4: กล้ามเนื้อสะบักด้านใน", short: "ยืดสะบัก", desc: "แขนขวาพาดไหล่ซ้าย มือดึงศอก", img: "https://www.manarom.com/blog/img/upper_body_stretches_subscapularis_mucle.jpg" },
            { name: "ท่าที่ 5: ยืดเหยียดสุดแขน", short: "ยืดสุดแขน", desc: "ประสานมือ ยืดแขนขึ้นสุด", img: "https://www.manarom.com/blog/img/upper_body_stretches_abdominal_upperbody_muscle.jpg" }
        ];

        const screens = { login: document.getElementById('login-screen'), dashboard: document.getElementById('dashboard-screen'), game: document.getElementById('game-screen') };
        const videoElement = document.getElementById('input-video'), canvasElement = document.getElementById('output-canvas'), canvasCtx = canvasElement.getContext('2d'), gridOverlay = document.getElementById('grid-overlay');
        const officeUI = document.getElementById('office-ui'), poseGuideBox = document.getElementById('pose-guide-box'), holdBar = document.getElementById('hold-bar'), videoStatus = document.getElementById('video-status');
        const videoWrapper = document.getElementById('video-wrapper'), settingsOverlay = document.getElementById('settings-overlay'), progressStatusText = document.getElementById('progress-status-text');

        function setupGrid() { gridOverlay.innerHTML = ''; for(let i=0; i<9; i++) { const div = document.createElement('div'); div.className = 'grid-cell'; div.dataset.index = i; div.dataset.label = i+1; gridOverlay.appendChild(div); } }
        setupGrid();
        const cells = document.querySelectorAll('.grid-cell');

        function openStrokeArmModal() { document.getElementById('stroke-arm-modal').classList.remove('hidden'); }
        function selectStrokeArm(arm) { strokeTargetArm = arm; document.getElementById('stroke-arm-modal').classList.add('hidden'); openSetupModal('stroke'); }
        function openCourseModal() { document.getElementById('course-selection-modal').classList.remove('hidden'); }
        function selectOfficeCourse(courseType) {
            document.getElementById('course-selection-modal').classList.add('hidden');
            if(courseType === 'all') { selectedOfficeCourse = [0, 1, 2, 3, 4]; officeTotalSets = 1; }
            else if(courseType === 'neck') { selectedOfficeCourse = [0, 1, 2]; officeTotalSets = 3; }
            else if(courseType === 'shoulder') { selectedOfficeCourse = [3, 4]; officeTotalSets = 3; }
            openSetupModal('office');
        }
        function openSetupModal(mode) { MODE = mode; document.getElementById('camera-setup-modal').classList.remove('hidden'); }
        function confirmSetupAndStart() { document.getElementById('camera-setup-modal').classList.add('hidden'); if(!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); initVoices(); startGame(); }

        async function startGame() {
            showScreen('game'); videoStatus.classList.remove('hidden'); score = 0; isPaused = false; isPlaying = true; loadSettings();
            if (MODE === 'stroke') {
                document.getElementById('hud-label-left').innerText = "เวลา"; document.getElementById('hud-label-right').innerText = "คะแนน"; poseGuideBox.classList.add('hidden');
                isWarmup = true; warmupIndex = 0; warmupProgress = 0; hasSpokenNear = false;
                if (strokeTargetArm === 'left') activeWarmupSteps = [0]; else if (strokeTargetArm === 'right') activeWarmupSteps = [1]; else activeWarmupSteps = [0, 1, 2];
                gridOverlay.classList.remove('visible'); officeUI.classList.remove('hidden'); setWarmupInstruction(); timeLeft = GAME_DURATION;
            } else {
                document.getElementById('hud-label-left').innerText = "คอร์ส"; document.getElementById('hud-label-right').innerText = "เวลาค้าง"; poseGuideBox.classList.remove('hidden');
                isWarmup = false; currentOfficeIndex = 0; currentOfficeSet = 0; officeHoldTime = 0; lastSpokenSecond = -1;
                setupOfficePose(selectedOfficeCourse[currentOfficeIndex]); gridOverlay.classList.remove('visible'); officeUI.classList.remove('hidden');
            }
            await startCameraAndAI(); setTimeout(resizeCanvas, 500);
        }

        function setWarmupInstruction() {
            const stepType = activeWarmupSteps[warmupIndex]; let text = "";
            if (stepType === 0) text = "ยกมือซ้ายค้างไว้"; else if (stepType === 1) text = "ยกมือขวาค้างไว้"; else if (stepType === 2) text = "ยกมือทั้งสองข้างค้างไว้";
            document.getElementById('instruction-text').innerText = text; speak(text + "ค่ะ"); progressStatusText.innerText = text; holdBar.style.width = '0%';
        }

        function onResults(results) {
            if (results.image.width > 1) videoStatus.classList.add('hidden');
            if (canvasElement.width !== videoElement.videoWidth) resizeCanvas();
            canvasCtx.save(); canvasCtx.clearRect(0, 0, canvasElement.width, canvasElement.height);
            canvasCtx.translate(canvasElement.width, 0); canvasCtx.scale(-1, 1);
            canvasCtx.drawImage(results.image, 0, 0, canvasElement.width, canvasElement.height);
            if (results.poseLandmarks) {
                drawConnectors(canvasCtx, results.poseLandmarks, POSE_CONNECTIONS, {color: '#10B981', lineWidth: 4});
                drawLandmarks(canvasCtx, results.poseLandmarks, {color: '#3B82F6', lineWidth: 2, radius: 3});
                if (MODE === 'stroke') { if (isWarmup) processWarmupLogic(results.poseLandmarks); else processStrokeLogic(results.poseLandmarks); } 
                else { processOfficeLogic(results.poseLandmarks); }
            }
            canvasCtx.restore();
        }

        function processWarmupLogic(lm) {
            const leftWrist = lm[15], rightWrist = lm[16], leftShoulder = lm[11], rightShoulder = lm[12], stepType = activeWarmupSteps[warmupIndex];
            document.getElementById('hold-progress-container').classList.remove('opacity-0');
            if (stepType === 0) { if (leftWrist.visibility > 0.5 && leftWrist.y < leftShoulder.y) { warmupProgress += 0.65; drawHandCursor(leftWrist, '#3b82f6', "มือซ้าย"); } else { warmupProgress = Math.max(0, warmupProgress - 1); } }
            else if (stepType === 1) { if (rightWrist.visibility > 0.5 && rightWrist.y < rightShoulder.y) { warmupProgress += 0.65; drawHandCursor(rightWrist, '#3b82f6', "มือขวา"); } else { warmupProgress = Math.max(0, warmupProgress - 1); } }
            else if (stepType === 2) { 
                let bothUp = false; if (leftWrist.visibility > 0.5 && rightWrist.visibility > 0.5 && leftWrist.y < leftShoulder.y && rightWrist.y < rightShoulder.y) bothUp = true;
                if (leftWrist.visibility > 0.5) drawHandCursor(leftWrist, bothUp ? '#3b82f6' : '#94a3b8', "มือซ้าย");
                if (rightWrist.visibility > 0.5) drawHandCursor(rightWrist, bothUp ? '#3b82f6' : '#94a3b8', "มือขวา");
                if (bothUp) warmupProgress += 0.65; else warmupProgress = Math.max(0, warmupProgress - 1);
            }
            holdBar.style.width = `${Math.min(warmupProgress, 100)}%`;
            if (warmupProgress >= 100) {
                warmupIndex++; warmupProgress = 0; playSuccessSound();
                if (warmupIndex >= activeWarmupSteps.length) {
                    isWarmup = false; speak("พร้อมแล้ว เริ่มได้เลยค่ะ"); document.getElementById('instruction-text').innerText = "เริ่ม!"; document.getElementById('hold-progress-container').classList.add('opacity-0'); 
                    setTimeout(() => { gridOverlay.classList.add('visible'); officeUI.classList.add('hidden'); pickNewTarget(); startStrokeTimer(); }, 1500);
                } else setWarmupInstruction();
            }
        }

        function processStrokeLogic(lm) {
            const leftWrist = lm[15], rightWrist = lm[16], hands = [];
            if(leftWrist.visibility > 0.5 && (strokeTargetArm === 'left' || strokeTargetArm === 'both')) hands.push({p: leftWrist, l: "มือซ้าย"});
            if(rightWrist.visibility > 0.5 && (strokeTargetArm === 'right' || strokeTargetArm === 'both')) hands.push({p: rightWrist, l: "มือขวา"});
            let hit = false, near = false;
            hands.forEach(h => {
                drawHandCursor(h.p, '#3b82f6', h.l);
                if (currentTargetIndex !== -1) {
                    const row = Math.floor(currentTargetIndex / 3), col = currentTargetIndex % 3;
                    let tMinX, tMaxX, tMinY, tMaxY;
                    if (col === 0) { tMinX = 0.66; tMaxX = 1.0; } else if (col === 1) { tMinX = 0.33; tMaxX = 0.66; } else { tMinX = 0.0; tMaxX = 0.33; }
                    tMinY = row * 0.33; tMaxY = (row + 1) * 0.33;
                    const nm = 0.15;
                    if (h.p.x >= tMinX && h.p.x <= tMaxX && h.p.y >= tMinY && h.p.y <= tMaxY) hit = true;
                    else if (h.p.x >= tMinX - nm && h.p.x <= tMaxX + nm && h.p.y >= tMinY - nm && h.p.y <= tMaxY + nm) near = true;
                }
            });
            if (currentTargetIndex !== -1) {
                if (hit) {
                    framesInTarget++; framesNearTarget = 0; cells[currentTargetIndex].classList.add('hovering'); cells[currentTargetIndex].classList.remove('near');
                    if (framesInTarget > HOLD_DURATION_FRAMES) { score++; document.getElementById('game-score').innerText = score; playSuccessSound(); pickNewTarget(); }
                } else if (near) {
                    framesInTarget = 0; framesNearTarget++; cells[currentTargetIndex].classList.remove('hovering'); cells[currentTargetIndex].classList.add('near');
                    if (framesNearTarget > 15 && !hasSpokenNear) { 
                        const cheers = ["อีกนิดเดียวค่ะ", "ใกล้ถึงแล้วค่ะ", "พยายามเข้านะคะ", "เยี่ยมมาก เอื้อมอีกนิดค่ะ"];
                        speak(cheers[Math.floor(Math.random() * cheers.length)]); hasSpokenNear = true; 
                    }
                } else { framesInTarget = 0; framesNearTarget = 0; cells[currentTargetIndex].classList.remove('hovering', 'near'); }
            }
        }

        function processOfficeLogic(lm) {
            if (currentOfficeIndex >= selectedOfficeCourse.length) return;
            let actualPoseId = selectedOfficeCourse[currentOfficeIndex], isMatching = false;
            const nose = lm[0], leftEye = lm[2], rightEye = lm[5], leftEar = lm[7], rightEar = lm[8], leftShoulder = lm[11], rightShoulder = lm[12], leftWrist = lm[15], rightWrist = lm[16];
            let shoulderWidth = Math.abs(leftShoulder.x - rightShoulder.x); if (shoulderWidth < 0.1) shoulderWidth = 0.2; 
            
            switch(actualPoseId) {
                case 0: if (leftWrist.y < leftEar.y + 0.05 && rightWrist.y < rightEar.y + 0.05 && Math.abs(leftWrist.x - rightWrist.x) < shoulderWidth) isMatching = true; break;
                case 1: if (rightWrist.y < rightEar.y + 0.05 && (rightEye.y - leftEye.y) > 0.03) isMatching = true; break;
                case 2: if (leftWrist.y < leftEar.y + 0.05 && (leftEye.y - rightEye.y) > 0.03) isMatching = true; break;
                case 3: if (Math.hypot(rightWrist.x - leftShoulder.x, rightWrist.y - leftShoulder.y) < shoulderWidth * 1.5 && rightWrist.y < rightShoulder.y + 0.1) isMatching = true; break;
                case 4: if (leftWrist.y < nose.y - (shoulderWidth*0.5) && rightWrist.y < nose.y - (shoulderWidth*0.5)) isMatching = true; break;
            }

            const now = Date.now(), dt = (now - lastOfficeFrameTime) / 1000; lastOfficeFrameTime = now;
            if (isMatching && !isPaused) {
                officeHoldTime += dt; let currentSec = Math.floor(officeHoldTime);
                if (currentSec > lastSpokenSecond && currentSec > 0 && currentSec <= TARGET_OFFICE_HOLD) {
                    lastSpokenSecond = currentSec;
                    if (currentSec === Math.floor(TARGET_OFFICE_HOLD / 2)) speak("ครึ่งทางแล้วค่ะ"); else if (currentSec === TARGET_OFFICE_HOLD - 2) speak("อีกสองวินาทีค่ะ"); else playTickSound();
                }
                if (officeHoldTime >= TARGET_OFFICE_HOLD) {
                    playSuccessSound(); currentOfficeIndex++; officeHoldTime = 0; lastSpokenSecond = -1;
                    if (currentOfficeIndex >= selectedOfficeCourse.length) {
                        currentOfficeSet++;
                        if (currentOfficeSet >= officeTotalSets) endGame(); else { currentOfficeIndex = 0; setupOfficePose(selectedOfficeCourse[currentOfficeIndex]); speak(`ยอดเยี่ยมค่ะ พักสักครู่ แล้วเริ่มเซ็ตที่ ${currentOfficeSet + 1}`); }
                    } else setupOfficePose(selectedOfficeCourse[currentOfficeIndex]);
                }
            }
            document.getElementById('hold-progress-container').classList.remove('opacity-0'); progressStatusText.innerText = "กำลังยืดกล้ามเนื้อ...";
            document.getElementById('game-score').innerText = Math.floor(officeHoldTime) + "s";
            holdBar.style.width = `${Math.min((officeHoldTime / TARGET_OFFICE_HOLD) * 100, 100)}%`;
        }

        function drawHandCursor(point, color, label = "") {
            const x = point.x * canvasElement.width, y = point.y * canvasElement.height;
            canvasCtx.save(); canvasCtx.beginPath(); canvasCtx.arc(x, y, 35, 0, 2 * Math.PI);
            canvasCtx.fillStyle = color + "4D"; canvasCtx.fill(); canvasCtx.lineWidth = 3; canvasCtx.strokeStyle = color; canvasCtx.shadowColor = color; canvasCtx.shadowBlur = 10; canvasCtx.stroke();
            if(label) {
                canvasCtx.save(); canvasCtx.translate(x, y); canvasCtx.scale(-1, 1); 
                canvasCtx.font = "bold 20px Prompt"; canvasCtx.fillStyle = "white"; canvasCtx.strokeStyle = "#1e293b"; canvasCtx.lineWidth = 4; canvasCtx.textAlign = "center";
                canvasCtx.strokeText(label, 0, -45); canvasCtx.fillText(label, 0, -45); canvasCtx.restore();
            }
            canvasCtx.restore();
        }

        function pickNewTarget() {
            cells.forEach(c => c.classList.remove('target', 'hovering', 'success', 'near'));
            let validIndices = [0, 1, 2, 3, 4, 5, 6, 7, 8];
            if (strokeTargetArm === 'left') validIndices = [0, 1, 3, 4, 6, 7]; else if (strokeTargetArm === 'right') validIndices = [1, 2, 4, 5, 7, 8];
            let newIndex; do { newIndex = validIndices[Math.floor(Math.random() * validIndices.length)]; } while (newIndex === currentTargetIndex && validIndices.length > 1);
            currentTargetIndex = newIndex; cells[currentTargetIndex].classList.add('target'); framesInTarget = 0; hasSpokenNear = false;
            document.getElementById('instruction-text').innerText = `แตะช่องที่ ${currentTargetIndex + 1}`;
        }

        function startStrokeTimer() { timerInterval = setInterval(() => { if(isPaused) return; timeLeft--; document.getElementById('game-timer').innerText = timeLeft; if(timeLeft <= 0) endGame(); }, 1000); }
        function playTickSound() { if(!audioCtx) return; const osc = audioCtx.createOscillator(), gain = audioCtx.createGain(); osc.connect(gain); gain.connect(audioCtx.destination); osc.type = 'sine'; osc.frequency.setValueAtTime(800, audioCtx.currentTime); gain.gain.setValueAtTime(0.05, audioCtx.currentTime); gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.1); osc.start(); osc.stop(audioCtx.currentTime + 0.1); }
        
        function setupOfficePose(poseId) {
            const poseData = ALL_OFFICE_POSES[poseId]; let setInfo = officeTotalSets > 1 ? `[เซ็ต ${currentOfficeSet + 1}/${officeTotalSets}] ` : "";
            document.getElementById('instruction-text').innerText = setInfo + poseData.desc;
            document.getElementById('game-timer').innerText = `เซ็ต ${currentOfficeSet + 1} | ท่า ${currentOfficeIndex + 1}/${selectedOfficeCourse.length}`; document.getElementById('game-score').innerText = "0s";
            poseGuideBox.classList.remove('slide-in'); void poseGuideBox.offsetWidth; poseGuideBox.classList.add('slide-in');
            const imgEl = document.getElementById('pose-guide-img'); imgEl.src = poseData.img; imgEl.onerror = function() { this.src = `https://placehold.co/400x600/f8fafc/1e293b?text=${encodeURIComponent(poseData.short)}`; };
            document.getElementById('pose-guide-name').innerText = poseData.short;
            setTimeout(() => { speak(poseData.name); setTimeout(() => speak("ค้างไว้ 10 วินาทีนะคะ"), 2000); }, 500);
        }

        function endGame() {
            isPlaying = false; clearInterval(timerInterval); document.getElementById('summary-overlay').classList.remove('hidden');
            if (MODE === 'stroke') { document.getElementById('summary-text').innerText = `คุณทำได้ ${score} คะแนน ในเวลา ${GAME_DURATION} วินาที`; speak("จบการทดสอบ เก่งมากค่ะ"); } 
            else { document.getElementById('summary-text').innerText = `ทำครบทุกเซ็ตแล้ว ยอดเยี่ยมมากค่ะ!`; speak("ทำครบทุกท่าแล้ว ยอดเยี่ยมมากค่ะ"); }
        }

        function showScreen(name) { Object.values(screens).forEach(el => el.classList.add('hidden')); screens[name].classList.remove('hidden'); if(name === 'dashboard') loadHistoryData(); }
        function speak(text) { if ('speechSynthesis' in window) { window.speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(text); u.lang = 'th-TH'; u.rate = 0.95; if (thaiVoice) u.voice = thaiVoice; window.speechSynthesis.speak(u); } }
        function playSuccessSound() { if(!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); const osc = audioCtx.createOscillator(), g = audioCtx.createGain(); osc.connect(g); g.connect(audioCtx.destination); osc.frequency.setValueAtTime(600, audioCtx.currentTime); osc.frequency.exponentialRampToValueAtTime(1200, audioCtx.currentTime + 0.1); g.gain.setValueAtTime(0.2, audioCtx.currentTime); g.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.5); osc.start(); osc.stop(audioCtx.currentTime + 0.5); }
        function loadSettings() { try { const s = JSON.parse(localStorage.getItem('nsm_settings') || '{}'); if(s.duration) GAME_DURATION = parseInt(s.duration); if(s.hold) HOLD_DURATION_FRAMES = parseInt(s.hold); document.getElementById('setting-time').value = GAME_DURATION; document.getElementById('setting-hold').value = HOLD_DURATION_FRAMES; document.getElementById('hold-val').innerText = (HOLD_DURATION_FRAMES/30).toFixed(1) + "s"; } catch(e) {} }
        function saveSettings() { const s = { duration: parseInt(document.getElementById('setting-time').value), hold: parseInt(document.getElementById('setting-hold').value) }; localStorage.setItem('nsm_settings', JSON.stringify(s)); GAME_DURATION = s.duration; HOLD_DURATION_FRAMES = s.hold; settingsOverlay.classList.add('hidden'); }
        function resizeCanvas() { if (!videoElement.videoWidth) return; const vRatio = videoElement.videoWidth / videoElement.videoHeight, wRatio = videoWrapper.clientWidth / videoWrapper.clientHeight; let w, h; if (wRatio > vRatio) { h = videoWrapper.clientHeight; w = h * vRatio; } else { w = videoWrapper.clientWidth; h = w / vRatio; } canvasElement.style.width = w + 'px'; canvasElement.style.height = h + 'px'; canvasElement.width = videoElement.videoWidth; canvasElement.height = videoElement.videoHeight; gridOverlay.style.width = w + 'px'; gridOverlay.style.height = h + 'px'; }
        window.addEventListener('resize', resizeCanvas);

        async function startCameraAndAI() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: {ideal: 640}, height: {ideal: 480} } });
                videoElement.srcObject = stream; await new Promise(r => videoElement.onloadedmetadata = r); videoElement.play();
                if(!pose) { pose = new Pose({locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/pose@0.5.1635988162/${file}`}); pose.setOptions({modelComplexity: 1, smoothLandmarks: true, minDetectionConfidence: 0.5, minTrackingConfidence: 0.5}); pose.onResults(onResults); }
                processFrame();
            } catch(e) { alert("Camera Error: " + e.message); showScreen('dashboard'); }
        }
        async function processFrame() { if(!isPlaying || isPaused) { if(isPlaying) requestAnimationFrame(processFrame); return; } await pose.send({image: videoElement}); requestAnimationFrame(processFrame); }
        function stopCamera() { if (videoElement.srcObject) { videoElement.srcObject.getTracks().forEach(track => track.stop()); videoElement.srcObject = null; } if(animationFrameId) cancelAnimationFrame(animationFrameId); isPlaying = false; }
        function returnToDashboard() { stopCamera(); document.getElementById('summary-overlay').classList.add('hidden'); document.getElementById('pause-overlay').classList.add('hidden'); document.getElementById('exit-overlay').classList.add('hidden'); showScreen('dashboard'); }
        function safeBind(id, event, handler) { const el = document.getElementById(id); if(el) el.addEventListener(event, handler); }

        safeBind('btn-logout', 'click', () => { window.location.href = 'logout.php'; });
        safeBind('btn-stop-game', 'click', () => document.getElementById('exit-overlay').classList.remove('hidden'));
        
        safeBind('btn-close-summary', 'click', saveHistoryData);
        safeBind('btn-save-summary', 'click', () => {
            let courseName = MODE === 'office' ? (selectedOfficeCourse.length === 5 ? 'เต็มรูปแบบ' : (selectedOfficeCourse.length === 3 ? 'แก้ปวดคอ' : 'แก้ปวดบ่า')) : (strokeTargetArm === 'left' ? 'แขนซ้าย' : (strokeTargetArm === 'right' ? 'แขนขวา' : 'สองข้าง'));
            saveHistoryData(MODE, score, courseName);
        });

        safeBind('btn-discard-summary', 'click', returnToDashboard);
        safeBind('btn-pause-game', 'click', () => { isPaused = true; document.getElementById('pause-overlay').classList.remove('hidden'); });
        safeBind('btn-resume', 'click', () => { isPaused = false; document.getElementById('pause-overlay').classList.add('hidden'); lastOfficeFrameTime = Date.now(); });
        safeBind('btn-exit-pause', 'click', returnToDashboard);
        safeBind('btn-cancel-exit', 'click', () => document.getElementById('exit-overlay').classList.add('hidden'));
        safeBind('btn-confirm-exit', 'click', () => { document.getElementById('exit-overlay').classList.add('hidden'); endGame(); });
        safeBind('btn-settings', 'click', () => { loadSettings(); settingsOverlay.classList.remove('hidden'); });
        safeBind('btn-cancel-settings', 'click', () => settingsOverlay.classList.add('hidden'));
        safeBind('btn-save-settings', 'click', saveSettings);
        
        const holdSlider = document.getElementById('setting-hold');
        if(holdSlider) holdSlider.addEventListener('input', (e) => document.getElementById('hold-val').innerText = (e.target.value/30).toFixed(1)+"s");

        loadSettings();
        initVoices();
        if(loggedInUser) { loadHistoryData(); }
    </script>
</body>
</html>