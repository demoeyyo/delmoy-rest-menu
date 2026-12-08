<?php
    require __DIR__ . '/_auth.php';
    $msg = '';

    function save_image(?array $f): ?string
    {
    if (! $f || $f['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if ($f['size'] > 3 * 1024 * 1024) {
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ok   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (! isset($ok[$mime])) {
        return null;
    }

    $dir = __DIR__ . '/../uploads/items/';
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $name = bin2hex(random_bytes(8)) . '.' . $ok[$mime];
    return move_uploaded_file($f['tmp_name'], $dir . $name) ? $name : null;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'add_cat') {
        $pdo->prepare("INSERT INTO menu_categories (name,type,sort_order) VALUES (?,?,?)")
            ->execute([trim($_POST['name']), $_POST['type'] === 'drink' ? 'drink' : 'food', (int) $_POST['sort_order']]);
        $msg = 'Category added.';
    }
    if ($act === 'del_cat') {
        $pdo->prepare("DELETE FROM menu_categories WHERE id=?")->execute([(int) $_POST['id']]);
        $msg = 'Category deleted.';
    }

    if ($act === 'save_item') {
        $id   = (int) ($_POST['id'] ?? 0);
        $img  = save_image($_FILES['image'] ?? null);
        $data = [(int) $_POST['category_id'], trim($_POST['name']), trim($_POST['description']), (float) $_POST['price'], isset($_POST['is_active']) ? 1 : 0];
        if ($id) {
            $pdo->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,price=?,is_active=? WHERE id=?")->execute([ ...$data, $id]);
            if ($img) {
                $pdo->prepare("UPDATE menu_items SET image=? WHERE id=?")->execute([$img, $id]);
            }

            $msg = 'Item updated.';
        } else {
            $pdo->prepare("INSERT INTO menu_items (category_id,name,description,price,is_active,image) VALUES (?,?,?,?,?,?)")->execute([ ...$data, $img]);
            $msg = 'Item added.';
        }
    }
    if ($act === 'del_item') {
        $pdo->prepare("DELETE FROM menu_items WHERE id=?")->execute([(int) $_POST['id']]);
        $msg = 'Item deleted.';
    }
    }

    $cats  = $pdo->query("SELECT * FROM menu_categories ORDER BY type, sort_order, id")->fetchAll();
    $items = $pdo->query("SELECT i.*, c.name AS cat, c.type FROM menu_items i JOIN menu_categories c ON c.id=i.category_id ORDER BY c.type, c.sort_order, i.id")->fetchAll();
    $edit  = null;
    if (! empty($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM menu_items WHERE id=?");
    $s->execute([(int) $_GET['edit']]);
    $edit = $s->fetch();
    }

    include __DIR__ . '/_header.php';
?>
<?php if ($msg): ?>
    <div class="msg"><?php echo e($msg) ?></div><?php endif; ?>

<div class="box">
    <h3><?php echo $edit ? 'Edit Item' : 'Add Item' ?></h3>
    <form method="post" enctype="multipart/form-data" class="f">
        <input type="hidden" name="csrf" value="<?php echo csrf_token() ?>"><input type="hidden" name="action"
            value="save_item">
        <input type="hidden" name="id" value="<?php echo (int) ($edit['id'] ?? 0) ?>">
        <div><label>Name</label><input name="name" required value="<?php echo e($edit['name'] ?? '') ?>"></div>
        <div><label>Category</label><select name="category_id" required>
                <?php foreach ($cats as $c): ?>
                    <option value="<?php echo $c['id'] ?>" <?php echo($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?php echo e(strtoupper($c['type']) . ' – ' . $c['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div><label>Price</label><input type="number" step="0.01" min="0" name="price" required
                value="<?php echo e($edit['price'] ?? '') ?>"></div>
        <div><label>Description</label><input name="description" maxlength="255"
                value="<?php echo e($edit['description'] ?? '') ?>"></div>
        <div>
            <label>Image (JPG/PNG/WEBP, max 3MB)</label>
            <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/webp">
            <div class="ierr" id="imgErr"></div>

            <div class="preview-box">
                <?php $currentImg = ! empty($edit['image']) ? '../uploads/items/' . rawurlencode($edit['image']) : ''; ?>
                <img id="imgPreview" src="<?php echo e($currentImg) ?>" alt="Preview"
                    style="<?php echo $currentImg ? '' : 'display:none' ?>">
                <span class="hint" id="imgHint" style="<?php echo $currentImg ? 'display:none' : '' ?>">Image preview
                    will appear here</span>
            </div>
            <div class="preview-meta" id="imgMeta">
                <?php echo $currentImg ? 'Current image. Choose a new file to replace it.' : '' ?>
            </div>
        </div>

        <div><label><input type="checkbox" name="is_active" style="width:auto" <?php echo($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label><br><br>
            <button class="btn">Save Item</button> <?php if ($edit): ?><a class="btn s"
                    href="items.php">Cancel</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="box">
    <h3>Categories</h3>
    <form method="post" class="f"><input type="hidden" name="csrf" value="<?php echo csrf_token() ?>"><input
            type="hidden" name="action" value="add_cat">
        <input name="name" placeholder="Category name" required>
        <select name="type">
            <option value="food">Food</option>
            <option value="drink">Drink</option>
        </select>
        <input type="number" name="sort_order" value="0" placeholder="Order"><button class="btn">Add Category</button>
    </form>
    <table><?php foreach ($cats as $c): ?>
            <tr>
                <td><?php echo e($c['type']) ?></td>
                <td><?php echo e($c['name']) ?></td>
                <td>
                    <form method="post" onsubmit="return confirm('Delete category and all its items?')"><input type="hidden"
                            name="csrf" value="<?php echo csrf_token() ?>">
                        <input type="hidden" name="action" value="del_cat"><input type="hidden" name="id"
                            value="<?php echo $c['id'] ?>"><button class="btn s">Delete</button>
                    </form>
                </td>
            </tr><?php endforeach; ?>
    </table>
</div>

<div class="box">
    <h3>All Items (<?php echo count($items) ?>)</h3>
    <table>
        <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Active</th>
            <th></th>
        </tr>
        <?php foreach ($items as $i): ?>
            <tr>
                <td>
                    <?php if ($i['image']): ?>
                        <img class="thumb" src="../uploads/items/<?php echo e(rawurlencode($i['image'])) ?>"
                            alt="<?php echo e($i['name']) ?>" onclick="zoomImg(this.src)">
                    <?php else: ?>
                        <span class="noimg">🍽️</span>
                    <?php endif; ?>
                </td>
                <td><?php echo e($i['name']) ?><br><small><?php echo e($i['description']) ?></small></td>
                <td><?php echo e($i['type'] . ' – ' . $i['cat']) ?></td>
                <td><?php echo number_format($i['price'], 2) ?></td>
                <td><?php echo $i['is_active'] ? 'Yes' : 'No' ?></td>
                <td><a class="btn s" href="?edit=<?php echo $i['id'] ?>">Edit</a>
                    <form method="post" style="display:inline" onsubmit="return confirm('Delete item?')"><input
                            type="hidden" name="csrf" value="<?php echo csrf_token() ?>">
                        <input type="hidden" name="action" value="del_item"><input type="hidden" name="id"
                            value="<?php echo $i['id'] ?>"><button class="btn">Delete</button>
                    </form>
                </td>
            </tr><?php endforeach; ?>
    </table>


<div id="lightbox" onclick="this.classList.remove('show')"><img id="lightboxImg" alt=""></div>

<script>
    const MAX_BYTES = 3 * 1024 * 1024;
    const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];
    const input = document.getElementById('imageInput');
    const preview = document.getElementById('imgPreview');
    const hint = document.getElementById('imgHint');
    const meta = document.getElementById('imgMeta');
    const errBox = document.getElementById('imgErr');
    const originalSrc = preview.getAttribute('src') || '';
    let objectUrl = null;

    function fmtSize(b) { return b < 1024 * 1024 ? (b / 1024).toFixed(0) + ' KB' : (b / 1024 / 1024).toFixed(2) + ' MB'; }

    function resetPreview() {
        if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
        if (originalSrc) {
            preview.src = originalSrc; preview.style.display = 'block'; hint.style.display = 'none';
            meta.textContent = 'Current image. Choose a new file to replace it.';
        } else {
            preview.removeAttribute('src'); preview.style.display = 'none'; hint.style.display = 'block';
            meta.textContent = '';
        }
    }

    input.addEventListener('change', function () {
        errBox.textContent = '';
        const f = this.files[0];
        if (!f) { resetPreview(); return; }

        if (!ALLOWED.includes(f.type)) {
            errBox.textContent = 'Only JPG, PNG or WEBP images are allowed.';
            this.value = ''; resetPreview(); return;
        }
        if (f.size > MAX_BYTES) {
            errBox.textContent = 'Image is too large (' + fmtSize(f.size) + '). Maximum is 3 MB.';
            this.value = ''; resetPreview(); return;
        }

        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = URL.createObjectURL(f);
        preview.onload = () => {
            meta.textContent = f.name + ' · ' + preview.naturalWidth + '×' + preview.naturalHeight + ' · ' + fmtSize(f.size) + ' (not saved yet)';
        };
        preview.src = objectUrl;
        preview.style.display = 'block';
        hint.style.display = 'none';
    });

    function zoomImg(src) {
        document.getElementById('lightboxImg').src = src;
        document.getElementById('lightbox').classList.add('show');
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.getElementById('lightbox').classList.remove('show'); });
</script>
</div>
</body>

</html>