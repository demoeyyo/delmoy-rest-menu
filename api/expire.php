<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json');
// Only expires orders whose server-side deadline has really passed. Never marks anything as paid.
$stmt = $pdo->prepare("UPDATE menu_orders SET status='expired'
                       WHERE reference=? AND status='pending' AND expires_at < ?");
$stmt->execute([$_POST['reference'] ?? '', date('Y-m-d H:i:s')]);
echo json_encode(['ok' => true]);
