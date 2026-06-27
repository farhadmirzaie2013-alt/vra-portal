<?php
require_once 'config.php';
requireAdmin();

$conn = getDB();
$requests = $conn->query("
    SELECT r.*, u.fullname, u.username, u.email 
    FROM vm_requests r 
    JOIN users u ON r.user_id = u.id 
    ORDER BY 
        CASE r.status WHEN 'pending' THEN 1 ELSE 2 END,
        r.created_at DESC
");

$stats = [
    'total' => $conn->query("SELECT COUNT(*) c FROM vm_requests")->fetch_assoc()['c'],
    'pending' => $conn->query("SELECT COUNT(*) c FROM vm_requests WHERE status='pending'")->fetch_assoc()['c'],
    'approved' => $conn->query("SELECT COUNT(*) c FROM vm_requests WHERE status IN ('approved','deployed')")->fetch_assoc()['c'],
    'failed' => $conn->query("SELECT COUNT(*) c FROM vm_requests WHERE status IN ('rejected','failed')")->fetch_assoc()['c'],
    'users' => $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'],
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>پنل ادمین | VRA Portal</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Vazirmatn', sans-serif; }
        .modal { display: none; }
        .modal.show { display: flex; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-gradient-to-b from-slate-900 to-slate-800 text-white min-h-screen fixed right-0 top-0">
            <div class="p-6 border-b border-slate-700">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">👑</span>
                    <div>
                        <h2 class="text-lg font-bold">پنل مدیریت</h2>
                        <p class="text-xs text-slate-400">VRA Admin</p>
                    </div>
                </div>
            </div>
            <nav class="p-4 space-y-2">
                <a href="admin.php" class="flex items-center gap-3 p-3 rounded-lg bg-gradient-to-r from-purple-600 to-pink-600">
                    📋 مدیریت درخواست‌ها
                </a>
                <a href="users.php" class="flex items-center gap-3 p-3 rounded-lg hover:bg-slate-800">
                    👥 مدیریت کاربران
                </a>
                <div class="pt-4 mt-4 border-t border-slate-700">
                    <div class="px-3 py-2 text-sm text-slate-400">
                        <p>ادمین: <span class="text-white font-bold"><?= htmlspecialchars($_SESSION['fullname']) ?></span></p>
                    </div>
                    <a href="logout.php" class="flex items-center gap-3 p-3 rounded-lg hover:bg-red-600 text-red-400 hover:text-white">
                        🚪 خروج
                    </a>
                </div>
            </nav>
        </aside>

        <main class="flex-1 mr-64 p-8">
            <h1 class="text-3xl font-bold text-slate-800 mb-2">داشبورد مدیریت</h1>
            <p class="text-slate-500 mb-8">مدیریت درخواست‌های ساخت ماشین مجازی</p>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-2xl p-5 shadow-lg">
                    <p class="text-blue-100 text-sm">کل درخواست‌ها</p>
                    <p class="text-3xl font-bold mt-2"><?= $stats['total'] ?></p>
                </div>
                <div class="bg-gradient-to-br from-yellow-500 to-orange-500 text-white rounded-2xl p-5 shadow-lg">
                    <p class="text-yellow-100 text-sm">در انتظار</p>
                    <p class="text-3xl font-bold mt-2"><?= $stats['pending'] ?></p>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-emerald-600 text-white rounded-2xl p-5 shadow-lg">
                    <p class="text-green-100 text-sm">تایید شده</p>
                    <p class="text-3xl font-bold mt-2"><?= $stats['approved'] ?></p>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-pink-600 text-white rounded-2xl p-5 shadow-lg">
                    <p class="text-red-100 text-sm">رد/ناموفق</p>
                    <p class="text-3xl font-bold mt-2"><?= $stats['failed'] ?></p>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-indigo-600 text-white rounded-2xl p-5 shadow-lg">
                    <p class="text-purple-100 text-sm">کاربران</p>
                    <p class="text-3xl font-bold mt-2"><?= $stats['users'] ?></p>
                </div>
            </div>

            <!-- Requests Table -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-slate-800">لیست درخواست‌ها</h2>
                    <button onclick="location.reload()" class="text-sm bg-slate-100 hover:bg-slate-200 px-4 py-2 rounded-lg transition">
                        🔄 بروزرسانی
                    </button>
                </div>

                <?php if ($requests->num_rows === 0): ?>
                    <div class="text-center py-12 text-slate-400">
                        <p class="text-6xl mb-4">📭</p>
                        <p>هنوز درخواستی ثبت نشده است</p>
                    </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-right">
                        <thead class="bg-slate-50 text-slate-600 text-sm">
                            <tr>
                                <th class="p-3">#</th>
                                <th class="p-3">کاربر</th>
                                <th class="p-3">نام VM</th>
                                <th class="p-3">منابع</th>
                                <th class="p-3">تمپلیت</th>
                                <th class="p-3">وضعیت</th>
                                <th class="p-3">تاریخ</th>
                                <th class="p-3">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($r = $requests->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-3 font-mono text-sm">#<?= $r['id'] ?></td>
                                <td class="p-3">
                                    <p class="font-bold"><?= htmlspecialchars($r['fullname']) ?></p>
                                    <p class="text-xs text-slate-500"><?= htmlspecialchars($r['username']) ?></p>
                                </td>
                                <td class="p-3 font-bold text-indigo-600"><?= htmlspecialchars($r['vm_name']) ?></td>
                                <td class="p-3 text-sm">
                                    <div class="space-y-1">
                                        <div>🔧 <?= $r['cpu'] ?> CPU</div>
                                        <div>💾 <?= $r['ram'] ?> GB RAM</div>
                                        <div>💿 <?= $r['storage'] ?> GB Disk</div>
                                        <?php if ($r['add_extra_disk']): ?>
                                            <div class="text-green-600">➕ <?= $r['extra_disk_size'] ?> GB Disk 2</div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="p-3 text-sm"><?= htmlspecialchars($r['os_template']) ?></td>
                                <td class="p-3">
                                    <?php
                                    $badges = [
                                        'pending' => ['⏳ در انتظار', 'bg-yellow-100 text-yellow-700'],
                                        'approved' => ['✅ تایید شده', 'bg-green-100 text-green-700'],
                                        'rejected' => ['❌ رد شده', 'bg-red-100 text-red-700'],
                                        'deployed' => ['🚀 آماده', 'bg-blue-100 text-blue-700'],
                                        'failed' => ['⚠️ ناموفق', 'bg-red-100 text-red-700']
                                    ];
                                    $b = $badges[$r['status']] ?? ['?','bg-gray-100'];
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold <?= $b[1] ?>"><?= $b[0] ?></span>
                                    <?php if ($r['admin_note']): ?>
                                        <button onclick='alert(<?= json_encode($r["admin_note"]) ?>)' class="block text-xs text-indigo-600 hover:underline mt-1">📝 یادداشت</button>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 text-xs text-slate-500"><?= date('Y/m/d H:i', strtotime($r['created_at'])) ?></td>
                                <td class="p-3">
                                    <div class="flex flex-col gap-2">
                                        <button onclick='showDetails(<?= json_encode($r) ?>)' 
                                            class="bg-indigo-100 text-indigo-700 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-indigo-200 transition">
                                            👁️ جزئیات
                                        </button>
                                        <?php if ($r['status'] === 'pending'): ?>
                                            <button onclick="approveReq(<?= $r['id'] ?>)" 
                                                class="bg-green-500 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-green-600 transition">
                                                ✅ تایید
                                            </button>
                                            <button onclick="rejectReq(<?= $r['id'] ?>)" 
                                                class="bg-red-500 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-red-600 transition">
                                                ❌ رد
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Details Modal -->
    <div id="detailsModal" class="modal fixed inset-0 bg-black/50 z-50 items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold text-slate-800">جزئیات درخواست</h3>
                <button onclick="closeModal('detailsModal')" class="text-3xl text-slate-400 hover:text-slate-600">×</button>
            </div>
            <div id="detailsContent" class="space-y-4"></div>
            <!-- دکمه‌های تایید و رد داخل Modal -->
            <div id="detailsActions" class="mt-6 pt-6 border-t border-slate-200"></div>
        </div>
    </div>

    <!-- Loading Modal -->
    <div id="loadingModal" class="modal fixed inset-0 bg-black/50 z-50 items-center justify-center">
        <div class="bg-white rounded-2xl p-8 text-center">
            <div class="inline-block w-12 h-12 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
            <p class="mt-4 text-slate-700 font-bold">در حال ارسال به vRA...</p>
            <p class="text-sm text-slate-500 mt-1">لطفاً صبر کنید</p>
        </div>
    </div>

    <script>
    function showModal(id) { document.getElementById(id).classList.add('show'); }
    function closeModal(id) { document.getElementById(id).classList.remove('show'); }

    function showDetails(r) {
        // بخش دیسک دوم
        let extraDiskHTML = '';
        if (r.add_extra_disk == 1) {
            extraDiskHTML = `
                <div class="bg-green-50 border border-green-300 p-5 rounded-2xl">
                    <div class="flex items-center gap-3">
                        <span class="text-3xl">💾</span>
                        <div>
                            <p class="font-bold text-green-800">دیسک دوم (اضافی)</p>
                            <p class="text-2xl font-bold text-green-700">${r.extra_disk_size} GB</p>
                        </div>
                    </div>
                </div>`;
        } else {
            extraDiskHTML = `
                <div class="bg-slate-100 border border-slate-200 p-4 rounded-2xl text-slate-500 text-center">
                    دیسک دوم درخواست نشده است
                </div>`;
        }

        // محتوای جزئیات
        const html = `
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-slate-50 p-4 rounded-xl">
                    <p class="text-xs text-slate-500">شناسه درخواست</p>
                    <p class="font-mono font-bold text-lg">#${r.id}</p>
                </div>
                <div class="bg-slate-50 p-4 rounded-xl">
                    <p class="text-xs text-slate-500">درخواست‌دهنده</p>
                    <p class="font-bold">${r.fullname}</p>
                    <p class="text-xs text-slate-500">${r.email || ''}</p>
                </div>
            </div>

            <div class="bg-indigo-50 border border-indigo-200 p-5 rounded-2xl">
                <p class="text-xs text-indigo-500 mb-1">نام VM درخواستی</p>
                <p class="font-bold text-indigo-700 text-2xl">${r.vm_name}</p>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div class="bg-blue-50 p-4 rounded-xl text-center">
                    <p class="text-blue-600 text-sm">🔧 CPU</p>
                    <p class="text-3xl font-bold">${r.cpu}</p>
                    <p class="text-xs text-blue-500">Core</p>
                </div>
                <div class="bg-purple-50 p-4 rounded-xl text-center">
                    <p class="text-purple-600 text-sm">💾 RAM</p>
                    <p class="text-3xl font-bold">${r.ram}</p>
                    <p class="text-xs text-purple-500">GB</p>
                </div>
                <div class="bg-amber-50 p-4 rounded-xl text-center">
                    <p class="text-amber-600 text-sm">💿 دیسک اصلی</p>
                    <p class="text-3xl font-bold">${r.storage}</p>
                    <p class="text-xs text-amber-500">GB</p>
                </div>
            </div>

            ${extraDiskHTML}

            <div class="bg-slate-50 p-4 rounded-xl">
                <p class="text-xs text-slate-500 mb-1">تمپلیت</p>
                <p class="font-bold">${r.os_template}</p>
            </div>

            ${r.description ? `
            <div class="bg-slate-50 p-4 rounded-xl">
                <p class="text-xs text-slate-500 mb-1">توضیحات کاربر</p>
                <p>${r.description}</p>
            </div>` : ''}

            ${r.vra_deployment_id ? `
            <div class="bg-blue-50 p-4 rounded-xl">
                <p class="text-xs text-blue-600 mb-1">Deployment ID</p>
                <p class="font-mono text-sm break-all">${r.vra_deployment_id}</p>
            </div>` : ''}

            ${r.admin_note ? `
            <div class="bg-yellow-50 border border-yellow-300 p-4 rounded-xl">
                <p class="text-yellow-700 font-bold mb-1">📝 یادداشت ادمین</p>
                <p class="text-sm">${r.admin_note}</p>
            </div>` : ''}

            <div class="text-xs text-slate-400 text-center">
                ثبت شده: ${new Date(r.created_at).toLocaleString('fa-IR')}
            </div>
        `;

        document.getElementById('detailsContent').innerHTML = html;

        // دکمه‌های تایید و رد (فقط برای درخواست‌های pending)
        let actionsHTML = '';
        if (r.status === 'pending') {
            actionsHTML = `
                <div class="flex gap-3">
                    <button onclick="closeModal('detailsModal'); approveReq(${r.id})" 
                        class="flex-1 bg-green-500 text-white py-3 rounded-xl font-bold text-lg hover:bg-green-600 transition">
                        ✅ تایید و ارسال به vRA
                    </button>
                    <button onclick="closeModal('detailsModal'); rejectReq(${r.id})" 
                        class="flex-1 bg-red-500 text-white py-3 rounded-xl font-bold text-lg hover:bg-red-600 transition">
                        ❌ رد درخواست
                    </button>
                </div>
            `;
        } else {
            let statusText = {
                'approved': '✅ این درخواست قبلاً تایید شده است',
                'rejected': '❌ این درخواست رد شده است',
                'deployed': '🚀 این VM ساخته شده است',
                'failed': '⚠️ ساخت این VM ناموفق بوده است'
            };
            actionsHTML = `
                <div class="text-center py-3 text-slate-500 font-bold rounded-xl bg-slate-100">
                    ${statusText[r.status] || r.status}
                </div>
            `;
        }
        document.getElementById('detailsActions').innerHTML = actionsHTML;

        showModal('detailsModal');
    }

    // تایید درخواست
    async function approveReq(id) {
        if (!confirm('آیا از تایید این درخواست و ارسال به vRA مطمئن هستید؟')) return;
        
        showModal('loadingModal');
        try {
            const res = await fetch('api/approve_request.php', {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({id})
            });
            const data = await res.json();
            closeModal('loadingModal');
            
            if (data.success) {
                alert('✅ ' + data.message);
                location.reload();
            } else {
                alert('❌ خطا:\n\n' + data.message);
            }
        } catch (e) {
            closeModal('loadingModal');
            alert('خطا در ارتباط: ' + e.message);
        }
    }

    // رد درخواست
    async function rejectReq(id) {
        const note = prompt('📝 دلیل رد درخواست را بنویسید:');
        if (note === null) return; // کاربر Cancel زد
        if (!note.trim()) {
            alert('لطفاً دلیل رد را بنویسید');
            return;
        }
        
        try {
            const res = await fetch('api/reject_request.php', {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({id, note})
            });
            const data = await res.json();
            if (data.success) {
                alert('✅ درخواست رد شد');
                location.reload();
            } else {
                alert('❌ ' + data.message);
            }
        } catch (e) {
            alert('خطا: ' + e.message);
        }
    }
    </script>
</body>
</html>