<?php $page = basename($_SERVER['SCRIPT_NAME']); ?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin</title>
    <style>
        body {
            margin: 0;
            font-family: Segoe UI, Arial, sans-serif;
            background: #f4f4f7
        }

        .top {
            background: #2d1b12;
            color: #fff;
            padding: 12px 18px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            align-items: center
        }

        .top a {
            color: #fdebd0;
            text-decoration: none;
            padding: 6px 10px;
            border-radius: 6px
        }

        .top a.on {
            background: #c0392b;
            color: #fff
        }

        .wrap {
            max-width: 1150px;
            margin: 18px auto;
            padding: 0 14px
        }

        .box {
            background: #fff;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 18px;
            box-shadow: 0 1px 5px #0002;
            overflow-x: auto
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: .9rem
        }

        th,
        td {
            padding: 8px;
            border-bottom: 1px solid #eee;
            text-align: left;
            vertical-align: top
        }

        input,
        select,
        textarea {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font: inherit;
            width: 100%;
            box-sizing: border-box
        }

        .f {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px
        }

        .btn {
            background: #c0392b;
            color: #fff;
            border: 0;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: .85rem
        }

        .btn.g {
            background: #25d366
        }

        .btn.s {
            background: #555
        }

        .tag {
            padding: 2px 8px;
            border-radius: 10px;
            font-size: .75rem;
            color: #fff
        }

        .pending {
            background: #999
        }

        .awaiting_confirmation {
            background: #e67e22
        }

        .paid {
            background: #27ae60
        }

        .expired,
        .cancelled {
            background: #c0392b
        }

        .msg {
            background: #e8f8ee;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 12px
        }

        .pw {
            position: relative
        }

        .pw input {
            padding-right: 46px
        }

        .pw .eye {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            color: #555;
            border: 0;
            padding: 6px 10px;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1
        }

        .preview-box {
            margin-top: 8px;
            border: 2px dashed #ccc;
            border-radius: 10px;
            min-height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fafafa;
            overflow: hidden;
            position: relative
        }

        .preview-box img {
            max-width: 100%;
            max-height: 220px;
            object-fit: contain;
            display: block
        }

        .preview-box .hint {
            color: #999;
            font-size: .85rem;
            padding: 10px;
            text-align: center
        }

        .preview-meta {
            font-size: .78rem;
            color: #666;
            margin-top: 4px
        }

        .ierr {
            color: #c0392b;
            font-size: .85rem;
            margin-top: 4px
        }

        .thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            cursor: zoom-in;
            border: 1px solid #eee
        }

        .noimg {
            display: inline-flex;
            width: 50px;
            height: 50px;
            border-radius: 6px;
            background: #fde7c8;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem
        }

        #lightbox {
            position: fixed;
            inset: 0;
            background: #000b;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 999;
            cursor: zoom-out;
            padding: 20px
        }

        #lightbox.show {
            display: flex
        }

        #lightbox img {
            max-width: 100%;
            max-height: 100%;
            border-radius: 10px
        }
    </style>
</head>

<body>
    <div class="top"><b>🍛 Admin</b>
        <a class="<?php echo $page === 'dashboard.php' ? 'on' : '' ?>" href="dashboard.php">Orders</a>
        <a class="<?php echo $page === 'items.php' ? 'on' : '' ?>" href="items.php">Menu Items</a>
        <a class="<?= in_array($page, ['add-items.php']) ? 'on' : '' ?>" href="add-items.php">Add Menu Item</a>
        <a class="<?php echo $page === 'settings.php' ? 'on' : '' ?>" href="settings.php">Settings</a>
        <a href="../index.php" target="_blank">View Site</a><a href="logout.php" style="margin-left:auto">Logout</a>
    </div>
    <div class="wrap"></div>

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