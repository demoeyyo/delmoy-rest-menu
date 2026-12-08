<?php
require __DIR__ . '/_auth.php';
$S = getSettings($pdo);
$cur = $S['currency'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int) ($_POST['id'] ?? 0);
  $act = $_POST['action'] ?? '';
  if ($act === 'paid') {
    $pdo->prepare("UPDATE menu_orders SET status='paid' WHERE id=?")->execute([$id]);
  }

  if ($act === 'cancelled') {
    $pdo->prepare("UPDATE menu_orders SET status='cancelled' WHERE id=?")->execute([$id]);
  }

  if ($act === 'delete') {
    $pdo->prepare("DELETE FROM menu_orders WHERE id=?")->execute([$id]);
  }

  header('Location: dashboard.php?' . http_build_query(['status' => $_GET['status'] ?? '']));
  exit;
}

// Auto-expire stale pending orders
$pdo->prepare("UPDATE menu_orders SET status='expired' WHERE status='pending' AND expires_at < ?")->execute([date('Y-m-d H:i:s')]);

$status = $_GET['status'] ?? '';
$sql = "SELECT * FROM menu_orders" . ($status ? " WHERE status = :s" : "") . " ORDER BY id DESC LIMIT 200";
$st = $pdo->prepare($sql);
$status ? $st->execute([':s' => $status]) : $st->execute();
$orders = $st->fetchAll();

$itemSt = $pdo->prepare(
    "SELECT oi.name, oi.qty, i.image
     FROM menu_order_items oi
     LEFT JOIN menu_items i ON i.id = oi.item_id
     WHERE oi.order_id = ?"
);

// Public base URL of the site, e.g. https://yourdomain.com/restaurant
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base   = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

include __DIR__ . '/_header.php';
?>
<div class="box">
  <h2>Orders</h2>
  <?php foreach (['' => 'All', 'awaiting_confirmation' => 'Awaiting Confirmation', 'pending' => 'Pending', 'paid' => 'Paid', 'expired' => 'Expired', 'cancelled' => 'Cancelled'] as $k => $v): ?>
    <a class="btn s" href="?status=<?php echo $k ?>"><?php echo $v ?></a>
  <?php endforeach; ?>
</div>
<div class="box">
  <style>
.sn{width:46px;text-align:center;font-weight:600;color:#666}
.oimgs{display:flex;gap:4px;flex-wrap:wrap;max-width:140px}
.oimgs img,.oimgs .noimg{width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid #eee}
.oimgs .noimg{display:inline-flex;align-items:center;justify-content:center;background:#fde7c8}
.oimgs .more{font-size:.75rem;color:#666;align-self:center}
</style>

<table>
  <tr>
    <th class="sn">S/N</th>
    <th>Ref / Date</th>
    <th>Images</th>
    <th>Customer</th>
    <th>Items</th>
    <th>Total</th>
    <th>Status</th>
    <th>Proof</th>
    <th>Actions</th>
  </tr>

  <?php $sn = 0; foreach ($orders as $o):
    $sn++;
    $itemSt->execute([$o['id']]);
    $lines = $itemSt->fetchAll();

    // Unique item images for this order
    $imgs = [];
    foreach ($lines as $l) {
        if (!empty($l['image'])) $imgs[$l['image']] = true;
    }
    $imgs = array_keys($imgs);

    // Public image URLs to send on WhatsApp (max 5)
    $imgUrls = array_map(fn($f) => $base . '/uploads/items/' . rawurlencode($f), array_slice($imgs, 0, 5));

    $waMsg = "Hello {$o['customer_name']}, \n\nWe are pleased to inform you that your payment for Order {$o['reference']} amounting to 
    (" . $cur . number_format($o['grand_total'], 2) . ") has been successfully confirmed. \n\nThank you for choosing {$S['restaurant_name']}! 
    \nYour " . ($o['order_type'] === 'takeaway' ? 'takeaway order' : 'order') . " s currently being prepared and will be ready for collection within 10–20 minutes.
    \nWe appreciate your patronage and look forward to serving you again.\n\nThank you for dining with us!";
    if ($imgUrls) {
        $waMsg .= "\n\nYour order:\n" . implode("\n", $imgUrls);
    }
  ?>
  <tr>
    <td class="sn"><?= $sn ?></td>

    <td><b><?= e($o['reference']) ?></b><br><small><?= e($o['created_at']) ?></small></td>

    <!-- IMAGES -->
    <td>
      <div class="oimgs">
        <?php if ($imgs): foreach (array_slice($imgs, 0, 4) as $f): ?>
          <img src="../uploads/items/<?= e(rawurlencode($f)) ?>" alt="">
        <?php endforeach; if (count($imgs) > 4): ?>
          <span class="more">+<?= count($imgs) - 4 ?></span>
        <?php endif; else: ?>
          <span class="noimg">🍽️</span>
        <?php endif; ?>
      </div>
    </td>

    <td><?= e($o['customer_name']) ?><br><small><?= e($o['whatsapp']) ?></small><br>
      <small><?= $o['order_type'] === 'takeaway' ? '🥡 Takeaway' : '🍽️ Eat In' ?></small>
      <?php if ($o['notes']): ?><br><small><i><?= e($o['notes']) ?></i></small><?php endif; ?>
    </td>

    <td><?php foreach ($lines as $l) echo e($l['name']) . ' × ' . (int) $l['qty'] . '<br>'; ?></td>

    <td>Food: <?= $cur . number_format($o['food_total'], 2) ?><br>
      Drinks: <?= $cur . number_format($o['drinks_total'], 2) ?><br>
      Takeaway: <?= $cur . number_format($o['takeaway_fee'], 2) ?><br>
      <b><?= $cur . number_format($o['grand_total'], 2) ?></b></td>

    <td><span class="tag <?= e($o['status']) ?>"><?= e(str_replace('_', ' ', $o['status'])) ?></span></td>

    <td><?php if ($o['proof_image']): ?>
        <a href="../uploads/proofs/<?= e(rawurlencode($o['proof_image'])) ?>" target="_blank">View</a>
      <?php else: ?>—<?php endif; ?></td>

    <td>
      <form method="post" style="display:flex;gap:4px;flex-wrap:wrap">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">

        <?php if (in_array($o['status'], ['pending', 'awaiting_confirmation', 'expired'])): ?>
          <button class="btn g" name="action" value="paid" style="background:#27ae60">Mark Paid</button>
        <?php endif; ?>

        <?php if ($o['status'] === 'paid'): ?>
          <!-- Text + image links, sent to the customer's number -->
          <a class="btn g" target="_blank" rel="noopener"
             href="https://wa.me/<?= e($o['whatsapp']) ?>?text=<?= rawurlencode($waMsg) ?>">Confirm via WhatsApp</a>

          <?php if ($imgs): ?>
          <!-- Phone only: attaches the real image files -->
          <button type="button" class="btn g share-img" style="background:#128c7e"
                  data-text="<?= e($waMsg) ?>"
                  data-images="<?= e(json_encode(array_map(fn($f) => '../uploads/items/' . rawurlencode($f), array_slice($imgs, 0, 5)))) ?>">
            Send with image
          </button>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($o['status'] !== 'cancelled' && $o['status'] !== 'paid'): ?>
          <button class="btn s" name="action" value="cancelled">Cancel</button>
        <?php endif; ?>

        <button class="btn" name="action" value="delete" onclick="return confirm('Delete this order?')">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>

  <?php if (!$orders): ?>
  <tr><td colspan="9">No orders found.</td></tr>
  <?php endif; ?>
</table>

<script>
document.querySelectorAll('.share-img').forEach(btn => {
  btn.addEventListener('click', async () => {
    const text = btn.dataset.text;
    const urls = JSON.parse(btn.dataset.images || '[]');
    try {
      const files = [];
      for (const u of urls) {
        const r = await fetch(u);
        const b = await r.blob();
        files.push(new File([b], u.split('/').pop(), {type: b.type}));
      }
      if (navigator.canShare && navigator.canShare({files})) {
        await navigator.share({files, text});   // choose WhatsApp, then the customer's chat
      } else {
        alert('Your browser cannot attach images. Use "Confirm via WhatsApp" instead, which sends image links.');
      }
    } catch (e) { /* share cancelled */ }
  });
});
</script>
</div>
</div>
</body>

</html>