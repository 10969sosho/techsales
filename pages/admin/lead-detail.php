<?php
$pageTitle = 'Detail Lead';
require_once __DIR__ . '/../../includes/layout_admin.php';

$leadId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($leadId <= 0) {
    flash('error', 'Lead tidak ditemukan.');
    header('Location: leads.php');
    exit;
}

// Fetch lead with sales user name
$lead = fetch("
    SELECT l.*, u.name as sales_name 
    FROM leads l 
    JOIN users u ON l.user_id = u.id 
    WHERE l.id = ?
", [$leadId]);

if (!$lead) {
    flash('error', 'Lead tidak ditemukan.');
    header('Location: leads.php');
    exit;
}

// Fetch status history
$history = fetchAll(
    "SELECT lh.*, u.name as changed_by_name 
     FROM lead_history lh 
     JOIN users u ON lh.changed_by = u.id 
     WHERE lh.lead_id = ? 
     ORDER BY lh.created_at DESC",
    [$leadId]
);

// Calculate commission
$commission = calculateCommission($lead['project_value'], $lead['is_serious']);

// Handle inline project value update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_value') {
    $newValue = (float)($_POST['project_value'] ?? 0);
    
    if ($newValue >= 0) {
        query("UPDATE leads SET project_value = ?, updated_at = NOW() WHERE id = ?", [$newValue, $leadId]);
        
        // Log to history
        query(
            "INSERT INTO lead_history (lead_id, old_status, new_status, changed_by, notes) VALUES (?, ?, ?, ?, ?)",
            [$leadId, $lead['status'], $lead['status'], $_SESSION['user_id'], 'Admin mengubah nilai proyek dari ' . formatRupiah($lead['project_value']) . ' ke ' . formatRupiah($newValue)]
        );
        
        flash('success', 'Nilai proyek berhasil diupdate.');
        header("Location: lead-detail.php?id={$leadId}");
        exit;
    }
}
?>

<div class="max-w-4xl mx-auto space-y-4 lg:space-y-6">
    <!-- Back Button -->
    <a href="leads.php" class="inline-flex items-center gap-2 text-sm text-gray-600 hover:text-red-600 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Kembali ke Lead Management
    </a>

    <!-- Header Card -->
    <div class="bg-white rounded-xl shadow-sm p-5 lg:p-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div class="flex-1 min-w-0">
                <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 truncate">
                    <?= htmlspecialchars($lead['company_name']) ?>
                </h1>
                <div class="flex flex-wrap items-center gap-2 mt-2">
                    <?= getStatusBadge($lead['status']) ?>
                    <?php if ($lead['is_serious']): ?>
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">SERIOUS</span>
                    <?php endif; ?>
                </div>
                <p class="text-sm text-gray-500 mt-2">
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Dibuat: <?= date('d M Y, H:i', strtotime($lead['created_at'])) ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Admin Actions -->
    <div class="flex flex-wrap gap-2">
        <!-- WhatsApp Button -->
        <?php if ($lead['phone']): ?>
            <a href="<?= getWhatsAppLink($lead['phone']) ?>" 
               target="_blank" 
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-500 text-white text-sm font-medium rounded-lg hover:bg-green-600 transition shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                WhatsApp
            </a>
        <?php endif; ?>

        <!-- Status Dropdown (uses API endpoint) -->
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Ubah Status
                <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" @click.away="open = false" x-cloak
                 class="absolute left-0 mt-2 w-56 bg-white rounded-lg shadow-lg border z-30 py-1"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">
                <?php
                $statuses = ['raw' => 'RAW', 'on_meeting' => 'ON MEETING', 'approved' => 'APPROVED', 'paid' => 'PAID'];
                foreach ($statuses as $val => $label):
                    if ($val === $lead['status']) continue;
                ?>
                <button 
                    @click="changeStatus('<?= $val ?>')"
                    class="w-full text-left px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                    <?= getStatusBadge($val) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Contact Info Card -->
    <div class="bg-white rounded-xl shadow-sm p-5 lg:p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Informasi Kontak
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- PIC -->
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">PIC</p>
                <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($lead['pic']) ?></p>
            </div>

            <!-- Phone -->
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Telepon</p>
                <?php if ($lead['phone']): ?>
                    <a href="<?= getWhatsAppLink($lead['phone']) ?>" target="_blank" 
                       class="text-sm font-semibold text-green-600 hover:text-green-700 inline-flex items-center gap-1 transition">
                        <?= htmlspecialchars($lead['phone']) ?>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                    </a>
                <?php else: ?>
                    <p class="text-sm text-gray-400 italic">-</p>
                <?php endif; ?>
            </div>

            <!-- Sales Owner -->
            <div class="sm:col-span-2">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Sales Owner</p>
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 bg-gradient-to-r from-red-500 to-orange-600 rounded-full flex items-center justify-center text-white text-xs font-bold">
                        <?= strtoupper(substr($lead['sales_name'], 0, 1)) ?>
                    </div>
                    <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($lead['sales_name']) ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Project Info Card -->
    <div class="bg-white rounded-xl shadow-sm p-5 lg:p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            Informasi Proyek
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Product Interest -->
            <div class="sm:col-span-2">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Product Interest</p>
                <?php if ($lead['product_interest']): ?>
                    <p class="text-sm text-gray-900 whitespace-pre-line"><?= nl2br(htmlspecialchars($lead['product_interest'])) ?></p>
                <?php else: ?>
                    <p class="text-sm text-gray-400 italic">-</p>
                <?php endif; ?>
            </div>

            <!-- Notes -->
            <div class="sm:col-span-2">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Catatan</p>
                <?php if ($lead['notes']): ?>
                    <p class="text-sm text-gray-900 whitespace-pre-line"><?= nl2br(htmlspecialchars($lead['notes'])) ?></p>
                <?php else: ?>
                    <p class="text-sm text-gray-400 italic">-</p>
                <?php endif; ?>
            </div>

            <!-- Project Value (Inline Edit) -->
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Nilai Proyek</p>
                <div x-data="{ editing: false }">
                    <template x-if="!editing">
                        <div class="flex items-center gap-2">
                            <p class="text-xl font-bold text-gray-900"><?= formatRupiah($lead['project_value']) ?></p>
                            <button @click="editing = true" class="text-gray-400 hover:text-red-500 transition" title="Edit nilai proyek">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </button>
                        </div>
                    </template>
                    <template x-if="editing">
                        <form method="POST" class="flex items-center gap-2" x-init="$refs.valueInput.focus()">
                            <input type="hidden" name="action" value="update_value">
                            <input type="number" 
                                   name="project_value" 
                                   x-ref="valueInput"
                                   value="<?= $lead['project_value'] ?>"
                                   class="w-40 px-3 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500"
                                   step="100000"
                                   min="0"
                                   required>
                            <button type="submit" class="p-1.5 bg-green-500 text-white rounded-lg hover:bg-green-600 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                            <button type="button" @click="editing = false" class="p-1.5 bg-gray-200 text-gray-600 rounded-lg hover:bg-gray-300 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </form>
                    </template>
                </div>
            </div>

            <!-- Serious Lead -->
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Serious Lead</p>
                <?php if ($lead['is_serious']): ?>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        Ya
                    </span>
                <?php else: ?>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 text-xs font-semibold">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        Tidak
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Commission Card -->
    <div class="bg-white rounded-xl shadow-sm p-5 lg:p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Komisi
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Commission Amount -->
            <div class="sm:col-span-2">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Total Komisi</p>
                <p class="text-2xl font-bold text-green-600"><?= formatRupiah($commission) ?></p>
            </div>

            <!-- Breakdown -->
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Nilai Proyek</p>
                <p class="text-sm font-semibold text-gray-900"><?= formatRupiah($lead['project_value']) ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Status Lead</p>
                <p class="text-sm font-semibold text-gray-900"><?= $lead['is_serious'] ? 'Serious' : 'Non-Serious' ?></p>
            </div>

            <!-- Commission Rate Info -->
            <div class="sm:col-span-2 bg-gray-50 rounded-lg p-3">
                <p class="text-xs font-medium text-gray-500 mb-2">Perhitungan Komisi:</p>
                <ul class="text-xs text-gray-600 space-y-1">
                    <?php if ($lead['is_serious']): ?>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-red-400 rounded-full"></span>
                            Serious Lead: +<?= formatRupiah(COMMISSION_SERIOUS) ?>
                        </li>
                    <?php endif; ?>
                    <?php if ($lead['project_value'] >= THRESHOLD_HIGH): ?>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-green-400 rounded-full"></span>
                            Proyek &ge; 10 juta: 15% &times; <?= formatRupiah($lead['project_value']) ?> = <?= formatRupiah($lead['project_value'] * COMMISSION_HIGH) ?>
                        </li>
                    <?php elseif ($lead['project_value'] >= THRESHOLD_MID): ?>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-yellow-400 rounded-full"></span>
                            Proyek 5-10 juta: 12% &times; <?= formatRupiah($lead['project_value']) ?> = <?= formatRupiah($lead['project_value'] * COMMISSION_MID) ?>
                        </li>
                    <?php elseif ($lead['project_value'] > 0): ?>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-blue-400 rounded-full"></span>
                            Proyek &lt; 5 juta: 10% &times; <?= formatRupiah($lead['project_value']) ?> = <?= formatRupiah($lead['project_value'] * COMMISSION_LOW) ?>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Status History Card -->
    <div class="bg-white rounded-xl shadow-sm p-5 lg:p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Riwayat Status
        </h2>

        <?php if (empty($history)): ?>
            <div class="text-center py-6">
                <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-sm text-gray-500">Belum ada riwayat perubahan status.</p>
            </div>
        <?php else: ?>
            <div class="relative">
                <!-- Timeline line -->
                <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>

                <div class="space-y-6">
                    <?php foreach ($history as $i => $item): ?>
                        <div class="relative flex gap-4">
                            <!-- Dot -->
                            <div class="relative z-10 flex-shrink-0 mt-1">
                                <div class="w-8 h-8 rounded-full border-2 border-white shadow flex items-center justify-center
                                    <?php
                                    $dotColor = 'bg-gray-400';
                                    if ($item['new_status'] === 'on_meeting') $dotColor = 'bg-yellow-400';
                                    elseif ($item['new_status'] === 'approved') $dotColor = 'bg-green-400';
                                    elseif ($item['new_status'] === 'paid') $dotColor = 'bg-blue-400';
                                    echo $dotColor;
                                    ?>">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                </div>
                            </div>

                            <!-- Content -->
                            <div class="flex-1 pb-2">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <?php if ($item['old_status']): ?>
                                            <?= getStatusBadge($item['old_status']) ?>
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                            </svg>
                                        <?php endif; ?>
                                        <?= getStatusBadge($item['new_status']) ?>
                                    </div>
                                    <p class="text-xs text-gray-500 flex-shrink-0">
                                        <?= date('d M Y, H:i', strtotime($item['created_at'])) ?>
                                    </p>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">
                                    oleh <span class="font-medium text-gray-700"><?= htmlspecialchars($item['changed_by_name']) ?></span>
                                </p>
                                <?php if (!empty($item['notes'])): ?>
                                    <p class="text-xs text-gray-600 mt-1 bg-gray-50 rounded p-2">
                                        <?= nl2br(htmlspecialchars($item['notes'])) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
async function changeStatus(newStatus) {
    if (!confirm('Yakin ingin mengubah status?')) return;
    
    try {
        const response = await fetch('../api/update-status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                lead_id: <?= $leadId ?>,
                status: newStatus
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            window.location.reload();
        } else {
            alert('Gagal mengubah status: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        alert('Terjadi kesalahan: ' + error.message);
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_footer.php'; ?>
