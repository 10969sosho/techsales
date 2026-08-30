<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$user = currentUser();
$errors = [];
$lead = null;
$isEdit = false;

// Determine mode: EDIT if id is provided
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $isEdit = true;
    $leadId = (int) $_GET['id'];

    // Load existing lead, ensure it belongs to this user
    $lead = fetch(
        "SELECT * FROM leads WHERE id = ? AND user_id = ?",
        [$leadId, $user['id']]
    );

    if (!$lead) {
        flash('error', 'Lead tidak ditemukan.');
        header('Location: leads.php');
        exit;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone           = trim($_POST['phone'] ?? '');
    $pic             = trim($_POST['pic'] ?? '');
    $companyName     = trim($_POST['company_name'] ?? '');
    $productInterest = trim($_POST['product_interest'] ?? '');
    $notes           = trim($_POST['notes'] ?? '');
    $projectValue    = $_POST['project_value'] !== '' ? (int) $_POST['project_value'] : 0;
    $isSerious       = isset($_POST['is_serious']) ? 1 : 0;
    $status          = strtolower(trim($_POST['status'] ?? 'raw'));

    // ── Validation ──────────────────────────────────────
    if (empty($phone)) {
        $errors[] = 'Nomor Telepon wajib diisi.';
    }
    if (empty($pic)) {
        $errors[] = 'PIC wajib diisi.';
    }
    if (empty($companyName)) {
        $errors[] = 'Nama Perusahaan wajib diisi.';
    }
    if ($projectValue < 0) {
        $errors[] = 'Nilai Project tidak boleh negatif.';
    }

    // Validate status (only for edit mode values)
    $allowedStatuses = ['raw', 'on_meeting', 'approved', 'paid'];
    if ($isEdit && !in_array($status, $allowedStatuses)) {
        $errors[] = 'Status Lead tidak valid.';
    }

    // ── Save ────────────────────────────────────────────
    if (empty($errors)) {
        if ($isEdit) {
            // Check if status changed
            $oldStatus = $lead['status'];
            $statusChanged = ($oldStatus !== $status);

            query(
                "UPDATE leads SET phone = ?, pic = ?, company_name = ?, product_interest = ?, notes = ?, project_value = ?, is_serious = ?, status = ? WHERE id = ? AND user_id = ?",
                [$phone, $pic, $companyName, $productInterest, $notes, $projectValue, $isSerious, $status, $leadId, $user['id']]
            );

            // Insert history if status changed
            if ($statusChanged) {
                query(
                    "INSERT INTO lead_history (lead_id, changed_by, old_status, new_status, created_at) VALUES (?, ?, ?, ?, NOW())",
                    [$leadId, $user['id'], $oldStatus, $status]
                );
            }

            flash('success', 'Lead berhasil diperbarui.');
        } else {
            // CREATE mode — default status is 'raw'
            $newId = insertId(
                "INSERT INTO leads (user_id, phone, pic, company_name, product_interest, notes, project_value, is_serious, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'raw')",
                [$user['id'], $phone, $pic, $companyName, $productInterest, $notes, $projectValue, $isSerious]
            );

            // Record initial history
            query(
                "INSERT INTO lead_history (lead_id, changed_by, old_status, new_status, created_at) VALUES (?, ?, NULL, 'raw', NOW())",
                [$newId, $user['id']]
            );

            flash('success', 'Lead baru berhasil ditambahkan.');
        }

        header('Location: leads.php');
        exit;
    }
}
?>

<?php $pageTitle = $isEdit ? 'Edit Lead' : 'Tambah Lead'; ?>
<?php require_once __DIR__ . '/../includes/layout_sales.php'; ?>

<div x-data="leadForm()" x-init="init()" class="max-w-2xl mx-auto">

    <!-- Page Header -->
    <div class="mb-6">
        <div class="flex items-center gap-3 mb-1">
            <a href="leads.php" class="p-2 -ml-2 rounded-lg hover:bg-gray-200 transition">
                <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h1 class="text-xl lg:text-2xl font-bold text-gray-800">
                <?= $isEdit ? 'Edit Lead' : 'Tambah Lead Baru' ?>
            </h1>
        </div>
        <p class="text-sm text-gray-500 ml-10">
            <?= $isEdit ? 'Perbarui data lead di bawah ini.' : 'Isi formulir untuk menambahkan lead baru.' ?>
        </p>
    </div>

    <!-- Validation Errors -->
    <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-red-500 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <p class="text-sm font-medium text-red-800 mb-1">Terdapat kesalahan:</p>
                    <ul class="list-disc list-inside text-sm text-red-600 space-y-0.5">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Form Card -->
    <form method="POST" action="<?= $isEdit ? 'lead-form.php?id=' . $leadId : 'lead-form.php' ?>" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- Form Body -->
        <div class="p-4 lg:p-6 space-y-5">

            <!-- Nomor Telepon -->
            <div>
                <label for="phone" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Nomor Telepon <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                    </div>
                    <input type="tel" id="phone" name="phone"
                           value="<?= htmlspecialchars($lead['phone'] ?? ($_POST['phone'] ?? '')) ?>"
                           class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition text-sm"
                           placeholder="08xxxxxxxxxx" required>
                </div>
            </div>

            <!-- PIC -->
            <div>
                <label for="pic" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    PIC <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <input type="text" id="pic" name="pic"
                           value="<?= htmlspecialchars($lead['pic'] ?? ($_POST['pic'] ?? '')) ?>"
                           class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition text-sm"
                           placeholder="Nama PIC / Contact Person" required>
                </div>
            </div>

            <!-- Nama Perusahaan -->
            <div>
                <label for="company_name" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Nama Perusahaan <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <input type="text" id="company_name" name="company_name"
                           value="<?= htmlspecialchars($lead['company_name'] ?? ($_POST['company_name'] ?? '')) ?>"
                           class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition text-sm"
                           placeholder="PT / CV / Nama Usaha" required>
                </div>
            </div>

            <!-- Product yang Diminati -->
            <div>
                <label for="product_interest" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Product yang Diminati
                </label>
                <textarea id="product_interest" name="product_interest" rows="3"
                          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition text-sm resize-none"
                          placeholder="Deskripsi produk atau layanan yang diminati..."><?= htmlspecialchars($lead['product_interest'] ?? ($_POST['product_interest'] ?? '')) ?></textarea>
            </div>

            <!-- Catatan -->
            <div>
                <label for="notes" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Catatan
                </label>
                <textarea id="notes" name="notes" rows="3"
                          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition text-sm resize-none"
                          placeholder="Catatan tambahan mengenai lead ini..."><?= htmlspecialchars($lead['notes'] ?? ($_POST['notes'] ?? '')) ?></textarea>
            </div>

            <!-- Nilai Project -->
            <div>
                <label for="project_value" class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Nilai Project
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <span class="text-sm font-semibold text-gray-500">Rp</span>
                    </div>
                    <input type="number" id="project_value" name="project_value"
                           value="<?= htmlspecialchars($lead['project_value'] ?? ($_POST['project_value'] ?? '')) ?>"
                           min="0"
                           class="w-full pl-12 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition text-sm"
                           placeholder="0">
                </div>
                <p class="text-xs text-gray-400 mt-1">Masukkan tanpa titik atau koma</p>
            </div>

            <!-- Status Lead (EDIT mode only) -->
            <?php if ($isEdit): ?>
                <div>
                    <label for="status" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Status Lead
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                        </div>
                        <select id="status" name="status"
                                class="w-full pl-10 pr-10 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition text-sm appearance-none bg-white">
                            <option value="raw" <?= ($lead['status'] ?? '') === 'raw' ? 'selected' : '' ?>>RAW</option>
                            <option value="on_meeting" <?= ($lead['status'] ?? '') === 'on_meeting' ? 'selected' : '' ?>>ON MEETING</option>
                            <option value="approved" <?= ($lead['status'] ?? '') === 'approved' ? 'selected' : '' ?>>APPROVED</option>
                            <option value="paid" <?= ($lead['status'] ?? '') === 'paid' ? 'selected' : '' ?>>PAID</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Serius Lead Checkbox -->
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="is_serious" value="1"
                           <?= ($lead['is_serious'] ?? 0) ? 'checked' : '' ?>
                           class="mt-0.5 w-5 h-5 text-amber-500 border-gray-300 rounded focus:ring-amber-400">
                    <div>
                        <span class="font-semibold text-sm text-gray-800">Serious Lead</span>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Centang jika ini lead serius. Komisi tambahan
                            <span class="font-semibold text-amber-600">Rp 25.000</span> akan ditambahkan.
                        </p>
                    </div>
                </label>
            </div>

        </div>

        <!-- Form Footer -->
        <div class="px-4 lg:px-6 py-4 bg-gray-50 border-t border-gray-200">
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <!-- Batal -->
                <a href="leads.php"
                   class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Batal
                </a>

                <!-- Simpan -->
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-purple-500 to-indigo-600 rounded-xl hover:from-purple-600 hover:to-indigo-700 transition transform hover:scale-[1.02] active:scale-[0.98] shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Simpan
                </button>
            </div>
        </div>

    </form>
</div>

<script>
function leadForm() {
    return {
        init() {
            // Phone input: only allow digits and common separators
            const phoneInput = document.getElementById('phone');
            if (phoneInput) {
                phoneInput.addEventListener('input', function () {
                    this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
                });
            }
        }
    };
}
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
