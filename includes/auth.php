<?php
session_start();
require_once __DIR__ . '/db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isSales() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'sales';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: pages/dashboard.php');
        exit;
    }
}

function requireSales() {
    requireLogin();
    if (!isSales()) {
        header('Location: pages/admin/dashboard.php');
        exit;
    }
}

function loginUser($email, $password) {
    $user = fetch("SELECT * FROM users WHERE email = ?", [$email]);
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        return $user;
    }
    return false;
}

function logout() {
    session_destroy();
    header('Location: index.php');
    exit;
}

function currentUser() {
    if (!isLoggedIn()) return null;
    return fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
}

function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function getWhatsAppLink($phone) {
    $clean = preg_replace('/[^0-9]/', '', $phone);
    if (substr($clean, 0, 2) === '62') {
        return 'https://wa.me/' . $clean;
    } elseif (substr($clean, 0, 1) === '0') {
        return 'https://wa.me/62' . substr($clean, 1);
    }
    return 'https://wa.me/' . $clean;
}

function calculateCommission($projectValue, $isSerious = false) {
    $commission = 0;
    
    if ($isSerious) {
        $commission += COMMISSION_SERIOUS;
    }
    
    if ($projectValue >= THRESHOLD_HIGH) {
        $commission += $projectValue * COMMISSION_HIGH;
    } elseif ($projectValue >= THRESHOLD_MID) {
        $commission += $projectValue * COMMISSION_MID;
    } elseif ($projectValue > 0) {
        $commission += $projectValue * COMMISSION_LOW;
    }
    
    return $commission;
}

function getStatusBadge($status) {
    $badges = [
        'raw' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">RAW</span>',
        'on_meeting' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">ON MEETING</span>',
        'approved' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">APPROVED</span>',
        'paid' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">PAID</span>'
    ];
    return $badges[$status] ?? '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">Unknown</span>';
}

function getStatusName($status) {
    $names = [
        'raw' => 'RAW',
        'on_meeting' => 'ON MEETING',
        'approved' => 'APPROVED',
        'paid' => 'PAID'
    ];
    return $names[$status] ?? 'Unknown';
}

function flash($key, $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
    } else {
        $msg = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
}
