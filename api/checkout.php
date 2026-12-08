<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json');

function fail($m)
{echo json_encode(['ok' => false, 'error' => $m]);exit;}

$in = json_decode(file_get_contents('php://input'), true);
if (! is_array($in)) {
    fail('Invalid request.');
}

$name  = trim($in['name'] ?? '');
$wa    = normalize_whatsapp((string) ($in['whatsapp'] ?? ''));
$type  = $in['order_type'] ?? '';
$notes = mb_substr(trim($in['notes'] ?? ''), 0, 500);
$cart  = $in['cart'] ?? [];

if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    fail('Enter your full name.');
}

if (! $wa) {
    fail('Enter a valid WhatsApp number.');
}

if (! in_array($type, ['eat_in', 'takeaway'], true)) {
    fail('Select Eat In or Takeaway.');
}

if (! is_array($cart) || ! $cart) {
    fail('Your cart is empty.');
}

$S       = getSettings($pdo);
$timeout = max(30, (int) $S['payment_timeout_seconds']);

// Rebuild prices from the database – never trust the browser
$ids   = array_map('intval', array_keys($cart));
$in_ph = implode(',', array_fill(0, count($ids), '?'));
$stmt  = $pdo->prepare("SELECT i.id, i.name, i.price, c.type FROM menu_items i
                       JOIN menu_categories c ON c.id=i.category_id
                       WHERE i.is_active=1 AND i.id IN ($in_ph)");
$stmt->execute($ids);
$rows = $stmt->fetchAll();
if (! $rows) {
    fail('Items not found.');
}

$food  = 0;
$drink = 0;
$lines = [];
foreach ($rows as $r) {
    $qty = max(1, min(99, (int) $cart[$r['id']]));
    $sub = $r['price'] * $qty;
    if ($r['type'] === 'food') {
        $food += $sub;
    } else {
        $drink += $sub;
    }

    $lines[] = [$r['id'], $r['name'], $r['type'], $r['price'], $qty, $sub];
}
$fee     = $type === 'takeaway' ? (float) $S['takeaway_fee'] : 0;
$grand   = $food + $drink + $fee;
$ref     = 'ORD' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
$expires = date('Y-m-d H:i:s', time() + $timeout);

try {
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO menu_orders
        (reference,customer_name,whatsapp,order_type,notes,food_total,drinks_total,takeaway_fee,grand_total,status,expires_at)
        VALUES (?,?,?,?,?,?,?,?,?,'pending',?)")
        ->execute([$ref, $name, $wa, $type, $notes, $food, $drink, $fee, $grand, $expires]);
    $oid = $pdo->lastInsertId();
    $ins = $pdo->prepare("INSERT INTO menu_order_items (order_id,item_id,name,type,unit_price,qty,subtotal) VALUES (?,?,?,?,?,?,?)");
    foreach ($lines as $l) {
        $ins->execute([$oid, ...$l]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fail('Could not create order.');
}

echo json_encode(['ok' => true, 'reference' => $ref, 'grand_total' => $grand, 'seconds_left' => $timeout]);
