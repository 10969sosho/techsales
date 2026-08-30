<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../../includes/layout_admin.php';

// --- Stat Queries ---

// Total Sales (users with role='sales')
$totalSales = count_rows("SELECT COUNT(*) FROM users WHERE role = 'sales'");

// Total Leads (all leads)
$totalLeads = count_rows("SELECT COUNT(*) FROM leads");

// Total Revenue (sum project_value for approved + paid)
$totalRevenue = count_rows(
    "SELECT COALESCE(SUM(project_value), 0) FROM leads WHERE status IN ('approved', 'paid')"
);

// Total Komisi (sum commission_payments.amount for pending + paid)
$totalKomisi = count_rows(
    "SELECT COALESCE(SUM(amount), 0) FROM commission_payments WHERE status IN ('pending', 'paid')"
);

// --- Sales Performance Data ---
$salesUsers = fetchAll("SELECT id, name, email FROM users WHERE role = 'sales' ORDER BY name ASC");

$salesPerformance = [];
foreach ($salesUsers as $su) {
    $uid = $su['id'];

    // Lead counts by status
    $totalLeadsByUser = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ?", [$uid]);
    $rawCount = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'raw'", [$uid]);
    $onMeetingCount = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'on_meeting'", [$uid]);
    $approvedCount = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'approved'", [$uid]);
    $paidCount = count_rows("SELECT COUNT(*) FROM leads WHERE user_id = ? AND status = 'paid'", [$uid]);

    // Revenue for this sales
    $revenue = count_rows(
        "SELECT COALESCE(SUM(project_value), 0) FROM leads WHERE user_id = ? AND status IN ('approved', 'paid')",
        [$uid]
    );

    // Commission for this sales
    $commission = count_rows(
        "SELECT COALESCE(SUM(amount), 0) FROM commission_payments WHERE user_id = ? AND status IN ('pending', 'paid')",
        [$uid]
    );

    $salesPerformance[] = [
        'id'              => $su['id'],
        'name'            => $su['name'],
        'total_leads'     => $totalLeadsByUser,
        'raw'             => $rawCount,
        'on_meeting'      => $onMeetingCount,
        'approved'        => $approvedCount,
        'paid'            => $paidCount,
        'revenue'         => $revenue,
        'commission'      => $commission,
    ];
}
?>

<div x-data="adminDashboard()" x-cloak>

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Admin Dashboard</h1>
            <p class="text-sm text-gray-500 mt-0.5">Ringkasan performa seluruh tim sales</p>
        </div>
        <div class="text-sm text-gray-400">
            <?= date('d M Y') ?>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">

        <!-- Total Sales -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-red-500 to-orange-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalSales ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Sales</p>
            </div>
        </div>

        <!-- Total Leads -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-2xl sm:text-3xl font-bold text-gray-800"><?= $totalLeads ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Leads</p>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-gray-800 truncate"><?= formatRupiah($totalRevenue) ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Revenue</p>
            </div>
        </div>

        <!-- Total Komisi -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-pink-500 to-rose-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-gray-800 truncate"><?= formatRupiah($totalKomisi) ?></p>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Komisi</p>
            </div>
        </div>

    </div>

    <!-- Sales Performance Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="flex items-center justify-between p-4 sm:p-5 border-b border-gray-100">
            <h3 class="text-base sm:text-lg font-bold text-gray-800">Sales Performance</h3>
            <span class="text-sm text-gray-400"><?= count($salesPerformance) ?> sales</span>
        </div>

        <?php if (empty($salesPerformance)): ?>
            <div class="p-8 text-center">
                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <p class="text-gray-500 font-medium">Belum ada data sales</p>
                <p class="text-gray-400 text-sm mt-1">Tambahkan user dengan role sales untuk melihat performa</p>
            </div>
        <?php else: ?>
            <!-- Mobile Card View -->
            <div class="lg:hidden divide-y divide-gray-100">
                <?php foreach ($salesPerformance as $sp): ?>
                    <div class="p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-gray-800"><?= htmlspecialchars($sp['name']) ?></p>
                                <p class="text-xs text-gray-400 mt-0.5">Leads: <?= $sp['total_leads'] ?></p>
                            </div>
                            <a href="sales-detail.php?id=<?= $sp['id'] ?>"
                               class="inline-flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                Detail
                            </a>
                        </div>
                        <div class="grid grid-cols-4 gap-2 text-center">
                            <div class="bg-gray-50 rounded-lg p-2">
                                <p class="text-sm font-bold text-gray-800"><?= $sp['raw'] ?></p>
                                <p class="text-[10px] text-gray-400 font-medium">RAW</p>
                            </div>
                            <div class="bg-yellow-50 rounded-lg p-2">
                                <p class="text-sm font-bold text-yellow-700"><?= $sp['on_meeting'] ?></p>
                                <p class="text-[10px] text-yellow-500 font-medium">MEETING</p>
                            </div>
                            <div class="bg-green-50 rounded-lg p-2">
                                <p class="text-sm font-bold text-green-700"><?= $sp['approved'] ?></p>
                                <p class="text-[10px] text-green-500 font-medium">APPROVED</p>
                            </div>
                            <div class="bg-blue-50 rounded-lg p-2">
                                <p class="text-sm font-bold text-blue-700"><?= $sp['paid'] ?></p>
                                <p class="text-[10px] text-blue-500 font-medium">PAID</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <div>
                                <span class="text-gray-400">Revenue: </span>
                                <span class="font-bold text-gray-800"><?= formatRupiah($sp['revenue']) ?></span>
                            </div>
                            <div>
                                <span class="text-gray-400">Komisi: </span>
                                <span class="font-bold text-purple-600"><?= formatRupiah($sp['commission']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="text-left px-5 py-3 font-semibold text-gray-600 whitespace-nowrap">Name</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600 whitespace-nowrap">Total Leads</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600 whitespace-nowrap">RAW</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600 whitespace-nowrap">ON MEETING</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600 whitespace-nowrap">APPROVED</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600 whitespace-nowrap">PAID</th>
                            <th class="text-right px-4 py-3 font-semibold text-gray-600 whitespace-nowrap">Revenue</th>
                            <th class="text-right px-4 py-3 font-semibold text-gray-600 whitespace-nowrap">Commission</th>
                            <th class="text-center px-5 py-3 font-semibold text-gray-600 whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($salesPerformance as $sp): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-5 py-3 font-medium text-gray-800 whitespace-nowrap">
                                    <?= htmlspecialchars($sp['name']) ?>
                                </td>
                                <td class="px-4 py-3 text-center font-semibold text-gray-800">
                                    <?= $sp['total_leads'] ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-100 text-gray-700 text-xs font-bold">
                                        <?= $sp['raw'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-yellow-100 text-yellow-700 text-xs font-bold">
                                        <?= $sp['on_meeting'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-green-100 text-green-700 text-xs font-bold">
                                        <?= $sp['approved'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-blue-100 text-blue-700 text-xs font-bold">
                                        <?= $sp['paid'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-gray-800 whitespace-nowrap">
                                    <?= formatRupiah($sp['revenue']) ?>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-purple-600 whitespace-nowrap">
                                    <?= formatRupiah($sp['commission']) ?>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <a href="sales-detail.php?id=<?= $sp['id'] ?>"
                                       class="inline-flex items-center gap-1.5 bg-red-500 hover:bg-red-600 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function adminDashboard() {
    return {
        init() {
            // Admin dashboard initialized
        }
    };
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_footer.php'; ?>
