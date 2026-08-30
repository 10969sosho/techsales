<?php
require_once __DIR__ . '/../includes/auth.php';
requireSales();

$pageTitle = 'Commission';
require_once __DIR__ . '/../includes/layout_sales.php';

$userId = $_SESSION['user_id'];

// Get all commission records
$commissions = fetchAll("
    SELECT cp.*, l.company_name, l.project_value, l.status as lead_status, l.is_serious
    FROM commission_payments cp
    JOIN leads l ON cp.lead_id = l.id
    WHERE cp.user_id = ?
    ORDER BY cp.created_at DESC
", [$userId]);

// Calculate totals
$totalEarned = fetch("SELECT COALESCE(SUM(amount), 0) FROM commission_payments WHERE user_id = ?", [$userId])[0] ?? 0;
$totalPaid = fetch("SELECT COALESCE(SUM(amount), 0) FROM commission_payments WHERE user_id = ? AND status = 'paid'", [$userId])[0] ?? 0;
$totalPending = $totalEarned - $totalPaid;

// Commission rates info
$rates = [
    ['label' => 'Serious Lead', 'rate' => 'Rp25.000', 'desc' => 'Lead yang ditandai serious', 'color' => 'amber'],
    ['label' => 'Project < Rp5 juta', 'rate' => '10%', 'desc' => 'Nilai project di bawah 5 juta', 'color' => 'blue'],
    ['label' => 'Project Rp5-10 juta', 'rate' => '12%', 'desc' => 'Nilai project 5 sampai 10 juta', 'color' => 'purple'],
    ['label' => 'Project > Rp10 juta', 'rate' => '15%', 'desc' => 'Nilai project di atas 10 juta', 'color' => 'green'],
];
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Commission</h1>
    <p class="text-gray-500 text-sm">Rincian komisi dan pembayaran</p>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-3 gap-3 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-4 text-center">
        <p class="text-xs text-gray-400 mb-1">Total Earned</p>
        <p class="font-bold text-gray-800 text-sm lg:text-base"><?= formatRupiah($totalEarned) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 text-center">
        <p class="text-xs text-gray-400 mb-1">Sudah Dibayar</p>
        <p class="font-bold text-green-600 text-sm lg:text-base"><?= formatRupiah($totalPaid) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 text-center">
        <p class="text-xs text-gray-400 mb-1">Pending</p>
        <p class="font-bold text-amber-600 text-sm lg:text-base"><?= formatRupiah($totalPending) ?></p>
    </div>
</div>

<!-- Commission Rates -->
<div class="bg-white rounded-xl shadow-sm p-4 mb-6">
    <h2 class="font-bold text-gray-800 mb-3">Tarif Komisi</h2>
    <div class="space-y-2">
        <?php foreach ($rates as $rate): ?>
        <div class="flex items-center justify-between p-3 bg-<?= $rate['color'] ?>-50 rounded-lg">
            <div>
                <p class="font-semibold text-gray-800 text-sm"><?= $rate['label'] ?></p>
                <p class="text-gray-500 text-xs"><?= $rate['desc'] ?></p>
            </div>
            <span class="font-bold text-<?= $rate['color'] ?>-600"><?= $rate['rate'] ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Commission History -->
<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <div class="p-4 border-b">
        <h2 class="font-bold text-gray-800">Riwayat Komisi</h2>
    </div>
    
    <?php if (empty($commissions)): ?>
        <div class="p-8 text-center">
            <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-gray-500">Belum ada komisi</p>
        </div>
    <?php else: ?>
        <div class="divide-y max-h-96 overflow-y-auto">
            <?php foreach ($commissions as $c): ?>
            <div class="p-4 hover:bg-gray-50 transition">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <p class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($c['company_name']) ?></p>
                        <p class="text-gray-500 text-xs mt-1">
                            <?= $c['type'] === 'serious' ? 'Serious Lead' : 'Komisi Project' ?>
                            · <?= date('d M Y', strtotime($c['created_at'])) ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-purple-600"><?= formatRupiah($c['amount']) ?></p>
                        <?php if ($c['status'] === 'paid'): ?>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">Dibayar</span>
                        <?php elseif ($c['status'] === 'rejected'): ?>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Ditolak</span>
                        <?php else: ?>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">Pending</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
