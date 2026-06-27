<?php
require_once 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>درخواست جدید | VRA Portal</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Vazirmatn', sans-serif; }
        .template-card { transition: all 0.2s; cursor: pointer; }
        .template-card:hover { transform: translateY(-2px); }
        .template-card.selected { border-color: #6366f1; background: #eef2ff; }
        .loader { border: 3px solid #e5e7eb; border-top-color: #6366f1; border-radius: 50%; width: 30px; height: 30px; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .extra-disk-section { transition: all 0.3s ease; }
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
                <a href="dashboard.php" class="flex items-center gap-3 p-3 rounded-lg hover:bg-slate-800">📊 داشبورد</a>
                <a href="new_request.php" class="flex items-center gap-3 p-3 rounded-lg bg-gradient-to-r from-indigo-600 to-purple-600">➕ درخواست جدید</a>
                <a href="logout.php" class="flex items-center gap-3 p-3 rounded-lg hover:bg-red-600 text-red-400 hover:text-white mt-8">🚪 خروج</a>
            </nav>
        </aside>

        <main class="flex-1 mr-64 p-8">
            <h1 class="text-3xl font-bold text-slate-800 mb-2">درخواست ساخت ماشین مجازی</h1>
            <p class="text-slate-500 mb-8">یک تمپلیت انتخاب کنید و مشخصات را وارد کنید</p>

            <form id="vmForm" class="space-y-6">
                <!-- Step 1: Template Selection -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 bg-indigo-600 text-white rounded-lg flex items-center justify-center text-sm">1</span>
                        انتخاب تمپلیت (سیستم عامل)
                    </h2>
                    <div id="templatesContainer" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="col-span-3 flex items-center justify-center py-8">
                            <div class="loader"></div>
                            <span class="mr-3 text-slate-500">در حال دریافت تمپلیت‌ها...</span>
                        </div>
                    </div>
                    <input type="hidden" id="blueprintId" name="blueprintId" required>
                    <input type="hidden" id="osTemplate" name="osTemplate">
                </div>

                <!-- Step 2: VM Info -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 bg-indigo-600 text-white rounded-lg flex items-center justify-center text-sm">2</span>
                        مشخصات VM
                    </h2>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                نام VM * <span class="text-xs text-slate-500">(۳ تا ۱۵ کاراکتر)</span>
                            </label>
                            <input type="text" name="vmName" required minlength="3" maxlength="15" 
                                class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none" 
                                placeholder="win22-test-01">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">توضیحات</label>
                            <input type="text" name="description" 
                                class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                <!-- Step 3: CPU & RAM -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 bg-indigo-600 text-white rounded-lg flex items-center justify-center text-sm">3</span>
                        منابع پردازشی
                    </h2>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                🔧 تعداد CPU * <span class="text-xs text-slate-500">(۱ تا ۱۶)</span>
                            </label>
                            <select name="cpu" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-white">
                                <option value="">انتخاب کنید</option>
                                <option value="1">1 Core</option>
                                <option value="2">2 Cores</option>
                                <option value="4">4 Cores</option>
                                <option value="8">8 Cores</option>
                                <option value="16">16 Cores</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                💾 مقدار RAM * <span class="text-xs text-slate-500">(۲ تا ۱۲۸ GB)</span>
                            </label>
                            <select name="ram" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-white">
                                <option value="">انتخاب کنید</option>
                                <option value="2">2 GB</option>
                                <option value="4">4 GB</option>
                                <option value="8">8 GB</option>
                                <option value="16">16 GB</option>
                                <option value="32">32 GB</option>
                                <option value="64">64 GB</option>
                                <option value="128">128 GB</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Storage -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 bg-indigo-600 text-white rounded-lg flex items-center justify-center text-sm">4</span>
                        فضای ذخیره‌سازی
                    </h2>
                    
                    <!-- Disk 1 (Boot) -->
                    <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4 mb-4">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-2xl">💿</span>
                            <h3 class="font-bold text-slate-800">دیسک اصلی (Boot Disk)</h3>
                            <span class="bg-blue-600 text-white text-xs px-2 py-0.5 rounded-full">اجباری</span>
                        </div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            سایز دیسک اصلی * <span class="text-xs text-slate-500">(۵۰ تا ۵۰۰ GB)</span>
                        </label>
                        <select name="storage" required class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-white">
                            <option value="">انتخاب کنید</option>
                            <option value="50">50 GB (پیش‌فرض)</option>
                            <option value="100">100 GB</option>
                            <option value="150">150 GB</option>
                            <option value="200">200 GB</option>
                            <option value="300">300 GB</option>
                            <option value="500">500 GB</option>
                        </select>
                    </div>

                    <!-- Toggle Extra Disk -->
                    <div class="bg-slate-50 rounded-xl p-4 mb-4">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" id="addExtraDisk" name="addExtraDisk" value="1" 
                                class="w-5 h-5 text-indigo-600 rounded" onchange="toggleExtraDisk()">
                            <span class="font-bold text-slate-700">➕ افزودن دیسک دوم (اختیاری)</span>
                        </label>
                    </div>

                    <!-- Disk 2 (Hidden initially) -->
                    <div id="extraDiskSection" class="extra-disk-section bg-green-50 border-2 border-green-200 rounded-xl p-4" style="display:none;">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-2xl">💾</span>
                            <h3 class="font-bold text-slate-800">دیسک دوم (Data Disk)</h3>
                            <span class="bg-green-600 text-white text-xs px-2 py-0.5 rounded-full">اضافی</span>
                        </div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            سایز دیسک دوم <span class="text-xs text-slate-500">(۱۰ تا ۱۰۰۰ GB)</span>
                        </label>
                        <select name="extraDiskSize" id="extraDiskSize" class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-white">
                            <option value="10">10 GB</option>
                            <option value="20">20 GB</option>
                            <option value="50">50 GB</option>
                            <option value="100">100 GB</option>
                            <option value="200">200 GB</option>
                            <option value="500">500 GB</option>
                            <option value="1000">1 TB (1000 GB)</option>
                        </select>
                    </div>
                </div>

                <!-- Step 5: Network -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 bg-indigo-600 text-white rounded-lg flex items-center justify-center text-sm">5</span>
                        تنظیمات شبکه
                    </h2>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">شبکه</label>
                            <select name="network" class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg bg-white">
                                <option value="prod">Production (Server Network)</option>
                                <option value="dev">Development</option>
                                <option value="test">Test</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">IP (اختیاری)</label>
                            <input type="text" name="ipAddress" class="w-full px-4 py-2.5 border-2 border-slate-200 rounded-lg" placeholder="خودکار">
                        </div>
                    </div>
                </div>

                <!-- Summary Box -->
                <div class="bg-gradient-to-r from-indigo-50 to-purple-50 border-2 border-indigo-200 rounded-2xl p-6">
                    <h3 class="font-bold text-slate-800 mb-3 flex items-center gap-2">
                        <span>📋</span> خلاصه درخواست
                    </h3>
                    <div id="summary" class="text-sm text-slate-600">
                        لطفاً فرم را پر کنید تا خلاصه نمایش داده شود.
                    </div>
                </div>

                <button type="submit" id="submitBtn" 
                    class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white py-4 rounded-xl font-bold text-lg hover:shadow-xl transition">
                    📤 ثبت درخواست
                </button>
            </form>
        </main>
    </div>

    <!-- Modal -->
    <div id="modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-8 max-w-md w-full text-center">
            <div id="modalIcon" class="w-20 h-20 mx-auto mb-4 rounded-full flex items-center justify-center text-4xl"></div>
            <h3 id="modalTitle" class="text-2xl font-bold mb-2"></h3>
            <p id="modalMsg" class="text-slate-600 mb-6 whitespace-pre-line"></p>
            <button onclick="document.getElementById('modal').classList.add('hidden')" 
                class="w-full bg-indigo-600 text-white py-3 rounded-lg font-bold hover:bg-indigo-700">بستن</button>
        </div>
    </div>

    <script>
    function toggleExtraDisk() {
        const section = document.getElementById('extraDiskSection');
        const checkbox = document.getElementById('addExtraDisk');
        section.style.display = checkbox.checked ? 'block' : 'none';
        updateSummary();
    }

    // Load templates
    fetch('api/get_templates.php')
        .then(r => r.json())
        .then(data => {
            const c = document.getElementById('templatesContainer');
            if (!data.success || data.templates.length === 0) {
                c.innerHTML = '<div class="col-span-3 text-center py-8 text-red-500">⚠️ هیچ تمپلیتی یافت نشد</div>';
                return;
            }
            c.innerHTML = data.templates.map(t => `
                <div class="template-card border-2 border-slate-200 rounded-xl p-4" 
                     data-id="${t.id}" data-name="${t.name}">
                    <div class="text-3xl mb-2">🖥️</div>
                    <h3 class="font-bold text-slate-800">${t.name}</h3>
                    <p class="text-xs text-slate-500 mt-1">${t.description || 'تمپلیت vRA'}</p>
                </div>
            `).join('');
            
            document.querySelectorAll('.template-card').forEach(card => {
                card.addEventListener('click', () => {
                    document.querySelectorAll('.template-card').forEach(c => c.classList.remove('selected'));
                    card.classList.add('selected');
                    document.getElementById('blueprintId').value = card.dataset.id;
                    document.getElementById('osTemplate').value = card.dataset.name;
                    updateSummary();
                });
            });
        })
        .catch(err => {
            document.getElementById('templatesContainer').innerHTML = 
                '<div class="col-span-3 text-center py-8 text-red-500">❌ خطا: ' + err.message + '</div>';
        });

    function updateSummary() {
        const form = document.getElementById('vmForm');
        const fd = new FormData(form);
        const tmpl = document.getElementById('osTemplate').value;
        const name = fd.get('vmName') || '---';
        const cpu = fd.get('cpu') || '?';
        const ram = fd.get('ram') || '?';
        const disk1 = fd.get('storage') || '?';
        const hasDisk2 = document.getElementById('addExtraDisk').checked;
        const disk2 = fd.get('extraDiskSize') || '0';
        
        let html = `
            <div class="grid grid-cols-2 gap-3">
                <div>📌 <b>تمپلیت:</b> ${tmpl || '---'}</div>
                <div>📛 <b>نام VM:</b> ${name}</div>
                <div>🔧 <b>CPU:</b> ${cpu} Cores</div>
                <div>💾 <b>RAM:</b> ${ram} GB</div>
                <div>💿 <b>دیسک ۱:</b> ${disk1} GB</div>
                <div>💾 <b>دیسک ۲:</b> ${hasDisk2 ? disk2 + ' GB' : 'ندارد'}</div>
            </div>
        `;
        document.getElementById('summary').innerHTML = html;
    }

    document.getElementById('vmForm').addEventListener('input', updateSummary);
    document.getElementById('vmForm').addEventListener('change', updateSummary);

    function showModal(success, title, msg) {
        const m = document.getElementById('modal');
        const icon = document.getElementById('modalIcon');
        icon.className = 'w-20 h-20 mx-auto mb-4 rounded-full flex items-center justify-center text-4xl ' + 
                         (success ? 'bg-green-100' : 'bg-red-100');
        icon.textContent = success ? '✅' : '❌';
        document.getElementById('modalTitle').textContent = title;
        document.getElementById('modalMsg').textContent = msg;
        m.classList.remove('hidden');
    }

    document.getElementById('vmForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!document.getElementById('blueprintId').value) {
            showModal(false, 'خطا', 'لطفا یک تمپلیت انتخاب کنید');
            return;
        }
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.textContent = '⏳ در حال ارسال...';
        
        const data = Object.fromEntries(new FormData(e.target));
        data.addExtraDisk = document.getElementById('addExtraDisk').checked ? 1 : 0;
        if (!data.addExtraDisk) data.extraDiskSize = 0;
        
        try {
            const res = await fetch('api/submit_request.php', {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if (result.success) {
                showModal(true, 'موفق!', 'درخواست شما با شماره ' + result.requestId + ' ثبت شد و در انتظار تایید ادمین است');
                e.target.reset();
                document.querySelectorAll('.template-card').forEach(c => c.classList.remove('selected'));
                document.getElementById('extraDiskSection').style.display = 'none';
                updateSummary();
            } else {
                showModal(false, 'خطا', result.message);
            }
        } catch (err) {
            showModal(false, 'خطا', 'خطا در ارتباط: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.textContent = '📤 ثبت درخواست';
        }
    });
    </script>
</body>
</html>