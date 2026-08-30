<?php
require_once __DIR__ . '/../includes/auth.php';
requireSales();

$pageTitle = 'Goals';
require_once __DIR__ . '/../includes/layout_sales.php';

$userId = $_SESSION['user_id'];

// Get goals (approved + paid leads)
$goals = fetchAll("
    SELECT l.*, u.name as sales_name 
    FROM leads l 
    JOIN users u ON l.user_id = u.id 
    WHERE l.user_id = ? AND l.status IN ('approved', 'paid')
    ORDER BY l.updated_at DESC
", [$userId]);

$totalRevenue = fetch("SELECT COALESCE(SUM(project_value), 0) FROM leads WHERE user_id = ? AND status IN ('approved', 'paid')", [$userId])[0] ?? 0;
$totalCommission = 0;
foreach ($goals as $g) {
    $totalCommission += calculateCommission($g['project_value'], $g['is_serious']);
}
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Goals</h1>
    <p class="text-gray-500 text-sm">Lead yang berhasil mencapai target</p>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-2 gap-4 mb-6">
    <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl p-4 text-white shadow-lg">
        <p class="text-green-100 text-sm">Total Revenue</p>
        <p class="text-xl font-bold mt-1"><?= formatRupiah($totalRevenue) ?></p>
    </div>
    <div class="bg-gradient-to-br from-purple-500 to-indigo-600 rounded-xl p-4 text-white shadow-lg">
        <p class="text-purple-100 text-sm">Total Komisi</p>
        <p class="text-xl font-bold mt-1"><?= formatRupiah($totalCommission) ?></p>
    </div>
</div>

<?php if (empty($goals)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center">
        <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
        </svg>
        <p class="text-gray-500 font-medium">Belum ada goals</p>
        <p class="text-gray-400 text-sm mt-1">Lead yang APPROVED atau PAID akan muncul disini</p>
    </div>
<?php else: ?>
    <!-- Goals List -->
    <div class="space-y-3">
        <?php foreach ($goals as $goal): 
            $commission = calculateCommission($goal['project_value'], $goal['is_serious']);
        ?>
        <div class="bg-white rounded-xl shadow-sm p-4 hover:shadow-md transition">
            <div class="flex items-start justify-between mb-2">
                <div class="flex-1">
                    <h3 class="font-bold text-gray-800"><?= htmlspecialchars($goal['company_name']) ?></h3>
                    <p class="text-gray-500 text-sm mt-1"><?= htmlspecialchars($goal['product_interest'] ?: 'N/A') ?></p>
                </div>
                <?= getStatusBadge($goal['status']) ?>
            </div>
            <div class="grid grid-cols-2 gap-2 mt-3 pt-3 border-t">
                <div>
                    <p class="text-xs text-gray-400">Nilai Project</p>
                    <p class="font-semibold text-gray-800"><?= formatRupiah($goal['project_value']) ?></p>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Komisi</p>
                    <p class="font-semibold text-purple-600"><?= formatRupiah($commission) ?></p>
                </div>
            </div>
            <?php if ($goal['is_serious']): ?>
                <div class="mt-2">
                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700">Serious Lead +Rp25.000</span>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
