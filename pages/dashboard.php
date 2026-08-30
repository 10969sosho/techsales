<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/layout_sales.php';

$userId = $_SESSION['user_id'];

// --- Stat Queries ---
$totalLeads = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ?", [$userId]);
$totalRaw = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'raw'", [$userId]);
$totalOnMeeting = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'on_meeting'", [$userId]);
$totalApproved = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'approved'", [$userId]);
$totalPaid = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'paid'", [$userId]);

// Revenue: sum project_value for approved + paid
$estimasiRevenue = count_rows(
    "SELECT COALESCE(SUM(project_value), 0) FROM leads WHERE user_id = ? AND status IN ('approved', 'paid')",
    [$userId]
);

// Commission: calculate for each approved/paid lead
$commissionLeads = fetchAll(
    "SELECT project_value, is_serious FROM leads WHERE user_id = ? AND status IN ('approved', 'paid')",
    [$userId]
);
$estimasiKomisi = 0;
foreach ($commissionLeads as $cl) {
    $estimasiKomisi += calculateCommission($cl['project_value'], (bool)$cl['is_serious']);
}

// Recent 5 leads
$recentLeads = fetchAll(
    "SELECT id, company_name, pic, status, project_value, is_serious, created_at FROM leads WHERE user_id = ? ORDER BY created_at DESC LIMIT 5",
    [$userId]
);
?>

<!-- Dashboard Content -->
<div x-data="dashboard()" x-init="init()">

    <!-- Welcome & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Dashboard</h2>
            <p class="text-gray-500 text-sm mt-1">Selamat datang, <?= htmlspecialchars($user['name']) ?>! Berikut ringkasan leads Anda.</p>
        </div>
        <a href="lead-form.php" class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-purple-500 to-indigo-600 text-white px-5 py-2.5 rounded-xl font-semibold shadow hover:shadow-lg hover:from-purple-600 hover:to-indigo-700 transition-all text-sm whitespace-nowrap">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Lead
        </a>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">

        <!-- Total Leads -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalLeads ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Leads</p>
            </div>
        </div>

        <!-- Total RAW -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-gray-400 to-gray-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalRaw ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total RAW</p>
            </div>
        </div>

        <!-- Total ON MEETING -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-yellow-400 to-orange-500 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalOnMeeting ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total ON MEETING</p>
            </div>
        </div>

        <!-- Total APPROVED -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-green-400 to-emerald-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalApproved ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total APPROVED</p>
            </div>
        </div>

        <!-- Total PAID -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-blue-500 to-cyan-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalPaid ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total PAID</p>
            </div>
        </div>

        <!-- Estimasi Revenue -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow sm:col-span-2">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-gray-800 truncate"><?= formatRupiah($estimasiRevenue) ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Estimasi Revenue</p>
            </div>
        </div>

        <!-- Estimasi Komisi -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow sm:col-span-2">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-pink-500 to-rose-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-gray-800 truncate"><?= formatRupiah($estimasiKomisi) ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Estimasi Komisi</p>
            </div>
        </div>

    </div>

    <!-- Recent Leads Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="flex items-center justify-between p-4 sm:p-5 border-b border-gray-100">
            <h3 class="text-base sm:text-lg font-bold text-gray-800">Recent Leads</h3>
            <a href="leads.php" class="text-sm text-purple-600 hover:text-purple-800 font-semibold transition-colors">Lihat Semua &rarr;</a>
        </div>

        <?php if (empty($recentLeads)): ?>
            <div class="p-8 text-center">
                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                <p class="text-gray-500 text-sm">Belum ada leads.</p>
                <a href="lead-form.php" class="inline-flex items-center gap-2 mt-3 text-sm text-purple-600 hover:text-purple-800 font-semibold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Lead Pertama
                </a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="text-left px-4 sm:px-5 py-3 font-semibold text-gray-600 whitespace-nowrap">Company</th>
                            <th class="text-left px-4 sm:px-5 py-3 font-semibold text-gray-600 whitespace-nowrap">PIC</th>
                            <th class="text-left px-4 sm:px-5 py-3 font-semibold text-gray-600 whitespace-nowrap">Status</th>
                            <th class="text-right px-4 sm:px-5 py-3 font-semibold text-gray-600 whitespace-nowrap">Project Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($recentLeads as $lead): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 sm:px-5 py-3 font-medium text-gray-800 whitespace-nowrap">
                                    <?= htmlspecialchars($lead['company_name']) ?>
                                    <?php if ($lead['is_serious']): ?>
                                        <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700">Serious</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 sm:px-5 py-3 text-gray-600 whitespace-nowrap"><?= htmlspecialchars($lead['pic']) ?></td>
                                <td class="px-4 sm:px-5 py-3 whitespace-nowrap"><?= getStatusBadge($lead['status']) ?></td>
                                <td class="px-4 sm:px-5 py-3 text-right font-medium text-gray-800 whitespace-nowrap"><?= formatRupiah($lead['project_value']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function dashboard() {
    return {
        init() {
            // Dashboard initialized
        }
    }
}
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
