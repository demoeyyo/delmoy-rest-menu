<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json');
function fail($m, $exp = false)
{echo json_encode(['ok' => false, 'error' => $m, 'expired' => $exp]);exit;}

$ref  = $_POST['reference'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM menu_orders WHERE reference = ?");
$stmt->execute([$ref]);
$o = $stmt->fetch();
if (! $o) {
    fail('Order not found.');
}

if ($o['status'] !== 'pending') {
    fail('This order can no longer accept payment proof.', $o['status'] === 'expired');
}

if (strtotime($o['expires_at']) < time()) {
    $pdo->prepare("UPDATE menu_orders SET status='expired' WHERE id=? AND status='pending'")->execute([$o['id']]);
    fail('Payment session expired.', true);
}

if (empty($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
    fail('Upload failed.');
}

if ($_FILES['proof']['size'] > 5 * 1024 * 1024) {
    fail('File too large (max 5MB).');
}

$mime    = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['proof']['tmp_name']);
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (! isset($allowed[$mime])) {
    fail('Only JPG, PNG or WEBP images are allowed.');
}

$dir = __DIR__ . '/../uploads/proofs/';
if (! is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$fname = $o['reference'] . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
if (! move_uploaded_file($_FILES['proof']['tmp_name'], $dir . $fname)) {
    fail('Could not save file.');
}

$pdo->prepare("UPDATE menu_orders SET proof_image=?, status='awaiting_confirmation' WHERE id=?")->execute([$fname, $o['id']]);

// Build WhatsApp message to the restaurant
$S     = getSettings($pdo);
$items = $pdo->prepare("SELECT name, qty, subtotal FROM menu_order_items WHERE order_id=?");
$items->execute([$o['id']]);
$msg = "*New Order {$o['reference']}*\nName: {$o['customer_name']}\nType: " . ($o['order_type'] === 'takeaway' ? 'Takeaway' : 'Eat In') . "\n\n";
foreach ($items->fetchAll() as $i) {
    $msg .= "• {$i['name']} x{$i['qty']} – {$S['currency']}" . number_format($i['subtotal'], 2) . "\n";
}

if ($o['takeaway_fee'] > 0) {
    $msg .= "Takeaway charge: {$S['currency']}" . number_format($o['takeaway_fee'], 2) . "\n";
}

$msg .= "\n*Total: {$S['currency']}" . number_format($o['grand_total'], 2) . "*\nPayment proof uploaded.";
if ($o['notes']) {
    $msg .= "\nNote: {$o['notes']}";
}

$to = preg_replace('/\D/', '', $S['restaurant_whatsapp']);
echo json_encode(['ok' => true, 'whatsapp_url' => "https://wa.me/$to?text=" . rawurlencode($msg)]);
