<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $conn = getDB();
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];
        header("Location: " . ($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php'));
        exit;
    } else {
        $error = 'نام کاربری یا رمز عبور اشتباه است';
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ورود | VRA Portal</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Vazirmatn', sans-serif; }
        .gradient-bg {
            background: linear-gradient(135deg, #1e3a8a 0%, #312e81 50%, #4c1d95 100%);
        }
        .animated-bg::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 119, 198, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 40% 20%, rgba(120, 219, 226, 0.2) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-20px, -20px) scale(1.05); }
        }
        .glass {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
        }
        .input-glow:focus {
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2);
            border-color: #6366f1;
        }
    </style>
</head>
<body class="gradient-bg animated-bg min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    
    <div class="relative z-10 w-full max-w-md">
        <!-- لوگو -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-white/20 backdrop-blur rounded-2xl mb-4 shadow-2xl">
                <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">VRA Portal</h1>
            <p class="text-blue-200">سیستم مدیریت درخواست ماشین مجازی</p>
        </div>

        <!-- فرم لاگین -->
        <div class="glass rounded-3xl shadow-2xl p-8">
            <h2 class="text-2xl font-bold text-slate-800 mb-6 text-center">ورود به سیستم</h2>
            
            <?php if ($error): ?>
                <div class="bg-red-50 border-r-4 border-red-500 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">نام کاربری</label>
                    <div class="relative">
                        <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400">
                            👤
                        </span>
                        <input type="text" name="username" required 
                            class="input-glow w-full pr-12 pl-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none transition" 
                            placeholder="نام کاربری">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">رمز عبور</label>
                    <div class="relative">
                        <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400">
                            🔒
                        </span>
                        <input type="password" name="password" required 
                            class="input-glow w-full pr-12 pl-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none transition" 
                            placeholder="رمز عبور">
                    </div>
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white py-3.5 rounded-xl font-bold text-lg hover:shadow-xl hover:scale-[1.02] transition-all mt-4">
                    ورود به سیستم
                </button>
            </form>
        </div>

        <div class="text-center mt-8 text-blue-200 text-sm">
            VMware vRealize Automation Portal
        </div>
    </div>
</body>
</html>