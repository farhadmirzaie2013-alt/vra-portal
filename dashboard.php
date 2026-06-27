<?php
require_once 'config.php';
requireLogin();

$conn = getDB();
$uid = $_SESSION['user_id'];
$requests = $conn->query("SELECT * FROM vm_requests WHERE user_id = $uid ORDER BY created_at DESC");

$stats = [
    'total' => $conn->query("SELECT COUNT(*) c FROM vm_requests WHERE user_id=$uid")->fetch_assoc()['c'],
    'pending' => $conn->query("SELECT COUNT(*) c FROM vm_requests WHERE user_id=$uid AND status='pending'")->fetch_assoc()['c'],
    'approved' => $conn->query("SELECT COUNT(*) c FROM vm_requests WHERE user_id=$uid AND status IN ('approved','deployed')")->fetch_assoc()['c'],
    'rejected' => $conn->query("SELECT COUNT(*) c FROM vm_requests WHERE user_id=$uid AND status='rejected'")->fetch_assoc()['c'],
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>داشبورد | VRA Portal</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Vazirmatn', sans-serif; }
        .sidebar-link.active { background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 text-white min-h-screen fixed right-0 top-0">
            <div class="p-6 border-b border-slate-700">
                <h2 class="text-xl font-bold">VRA Portal</h2>
                <p class="text-sm text-slate-400">پنل کاربری</p>
            </div>
            <nav class="p-4 space-y-2">
                <a href="dashboard.php" class="sidebar-link active flex items-center gap-3 p-3 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    داشبورد
                </a>
                <a href="new_request.php" class="sidebar-link flex items-center gap-3 p-3 rounded-lg hover:bg-slate-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    درخواست جدید
                </a>
                <div class="pt-4 mt-4 border-t border-slate-700">
                    <div class="px-3 py-2 text-sm text-slate-400">
                        <p>کاربر: <span class="text-white font-bold"><?= $_SESSION['fullname'] ?></span></p>
                    </div>
                    <a href="logout.php" class="flex items-center gap-3 p-3 rounded-lg hover:bg-red-600 text-red-400 hover:text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        خروج
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main -->
        <main class="flex-1 mr-64 p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-slate-800">سلام، <?= $_SESSION['fullname'] ?> 👋</h1>
                <p class="text-slate-500 mt-1">خلاصه‌ای از درخواست‌های شما</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-slate-500 text-sm">کل درخواست‌ها</p>
                            <p class="text-3xl font-bold text-slate-800 mt-1"><?= $stats['total'] ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center text-blue-600 text-2xl">📊</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-slate-500 text-sm">در انتظار</p>
                            <p class="text-3xl font-bold text-yellow-600 mt-1"><?= $stats['pending'] ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center text-2xl">⏳</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-slate-500 text-sm">تایید شده</p>
                            <p class="text-3xl font-bold text-green-600 mt-1"><?= $stats['approved'] ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center text-2xl">✅</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-slate-500 text-sm">رد شده</p>
                            <p class="text-3xl font-bold text-red-600 mt-1"><?= $stats['rejected'] ?></p>
                        </div>
                        <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center text-2xl">❌</div>
                    </div>
                </div>
            </div>

            <!-- Recent Requests -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-slate-800">درخواست‌های من</h2>
                    <a href="new_request.php" class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-5 py-2.5 rounded-lg font-bold hover:shadow-lg transition">
                        + درخواست جدید
                    </a>
                </div>

                <?php if ($requests->num_rows === 0): ?>
                    <div class="text-center py-12 text-slate-400">
                        <p class="text-6xl mb-4">📭</p>
                        <p>هنوز درخواستی ثبت نکرده‌اید</p>
                    </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-right">
                        <thead class="bg-slate-50 text-slate-600 text-sm">
                            <tr>
                                <th class="p-3">نام VM</th>
                                <th class="p-3">منابع</th>
                                <th class="p-3">وضعیت</th>
                                <th class="p-3">تاریخ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($r = $requests->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-3 font-bold text-slate-800"><?= htmlspecialchars($r['vm_name']) ?></td>
                                <td class="p-3 text-slate-600 text-sm">
                                    <?= $r['cpu'] ?> CPU / <?= $r['ram'] ?>GB RAM / <?= $r['storage'] ?>GB
                                </td>
                                <td class="p-3">
                                    <?php
                                    $badges = [
                                        'pending' => ['در انتظار', 'bg-yellow-100 text-yellow-700'],
                                        'approved' => ['تایید شده', 'bg-green-100 text-green-700'],
                                        'rejected' => ['رد شده', 'bg-red-100 text-red-700'],
                                        'deployed' => ['آماده', 'bg-blue-100 text-blue-700'],
                                        'failed' => ['ناموفق', 'bg-red-100 text-red-700']
                                    ];
                                    $b = $badges[$r['status']] ?? ['نامشخص','bg-gray-100 text-gray-700'];
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold <?= $b[1] ?>"><?= $b[0] ?></span>
                                </td>
                                <td class="p-3 text-slate-500 text-sm"><?= date('Y/m/d H:i', strtotime($r['created_at'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>