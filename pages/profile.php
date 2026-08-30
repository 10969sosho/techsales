<?php
require_once __DIR__ . '/../includes/auth.php';
requireSales();

$pageTitle = 'Profile';
$userId = $_SESSION['user_id'];
$user = currentUser();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $whatsapp = trim($_POST['whatsapp'] ?? '');
        $bankAccount = trim($_POST['bank_account'] ?? '');
        
        if (empty($name)) {
            flash('error', 'Nama harus diisi');
        } else {
            query("UPDATE users SET name=?, phone=?, whatsapp=?, bank_account=? WHERE id=?",
                [$name, $phone, $whatsapp, $bankAccount, $userId]);
            $_SESSION['user_name'] = $name;
            flash('success', 'Profil berhasil diupdate');
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (!password_verify($currentPassword, $user['password'])) {
            flash('error', 'Password lama salah');
        } elseif (strlen($newPassword) < 6) {
            flash('error', 'Password baru minimal 6 karakter');
        } elseif ($newPassword !== $confirmPassword) {
            flash('error', 'Password baru tidak cocok');
        } else {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            query("UPDATE users SET password=? WHERE id=?", [$hashed, $userId]);
            flash('success', 'Password berhasil diubah');
            header('Location: profile.php');
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/layout_sales.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Profile</h1>
    <p class="text-gray-500 text-sm">Kelola data profil Anda</p>
</div>

<!-- Profile Card -->
<div class="bg-white rounded-xl shadow-sm p-6 mb-6">
    <div class="flex items-center gap-4 mb-6">
        <div class="w-16 h-16 bg-gradient-to-r from-purple-500 to-indigo-600 rounded-full flex items-center justify-center text-white text-2xl font-bold">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>
        <div>
            <h2 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($user['name']) ?></h2>
            <p class="text-gray-500 text-sm"><?= htmlspecialchars($user['email']) ?></p>
            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-700 mt-1 inline-block">Sales</span>
        </div>
    </div>

    <form method="POST" class="space-y-4">
        <input type="hidden" name="action" value="update_profile">
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled
                   class="w-full px-4 py-3 border border-gray-200 rounded-lg bg-gray-50 text-gray-500">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                   placeholder="08xxxxxxxxxx">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nomor WhatsApp</label>
            <input type="tel" name="whatsapp" value="<?= htmlspecialchars($user['whatsapp'] ?? '') ?>" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                   placeholder="628xxxxxxxxxx">
            <p class="text-xs text-gray-400 mt-1">Format: 628xxxxxxxxxx (untuk link WhatsApp)</p>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Rekening Pembayaran</label>
            <input type="text" name="bank_account" value="<?= htmlspecialchars($user['bank_account'] ?? '') ?>" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                   placeholder="Nama Bank - No. Rekening">
        </div>

        <button type="submit" 
                class="w-full bg-gradient-to-r from-purple-500 to-indigo-600 text-white font-semibold py-3 rounded-lg hover:from-purple-600 hover:to-indigo-700 transition">
            Simpan Profil
        </button>
    </form>
</div>

<!-- Change Password -->
<div class="bg-white rounded-xl shadow-sm p-6">
    <h2 class="font-bold text-gray-800 mb-4">Ubah Password</h2>
    
    <form method="POST" class="space-y-4">
        <input type="hidden" name="action" value="change_password">
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password Lama</label>
            <input type="password" name="current_password" required
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
            <input type="password" name="new_password" required minlength="6"
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru</label>
            <input type="password" name="confirm_password" required minlength="6"
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
        </div>

        <button type="submit" 
                class="w-full bg-gray-800 text-white font-semibold py-3 rounded-lg hover:bg-gray-900 transition">
            Ubah Password
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
