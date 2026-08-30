<?php
$pageTitle = 'Detail Sales';
require_once __DIR__ . '/../../includes/layout_admin.php';

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    flash('error', 'Sales user tidak ditemukan.');
    header('Location: sales.php');
    exit;
}

// Fetch sales user info
$salesUser = fetch("SELECT * FROM users WHERE id = ? AND role = 'sales'", [$userId]);

if (!$salesUser) {
    flash('error', 'Sales user tidak ditemukan.');
    header('Location: sales.php');
    exit;
}

// Fetch all leads for this sales user
$leads = fetchAll("SELECT l.* FROM leads l WHERE l.user_id = ? ORDER BY l.created_at DESC", [$userId]);

// Commission history
$commissions = fetchAll("
    SELECT cp.*, l.company_name 
    FROM commission_payments cp 
    JOIN leads l ON cp.lead_id = l.id 
    WHERE cp.user_id = ? 
    ORDER BY cp.created_at DESC
", [$userId]);

// Status counts
$statusRows = fetchAll("SELECT status, COUNT(*) as count FROM leads WHERE user_id = ? GROUP BY status", [$userId]);
$statusCounts = ['raw' => 0, 'on_meeting' => 0, 'approved' => 0, 'paid' => 0];
$totalLeads = 0;
foreach ($statusRows as $row) {
    $statusCounts[$row['status']] = (int)$row['count'];
    $totalLeads += (int)$row['count'];
}

// Revenue (approved + paid)
$revenueRow = fetch("SELECT COALESCE(SUM(project_value), 0) as revenue FROM leads WHERE user_id = ? AND status IN ('approved','paid')", [$userId]);
$revenue = (float)$revenueRow['revenue'];

// Total commission
$commissionRow = fetch("SELECT COALESCE(SUM(amount), 0) as total_commission FROM commission_payments WHERE user_id = ?", [$userId]);
$totalCommission = (float)$commissionRow['total_commission'];

// Conversion rate
$conversionRate = $totalLeads > 0
    ? round(($statusCounts['approved'] + $statusCounts['paid']) / $totalLeads * 100, 1)
    : 0;
?>

<!-- Back Button -->
<a href="sales.php" class="inline-flex items-center gap-2 text-sm text-gray-600 hover:text-red-600 transition mb-4">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
    </svg>
    Kembali ke Sales Management
</a>

<div class="space-y-4 lg:space-y-6 max-w-6xl">

    <!-- 1. Profile Card -->
    <div class="bg-white rounded-xl shadow-sm p-5 lg:p-6">
        <div class="flex flex-col sm:flex-row sm:items-start gap-4">
            <!-- Avatar -->
            <div class="flex-shrink-0">
                <div class="w-16 h-16 sm:w-20 sm:h-20 bg-gradient-to-br from-red-500 to-orange-600 rounded-2xl flex items-center justify-center text-white text-2xl sm:text-3xl font-bold shadow-lg">
                    <?= strtoupper(substr($salesUser['name'], 0, 1)) ?>
                </div>
            </div>
            <!-- Info -->
            <div class="flex-1 min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900 truncate"><?= htmlspecialchars($salesUser['name']) ?></h1>
                <div class="flex flex-wrap items-center gap-2 mt-1.5">
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700">SALES</span>
                    <span class="text-xs text-gray-400">·</span>
                    <span class="text-sm text-gray-500">Bergabung <?= date('d M Y', strtotime($salesUser['created_at'])) ?></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                    <!-- Email -->
                    <div class="flex items-center gap-2.5 text-sm">
                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <?php if (!empty($salesUser['email'])): ?>
                            <a href="mailto:<?= htmlspecialchars($salesUser['email']) ?>" class="text-gray-700 hover:text-red-600 truncate transition">
                                <?= htmlspecialchars($salesUser['email']) ?>
                            </a>
                        <?php else: ?>
                            <span class="text-gray-400 italic">Tidak tersedia</span>
                        <?php endif; ?>
                    </div>

                    <!-- Phone / WhatsApp -->
                    <div class="flex items-center gap-2.5 text-sm">
                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <?php if (!empty($salesUser['phone'])): ?>
                            <a href="<?= getWhatsAppLink($salesUser['phone']) ?>" target="_blank"
                               class="inline-flex items-center gap-1.5 text-green-600 hover:text-green-700 font-medium transition">
                                <?= htmlspecialchars($salesUser['phone']) ?>
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                </svg>
                            </a>
                        <?php else: ?>
                            <span class="text-gray-400 italic">-</span>
                        <?php endif; ?>
                    </div>

                    <!-- Bank Account -->
                    <?php if (!empty($salesUser['bank_name']) || !empty($salesUser['bank_account'])): ?>
                    <div class="flex items-center gap-2.5 text-sm">
                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        <span class="text-gray-700">
                            <?php if (!empty($salesUser['bank_name'])): ?>
                                <?= htmlspecialchars($salesUser['bank_name']) ?>
                            <?php endif; ?>
                            <?php if (!empty($salesUser['bank_account'])): ?>
                                · <?= htmlspecialchars($salesUser['bank_account']) ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>

                    <!-- Join Date -->
                    <div class="flex items-center gap-2.5 text-sm">
                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-gray-700">Bergabung <?= date('d M Y', strtotime($salesUser['created_at'])) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Performance Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4">
        <!-- Total Leads -->
        <div class="bg-white rounded-xl shadow-sm p-4 lg:p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 truncate">Total Leads</p>
                    <p class="text-xl lg:text-2xl font-bold text-gray-900"><?= $totalLeads ?></p>
                </div>
            </div>
        </div>

        <!-- Revenue -->
        <div class="bg-white rounded-xl shadow-sm p-4 lg:p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 truncate">Revenue</p>
                    <p class="text-lg lg:text-xl font-bold text-gray-900"><?= formatRupiah($revenue) ?></p>
                </div>
            </div>
        </div>

        <!-- Total Commission -->
        <div class="bg-white rounded-xl shadow-sm p-4 lg:p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 truncate">Total Komisi</p>
                    <p class="text-lg lg:text-xl font-bold text-gray-900"><?= formatRupiah($totalCommission) ?></p>
                </div>
            </div>
        </div>

        <!-- Conversion Rate -->
        <div class="bg-white rounded-xl shadow-sm p-4 lg:p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 truncate">Conversion</p>
                    <p class="text-xl lg:text-2xl font-bold text-gray-900"><?= $conversionRate ?>%</p>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Status Breakdown -->
    <div class="bg-white rounded-xl shadow-sm p-5 lg:p-6" x-data="{ tab: 'all' }">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            Status Breakdown
        </h2>

        <div class="space-y-3">
            <?php
            $statusConfig = [
                'raw'       => ['label' => 'RAW',       'color' => 'gray',  'barColor' => 'bg-gray-400'],
                'on_meeting'=> ['label' => 'ON MEETING', 'color' => 'yellow', 'barColor' => 'bg-yellow-400'],
                'approved'  => ['label' => 'APPROVED',  'color' => 'green',  'barColor' => 'bg-green-400'],
                'paid'      => ['label' => 'PAID',      'color' => 'blue',   'barColor' => 'bg-blue-400'],
            ];
            foreach ($statusConfig as $key => $cfg):
                $count = $statusCounts[$key];
                $pct = $totalLeads > 0 ? round($count / $totalLeads * 100, 1) : 0;
            ?>
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <div class="flex items-center gap-2">
                        <?= getStatusBadge($key) ?>
                        <span class="text-sm font-semibold text-gray-800"><?= $count ?></span>
                    </div>
                    <span class="text-sm font-medium text-gray-500"><?= $pct ?>%</span>
                </div>
                <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full <?= $cfg['barColor'] ?> transition-all duration-500"
                         style="width: <?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 4. Leads Table -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="p-5 lg:p-6 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Semua Leads
                <span class="text-sm font-normal text-gray-400 ml-1">(<?= $totalLeads ?>)</span>
            </h2>
        </div>

        <?php if (empty($leads)): ?>
            <div class="p-8 sm:p-12 text-center">
                <svg class="w-14 h-14 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <p class="text-gray-500 font-medium">Belum ada lead</p>
                <p class="text-gray-400 text-sm mt-1">Sales ini belum memiliki lead apapun</p>
            </div>
        <?php else: ?>
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100">
                            <th class="text-left px-5 py-3 font-semibold text-gray-600">Perusahaan</th>
                            <th class="text-left px-5 py-3 font-semibold text-gray-600">PIC</th>
                            <th class="text-left px-5 py-3 font-semibold text-gray-600">Status</th>
                            <th class="text-right px-5 py-3 font-semibold text-gray-600">Nilai Project</th>
                            <th class="text-left px-5 py-3 font-semibold text-gray-600">Tanggal</th>
                            <th class="text-center px-5 py-3 font-semibold text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($leads as $lead): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-gray-800 truncate max-w-[200px]"><?= htmlspecialchars($lead['company_name']) ?></p>
                                <?php if (!empty($lead['product_interest'])): ?>
                                    <p class="text-xs text-gray-400 truncate max-w-[200px] mt-0.5"><?= htmlspecialchars($lead['product_interest']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 text-gray-600"><?= htmlspecialchars($lead['pic_name'] ?? $lead['pic'] ?? '-') ?></td>
                            <td class="px-5 py-3.5"><?= getStatusBadge($lead['status']) ?></td>
                            <td class="px-5 py-3.5 text-right font-semibold text-gray-800"><?= formatRupiah($lead['project_value']) ?></td>
                            <td class="px-5 py-3.5 text-gray-500 whitespace-nowrap"><?= date('d M Y', strtotime($lead['created_at'])) ?></td>
                            <td class="px-5 py-3.5 text-center">
                                <a href="lead-detail.php?id=<?= $lead['id'] ?>"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition">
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

            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-gray-100">
                <?php foreach ($leads as $lead): ?>
                <a href="lead-detail.php?id=<?= $lead['id'] ?>" class="block p-4 hover:bg-gray-50 transition">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-gray-800 truncate"><?= htmlspecialchars($lead['company_name']) ?></p>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="text-sm text-gray-500"><?= htmlspecialchars($lead['pic_name'] ?? $lead['pic'] ?? '-') ?></span>
                                <span class="text-gray-300">·</span>
                                <span class="text-sm text-gray-400"><?= date('d M Y', strtotime($lead['created_at'])) ?></span>
                            </div>
                            <p class="text-sm font-semibold text-red-600 mt-1.5"><?= formatRupiah($lead['project_value']) ?></p>
                        </div>
                        <div class="flex-shrink-0">
                            <?= getStatusBadge($lead['status']) ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 5. Commission History -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="p-5 lg:p-6 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Riwayat Komisi
                <span class="text-sm font-normal text-gray-400 ml-1">(<?= count($commissions) ?>)</span>
            </h2>
        </div>

        <?php if (empty($commissions)): ?>
            <div class="p-8 sm:p-12 text-center">
                <svg class="w-14 h-14 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-gray-500 font-medium">Belum ada riwayat komisi</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-50 max-h-[32rem] overflow-y-auto">
                <?php foreach ($commissions as $c): ?>
                <div class="px-5 lg:px-6 py-4 hover:bg-gray-50 transition">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-800 text-sm truncate"><?= htmlspecialchars($c['company_name']) ?></p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <?= $c['type'] === 'serious' ? 'Serious Lead' : 'Komisi Project' ?>
                                · <?= date('d M Y', strtotime($c['created_at'])) ?>
                            </p>
                            <?php if (!empty($c['notes'])): ?>
                                <p class="text-xs text-gray-400 mt-1 truncate"><?= htmlspecialchars($c['notes']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <p class="font-bold text-red-600 text-sm"><?= formatRupiah($c['amount']) ?></p>
                            <?php if ($c['status'] === 'paid'): ?>
                                <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-700 mt-1">Dibayar</span>
                            <?php elseif ($c['status'] === 'rejected'): ?>
                                <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 mt-1">Ditolak</span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700 mt-1">Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../../includes/layout_footer.php'; ?>
