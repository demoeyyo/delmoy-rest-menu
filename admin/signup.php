<?php
    require __DIR__ . '/../config.php';

    // Already logged in? Go to dashboard.
    if (! empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
    }

    $errors = [];
    $old    = ['username' => '', 'email' => ''];

    // Is this the first admin ever? Then no key is needed.
    $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM menu_admins")->fetchColumn();
    $isFirst    = ($adminCount === 0);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Simple brute-force throttle: 5 attempts per 10 minutes per session
    $_SESSION['su_attempts'] = array_filter($_SESSION['su_attempts'] ?? [], fn($t) => $t > time() - 600);
    if (count($_SESSION['su_attempts']) >= 5) {
        $errors[] = 'Too many attempts. Please wait 10 minutes and try again.';
    } else {
        $_SESSION['su_attempts'][] = time();

        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $pass     = $_POST['password'] ?? '';
        $pass2    = $_POST['password2'] ?? '';
        $key      = trim($_POST['signup_key'] ?? '');
        $old      = ['username' => $username, 'email' => $email];

        // Validate sign-up key (skipped for the very first admin)
        if (! $isFirst) {
            $st = $pdo->prepare("SELECT setting_value FROM menu_settings WHERE setting_key = 'admin_signup_key'");
            $st->execute();
            $realKey = (string) $st->fetchColumn();
            if ($realKey === '' || ! hash_equals($realKey, $key)) {
                $errors[] = 'Invalid sign-up key.';
            }
        }

        if (! preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = 'Username must be 3–30 characters: letters, numbers or underscore.';
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address or leave it empty.';
        }

        if (strlen($pass) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }

        if (! preg_match('/[A-Za-z]/', $pass) || ! preg_match('/\d/', $pass)) {
            $errors[] = 'Password must contain at least one letter and one number.';
        }

        if ($pass !== $pass2) {
            $errors[] = 'Passwords do not match.';
        }

        if (! $errors) {
            try {
                $ins = $pdo->prepare("INSERT INTO menu_admins (username, email, password_hash) VALUES (?, ?, ?)");
                $ins->execute([
                    $username,
                    $email !== '' ? $email : null,
                    password_hash($pass, PASSWORD_DEFAULT),
                ]);
                $_SESSION['flash'] = 'Account created. You can now log in.';
                header('Location: login.php');
                exit;
            } catch (PDOException $ex) {
                // 23000 = duplicate username or email
                $errors[] = ($ex->getCode() === '23000')
                    ? 'That username or email is already registered.'
                    : 'Could not create account. Please try again.';
            }
        }
    }
    }
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Sign Up</title>
    <style>
        body {
            font-family: Segoe UI, Arial, sans-serif;
            background: #2d1b12;
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 14px;
            box-sizing: border-box
        }

        form {
            background: #fff;
            padding: 28px;
            border-radius: 12px;
            width: 100%;
            max-width: 360px
        }

        h2 {
            margin-top: 0
        }

        label {
            font-weight: 600;
            font-size: .9rem
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 6px 0 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font: inherit
        }

        button {
            width: 100%;
            padding: 11px;
            background: #c0392b;
            color: #fff;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700
        }

        .e {
            background: #fdecea;
            color: #c0392b;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 12px;
            font-size: .88rem
        }

        .e p {
            margin: 2px 0
        }

        .note {
            background: #e8f8ee;
            color: #1e8449;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 12px;
            font-size: .88rem
        }

        a {
            color: #c0392b
        }

        .s {
            text-align: center;
            margin-top: 14px;
            font-size: .9rem
        }
        .pw{position:relative;margin:6px 0 12px}
.pw input{margin:0;padding-right:46px}
.pw .eye{position:absolute;right:4px;top:50%;transform:translateY(-50%);width:auto;padding:6px 10px;background:none;color:#555;border:0;cursor:pointer;font-size:1.1rem;line-height:1}
    </style>
</head>

<body>
    <form method="post" autocomplete="off">
        <h2>Admin Sign Up</h2>

        <?php if ($isFirst): ?>
            <div class="note">No admin exists yet. You are creating the first admin account.</div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="e"><?php foreach ($errors as $er): ?>
                    <p><?php echo e($er) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <input type="hidden" name="csrf" value="<?php echo csrf_token() ?>">

        <label>Username</label>
        <input name="username" required maxlength="30" value="<?php echo e($old['username']) ?>">

        <label>Email (optional)</label>
        <input type="email" name="email" maxlength="120" value="<?php echo e($old['email']) ?>">

          <label>Password</label>
  <div class="pw">
    <input type="password" name="password" required minlength="8">
    <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password">👁️</button>
  </div>

  <label>Confirm Password</label>
  <div class="pw">
    <input type="password" name="password2" required minlength="8">
    <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password">👁️</button>
  </div>

  <?php if (! $isFirst): ?>
    <label>Sign-up Key</label>
    <div class="pw">
      <input type="password" name="signup_key" required>
      <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password">👁️</button>
    </div>
  <?php endif; ?>

        <button>Create Account</button>
        <div class="s">Already have an account? <a href="login.php">Log in</a></div>
    </form>

    <script>
function togglePw(btn){
  const input = btn.parentElement.querySelector('input');
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.textContent = show ? '🙈' : '👁️';
  btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
}
</script>

</body>

</html>