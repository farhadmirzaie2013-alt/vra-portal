<?php
require_once 'config.php';
requireAdmin();

$conn = getDB();
$msg = '';
$msgType = '';

// ============================================
// عملیات: اضافه کردن یوزر
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'add') {
        $username = trim($_POST['username']);
        $fullname = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $password = $_POST['password'];
        
        if (strlen($password) < 6) {
            $msg = 'رمز عبور حداقل ۶ کاراکتر باشد';
            $msgType = 'err';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, fullname, email, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $hash, $fullname, $email, $role);
            if ($stmt->execute()) {
                $msg = '✅ کاربر با موفقیت اضافه شد';
                $msgType = 'ok';
            } else {
                $msg = '❌ خطا: ' . ($conn->errno === 1062 ? 'این نام کاربری قبلاً ثبت شده' : $conn->error);
                $msgType = 'err';
            }
        }
    }
    
    elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $fullname = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        
        if (!empty($_POST['password'])) {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, role=?, password=? WHERE id=?");
            $stmt->bind_param("ssssi", $fullname, $email, $role, $hash, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $fullname, $email, $role, $id);
        }
        
        if ($stmt->execute()) {
            $msg = '✅ کاربر با موفقیت ویرایش شد';
            $msgType = 'ok';
        } else {
            $msg = '❌ خطا: ' . $conn->error;
            $msgType = 'err';
        }
    }
    
    elseif ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($id == $_SESSION['user_id']) {
            $msg = '❌ نمی‌توانید حساب خودتان را حذف کنید';
            $msgType = 'err';
        } else {
            $conn->query("DELETE FROM users WHERE id = $id");
            $msg = '✅ کاربر حذف شد';
            $msgType = 'ok';
        }
    }
}

// گرفتن لیست یوزرها به همراه تعداد درخواست‌هاش
$users = $conn->query("
    SELECT u.*, 
        (SELECT COUNT(*) FROM vm_requests WHERE user_id = u.id) as request_count
    FROM users u 
    ORDER BY u.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مدیریت کاربران | VRA Portal</title>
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
                <a href="admin.php" class="flex items-center gap-3 p-3 rounded-lg hover:bg-slate-800">
                    📋 مدیریت درخواست‌ها
                </a>
                <a href="users.php" class="flex items-center gap-3 p-3 rounded-lg bg-gradient-to-r from-purple-600 to-pink-600">
                    👥 مدیریت کاربران
                </a>
                <div class="pt-4 mt-4 border-t border-slate-700">
                    <div class="px-3 py-2 text-sm text-slate-400">
                        <p>ادمین: <span class="text-white font-bold"><?= $_SESSION['fullname'] ?></span></p>
                    </div>
                    <a href="logout.php" class="flex items-center gap-3 p-3 rounded-lg hover:bg-red-600 text-red-400 hover:text-white">
                        🚪 خروج
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main -->
        <main class="flex-1 mr-64 p-8">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-slate-800">مدیریت کاربران</h1>
                    <p class="text-slate-500 mt-1">افزودن، ویرایش و حذف کاربران سیستم</p>
                </div>
                <button onclick="openAddModal()" class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-6 py-3 rounded-xl font-bold hover:shadow-xl transition">
                    + کاربر جدید
                </button>
            </div>

            <?php if ($msg): ?>
                <div class="<?= $msgType === 'ok' ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700' ?> border-r-4 px-4 py-3 rounded-lg mb-6">
                    <?= $msg ?>
                </div>
            <?php endif; ?>

            <!-- Users Table -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-right">
                        <thead class="bg-slate-50 text-slate-600 text-sm">
                            <tr>
                                <th class="p-3">#</th>
                                <th class="p-3">نام کاربری</th>
                                <th class="p-3">نام کامل</th>
                                <th class="p-3">ایمیل</th>
                                <th class="p-3">نقش</th>
                                <th class="p-3">درخواست‌ها</th>
                                <th class="p-3">تاریخ ثبت</th>
                                <th class="p-3">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($u = $users->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-3 font-mono text-sm text-slate-400">#<?= $u['id'] ?></td>
                                <td class="p-3 font-mono font-bold"><?= htmlspecialchars($u['username']) ?></td>
                                <td class="p-3"><?= htmlspecialchars($u['fullname']) ?></td>
                                <td class="p-3 text-sm text-slate-600"><?= htmlspecialchars($u['email']) ?></td>
                                <td class="p-3">
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="px-3 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-bold">👑 ادمین</span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-bold">👤 کاربر</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 text-center font-bold text-indigo-600"><?= $u['request_count'] ?></td>
                                <td class="p-3 text-sm text-slate-500"><?= date('Y/m/d', strtotime($u['created_at'])) ?></td>
                                <td class="p-3">
                                    <div class="flex gap-2">
                                        <button onclick='openEditModal(<?= json_encode($u) ?>)' class="bg-yellow-500 text-white px-3 py-1 rounded text-sm hover:bg-yellow-600">✏️</button>
                                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" onsubmit="return confirm('آیا از حذف این کاربر مطمئنید؟')" class="inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="bg-red-500 text-white px-3 py-1 rounded text-sm hover:bg-red-600">🗑️</button>
                                        </form>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400">(شما)</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal fixed inset-0 bg-black/50 z-50 items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-8 max-w-md w-full">
            <h3 class="text-2xl font-bold text-slate-800 mb-6">➕ افزودن کاربر جدید</h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">نام کاربری *</label>
                    <input type="text" name="username" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">نام کامل *</label>
                    <input type="text" name="fullname" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">ایمیل</label>
                    <input type="email" name="email" class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">رمز عبور * (حداقل ۶ کاراکتر)</label>
                    <input type="password" name="password" required minlength="6" class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">نقش *</label>
                    <select name="role" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-white">
                        <option value="user">👤 کاربر عادی</option>
                        <option value="admin">👑 ادمین</option>
                    </select>
                </div>
                <div class="flex gap-3 pt-4">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white py-3 rounded-lg font-bold hover:bg-indigo-700">ذخیره</button>
                    <button type="button" onclick="closeModal('addModal')" class="px-6 py-3 border-2 border-slate-300 rounded-lg font-bold hover:bg-slate-50">لغو</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal fixed inset-0 bg-black/50 z-50 items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-8 max-w-md w-full">
            <h3 class="text-2xl font-bold text-slate-800 mb-6">✏️ ویرایش کاربر</h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">نام کاربری</label>
                    <input type="text" id="edit_username" disabled class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-slate-100 text-slate-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">نام کامل *</label>
                    <input type="text" name="fullname" id="edit_fullname" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">ایمیل</label>
                    <input type="email" name="email" id="edit_email" class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">رمز عبور جدید (در صورت تغییر)</label>
                    <input type="password" name="password" minlength="6" placeholder="خالی بگذارید اگر نمی‌خواهید تغییر کند" class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">نقش *</label>
                    <select name="role" id="edit_role" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-white">
                        <option value="user">👤 کاربر عادی</option>
                        <option value="admin">👑 ادمین</option>
                    </select>
                </div>
                <div class="flex gap-3 pt-4">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white py-3 rounded-lg font-bold hover:bg-indigo-700">ذخیره تغییرات</button>
                    <button type="button" onclick="closeModal('editModal')" class="px-6 py-3 border-2 border-slate-300 rounded-lg font-bold hover:bg-slate-50">لغو</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('show');
        }
        function openEditModal(user) {
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_fullname').value = user.fullname || '';
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_role').value = user.role;
            document.getElementById('editModal').classList.add('show');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }
    </script>
</body>
</html>