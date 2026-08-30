<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$leadId = $input['lead_id'] ?? $_POST['lead_id'] ?? null;
$newStatus = $input['status'] ?? $_POST['status'] ?? null;

if (!$leadId || !$newStatus) {
    http_response_code(400);
    echo json_encode(['error' => 'lead_id and status are required']);
    exit;
}

$validStatuses = ['raw', 'on_meeting', 'approved', 'paid'];
if (!in_array($newStatus, $validStatuses)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid status']);
    exit;
}

// Fetch lead
$lead = fetch("SELECT * FROM leads WHERE id = ?", [$leadId]);
if (!$lead) {
    http_response_code(404);
    echo json_encode(['error' => 'Lead not found']);
    exit;
}

// Only owner or admin can update
if ($lead['user_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$oldStatus = $lead['status'];

if ($oldStatus !== $newStatus) {
    // Update status
    query("UPDATE leads SET status = ? WHERE id = ?", [$newStatus, $leadId]);
    
    // Log history
    query("INSERT INTO lead_history (lead_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)",
        [$leadId, $oldStatus, $newStatus, $_SESSION['user_id']]);
    
    // Create commission payment if status is approved or paid
    if ($newStatus === 'approved' || $newStatus === 'paid') {
        $existingCommission = fetch(
            "SELECT id FROM commission_payments WHERE lead_id = ? AND type = 'commission'",
            [$leadId]
        );
        
        if (!$existingCommission) {
            $commission = calculateCommission($lead['project_value'], $lead['is_serious']);
            if ($commission > 0) {
                query("INSERT INTO commission_payments (user_id, lead_id, amount, type, status) VALUES (?, ?, ?, 'commission', 'pending')",
                    [$lead['user_id'], $leadId, $commission]);
            }
        }
    }
    
    // Create serious lead commission if marked as serious
    if ($lead['is_serious'] && !$newStatus) {
        $existingSerious = fetch(
            "SELECT id FROM commission_payments WHERE lead_id = ? AND type = 'serious'",
            [$leadId]
        );
        
        if (!$existingSerious) {
            query("INSERT INTO commission_payments (user_id, lead_id, amount, type, status) VALUES (?, ?, ?, 'serious', 'pending')",
                [$lead['user_id'], $leadId, COMMISSION_SERIOUS]);
        }
    }
}

echo json_encode(['success' => true, 'old_status' => $oldStatus, 'new_status' => $newStatus]);
