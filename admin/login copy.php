<?php
    require __DIR__ . '/../config.php';
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare("SELECT * FROM menu_admins WHERE username = ?");
    $st->execute([trim($_POST['username'] ?? '')]);
    $a = $st->fetch();
    if ($a && password_verify($_POST['password'] ?? '', $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $a['id'];
        header('Location: dashboard.php');
        exit;
    }
    $err = 'Invalid username or password.';

    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);

    }
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login</title>
    <style>
        body {
            font-family: Segoe UI, Arial;
            background: #2d1b12;
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            margin: 0
        }

        form {
            background: #fff;
            padding: 28px;
            border-radius: 12px;
            width: 320px
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 6px 0 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box
        }

        button {
            width: 100%;
            padding: 11px;
            background: #c0392b;
            color: #fff;
            border: 0;
            border-radius: 6px;
            cursor: pointer
        }

        .e {
            color: #c0392b
        }

        .pw {
            position: relative;
            margin: 6px 0 12px
        }

        .pw input {
            margin: 0;
            padding-right: 46px
        }

        .pw .eye {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: auto;
            padding: 6px 10px;
            background: none;
            color: #555;
            border: 0;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1
        }
    </style>
</head>

<body>
    <form method="post">
        <h2>Admin Login</h2>
        <?php if ($flash): ?>
            <p style="color:#1e8449"><?php echo e($flash) ?>
            </p>
        <?php endif; ?>
        <?php if ($err): ?>
            <p class="e"><?php echo e($err) ?></p><?php endif; ?>
        <input type="hidden" name="csrf" value="<?php echo csrf_token() ?>">
        <label>Username</label><input name="username" required>
        <label>Password</label>
        <div class="pw">
            <input type="password" name="password" required>
            <button type="button" class="eye" onclick="togglePw(this)" aria-label="Show password">👁️</button>
        </div>
        <button>Login</button>
        <p style="text-align:center;font-size:.9rem">No account? <a href="signup.php">Sign up</a>
        </p>
    </form>

    <script>
        function togglePw(btn) {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? '🙈' : '👁️';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        }
    </script>

</body>

</html>