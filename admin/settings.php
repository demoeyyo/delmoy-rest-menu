<?php
    require __DIR__ . '/_auth.php';
    $msg  = '';
    $keys = ['restaurant_name', 'welcome_message', 'currency', 'takeaway_fee', 'bank_name', 'account_name', 'account_number', 'restaurant_whatsapp', 'payment_timeout_seconds', 'admin_signup_key'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'settings') {
        $up = $pdo->prepare("INSERT INTO menu_settings (setting_key, setting_value) VALUES (?,?)
                             ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        foreach ($keys as $k) {
            $v = trim($_POST[$k] ?? '');
            if ($k === 'takeaway_fee') {
                $v = (string) max(0, (float) $v);
            }

            if ($k === 'payment_timeout_seconds') {
                $v = (string) max(30, (int) $v);
            }

            if ($k === 'restaurant_whatsapp') {
                $v = preg_replace('/\D/', '', $v);
            }

            $up->execute([$k, $v]);
        }
        $msg = 'Settings saved.';
    }
    if (($_POST['action'] ?? '') === 'password') {
        $st = $pdo->prepare("SELECT * FROM menu_admins WHERE id=?");
        $st->execute([$_SESSION['admin_id']]);
        $a = $st->fetch();
        if ($a && password_verify($_POST['current'] ?? '', $a['password_hash']) && strlen($_POST['new'] ?? '') >= 8) {
            $pdo->prepare("UPDATE menu_admins SET password_hash=? WHERE id=?")->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $a['id']]);
            $msg = 'Password changed.';
        } else {
            $msg = 'Password not changed (wrong current password or new one shorter than 8 characters).';
        }

    }
    }
    $S = getSettings($pdo);
    include __DIR__ . '/_header.php';
    $labels = [
    'restaurant_name'         => 'Restaurant Name',
    'welcome_message'         => 'Welcome Message',
    'currency'                => 'Currency Symbol',
    'takeaway_fee'            => 'Takeaway Charge',
    'bank_name'               => 'Bank Name',
    'account_name'            => 'Account Name',
    'account_number'          => 'Account Number',
    'restaurant_whatsapp'     => 'Restaurant WhatsApp (e.g. 2348012345678)',
    'payment_timeout_seconds' => 'Payment Timer (seconds, default 120)',
    'admin_signup_key'        => 'Admin Sign-up Key (share only with trusted staff)',
    ];
?>
<?php if ($msg): ?>
    <div class="msg"><?php echo e($msg) ?></div><?php endif; ?>
<div class="box">
    <h3>Restaurant, Payment & Takeaway Settings</h3>
    <form method="post" class="f"><input type="hidden" name="csrf" value="<?php echo csrf_token() ?>"><input
            type="hidden" name="action" value="settings">

            <?php foreach ($keys as $k): ?>
  <div><label><?php echo e($labels[$k]) ?></label>
  <?php if ($k === 'admin_signup_key'): ?>
    <div class="pw">
      <input type="password" name="<?php echo $k ?>" value="<?php echo e($S[$k] ?? '') ?>">
      <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password">👁️</button>
    </div>
  <?php else: ?>
    <input name="<?php echo $k ?>" value="<?php echo e($S[$k] ?? '') ?>">
  <?php endif; ?>
  </div>
<?php endforeach; ?>

        <div><br><button class="btn">Save Settings</button></div>
    </form>
</div>

<div class="box">
    <div class="box">
        <h3>Change Password</h3>
        <form method="post" class="f"><input type="hidden" name="csrf" value="<?php echo csrf_token() ?>"><input
                type="hidden" name="action" value="password">
            <div class="pw">
                <input type="password" name="current" placeholder="Current password" required>
                <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password">👁️</button>
            </div>
            <div class="pw">
                <input type="password" name="new" placeholder="New password (min 8)" required>
                <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password">👁️</button>
            </div>
            <button class="btn">Change</button>
        </form>
    </div>
</div>

</body>

</html>