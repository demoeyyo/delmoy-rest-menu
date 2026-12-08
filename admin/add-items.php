<?php
require __DIR__ . '/_auth.php';

$msg  = $_SESSION['flash_msg'] ?? '';
$errs = [];
unset($_SESSION['flash_msg']);

/**
 * Saves an uploaded image. Returns [filename|null, error|null].
 * No file chosen is not an error (the image is optional).
 */
function save_image(?array $f): array
{
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Image upload failed. Please try again.'];
    }
    if ($f['size'] > 3 * 1024 * 1024) {
        return [null, 'Image is too large. Maximum is 3 MB.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ok   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($ok[$mime])) {
        return [null, 'Only JPG, PNG or WEBP images are allowed.'];
    }

    $dir = __DIR__ . '/../uploads/items/';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $name = bin2hex(random_bytes(8)) . '.' . $ok[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) {
        return [null, 'Could not save the image on the server.'];
    }
    return [$name, null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';

    // ---------- ADD / EDIT CATEGORY ----------
    if ($act === 'save_cat') {
        $cid  = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $type = ($_POST['type'] ?? '') === 'drink' ? 'drink' : 'food';
        $sort = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '' || mb_strlen($name) > 80) {
            $errs[] = 'Enter a category name (max 80 characters).';
        } else {
            // Duplicate check (case-insensitive), ignoring the category being edited
            $chk = $pdo->prepare("SELECT COUNT(*) FROM menu_categories WHERE LOWER(name) = LOWER(?) AND type = ? AND id <> ?");
            $chk->execute([$name, $type, $cid]);
            if ($chk->fetchColumn() > 0) {
                $errs[] = 'That category already exists.';
            } elseif ($cid) {
                $ex = $pdo->prepare("SELECT COUNT(*) FROM menu_categories WHERE id = ?");
                $ex->execute([$cid]);
                if (!$ex->fetchColumn()) {
                    $errs[] = 'Category not found.';
                } else {
                    $pdo->prepare("UPDATE menu_categories SET name=?, type=?, sort_order=? WHERE id=?")
                        ->execute([$name, $type, $sort, $cid]);
                    $_SESSION['flash_msg'] = 'Category updated.';
                    header('Location: add-items.php');
                    exit;
                }
            } else {
                $pdo->prepare("INSERT INTO menu_categories (name,type,sort_order) VALUES (?,?,?)")
                    ->execute([$name, $type, $sort]);
                $_SESSION['flash_msg'] = 'Category added.';
                header('Location: add-items.php');
                exit;
            }
        }
    }

    // ---------- DELETE CATEGORY ----------
    if ($act === 'del_cat') {
        $pdo->prepare("DELETE FROM menu_categories WHERE id=?")->execute([(int) ($_POST['id'] ?? 0)]);
        $_SESSION['flash_msg'] = 'Category deleted.';
        header('Location: add-items.php');
        exit;
    }

    // ---------- ADD / EDIT ITEM ----------
    if ($act === 'save_item') {
        $id   = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $catId = (int) ($_POST['category_id'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || mb_strlen($name) > 120) $errs[] = 'Enter an item name (max 120 characters).';
        if (mb_strlen($desc) > 255) $errs[] = 'Description must be 255 characters or less.';
        if (!is_numeric($price) || (float) $price < 0) $errs[] = 'Enter a valid price.';
        $cc = $pdo->prepare("SELECT COUNT(*) FROM menu_categories WHERE id = ?");
        $cc->execute([$catId]);
        if (!$cc->fetchColumn()) $errs[] = 'Choose a valid category.';

        $img = null;
        if (!$errs) {
            [$img, $imgErr] = save_image($_FILES['image'] ?? null);
            if ($imgErr) $errs[] = $imgErr;
        }

        if (!$errs) {
            if ($id) {
                $pdo->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,price=?,is_active=? WHERE id=?")
                    ->execute([$catId, $name, $desc, (float) $price, $active, $id]);
                if ($img) {
                    $pdo->prepare("UPDATE menu_items SET image=? WHERE id=?")->execute([$img, $id]);
                }
                $_SESSION['flash_msg'] = 'Item updated.';
            } else {
                $pdo->prepare("INSERT INTO menu_items (category_id,name,description,price,is_active,image) VALUES (?,?,?,?,?,?)")
                    ->execute([$catId, $name, $desc, (float) $price, $active, $img]);
                $_SESSION['flash_msg'] = 'Item added.';
            }
            header('Location: add-items.php');
            exit;
        }
    }
}

$cats = $pdo->query("SELECT * FROM menu_categories ORDER BY type, sort_order, id")->fetchAll();

// Item being edited (?edit=ID)
$edit = null;
if (!empty($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM menu_items WHERE id=?");
    $s->execute([(int) $_GET['edit']]);
    $edit = $s->fetch() ?: null;
}

// Category being edited (?edit_cat=ID)
$editCat = null;
if (!empty($_GET['edit_cat'])) {
    $s = $pdo->prepare("SELECT * FROM menu_categories WHERE id=?");
    $s->execute([(int) $_GET['edit_cat']]);
    $editCat = $s->fetch() ?: null;
}

include __DIR__ . '/_header.php';
?>

<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>
<?php if ($errs): ?>
    <div class="msg" style="background:#fdecea;color:#c0392b">
        <?php foreach ($errs as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- ===================== ADD / EDIT ITEM ===================== -->
<div class="box">
    <h3><?= $edit ? 'Edit Item' : 'Add Item' ?></h3>
    <form method="post" enctype="multipart/form-data" class="f">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="save_item">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

        <div><label>Name</label>
            <input name="name" required maxlength="120" value="<?= e($edit['name'] ?? ($_POST['name'] ?? '')) ?>"></div>

        <div><label>Category</label>
            <select name="category_id" required>
                <option value="">-- Select category --</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($edit['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e(strtoupper($c['type']) . ' – ' . $c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select></div>

        <div><label>Price</label>
            <input type="number" step="0.01" min="0" name="price" required value="<?= e($edit['price'] ?? ($_POST['price'] ?? '')) ?>"></div>

        <div><label>Description</label>
            <input name="description" maxlength="255" value="<?= e($edit['description'] ?? ($_POST['description'] ?? '')) ?>"></div>

        <div>
            <label>Image (JPG/PNG/WEBP, max 3MB)</label>
            <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/webp">
            <div class="ierr" id="imgErr"></div>
            <div class="preview-box">
                <?php $currentImg = !empty($edit['image']) ? '../uploads/items/' . rawurlencode($edit['image']) : ''; ?>
                <img id="imgPreview" src="<?= e($currentImg) ?>" alt="Preview" style="<?= $currentImg ? '' : 'display:none' ?>">
                <span class="hint" id="imgHint" style="<?= $currentImg ? 'display:none' : '' ?>">Image preview will appear here</span>
            </div>
            <div class="preview-meta" id="imgMeta">
                <?= $currentImg ? 'Current image. Choose a new file to replace it.' : '' ?>
            </div>
        </div>

        <div>
            <label><input type="checkbox" name="is_active" style="width:auto" <?= ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active (show on website)</label>
            <br><br>
            <button class="btn" <?= !$cats ? 'disabled' : '' ?>>Save Item</button>
            <?php if ($edit): ?><a class="btn s" href="items.php">Cancel</a><?php endif; ?>
        </div>
    </form>
</div>

<!-- ===================== ADD / EDIT CATEGORY ===================== -->
<div class="box" id="categories">
    <h3><?= $editCat ? 'Edit Category' : 'Add Category' ?></h3>

    <form method="post" class="f">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="save_cat">
        <input type="hidden" name="id" value="<?= (int) ($editCat['id'] ?? 0) ?>">

        <div>
            <label>Category Name</label>
            <input name="name" placeholder="e.g. Rice Dishes" required maxlength="80"
                   value="<?= e($editCat['name'] ?? '') ?>">
        </div>
        <div>
            <label>Type</label>
            <select name="type">
                <option value="food"  <?= ($editCat['type'] ?? '') === 'food'  ? 'selected' : '' ?>>Food</option>
                <option value="drink" <?= ($editCat['type'] ?? '') === 'drink' ? 'selected' : '' ?>>Drink</option>
            </select>
        </div>
        <div>
            <label>Display Order</label>
            <input type="number" name="sort_order" value="<?= (int) ($editCat['sort_order'] ?? 0) ?>">
        </div>
        <div>
            <br>
            <button class="btn"><?= $editCat ? 'Update Category' : 'Add Category' ?></button>
            <?php if ($editCat): ?><a class="btn s" href="add-items.php#categories">Cancel</a><?php endif; ?>
        </div>
    </form>

    <h4 style="margin:22px 0 8px">Existing Categories (<?= count($cats) ?>)</h4>
    <table>
        <tr><th>S/N</th><th>Type</th><th>Name</th><th>Order</th><th>Actions</th></tr>
        <?php $n = 0; foreach ($cats as $c): $n++; ?>
            <tr <?= $editCat && (int) $editCat['id'] === (int) $c['id'] ? 'style="background:#fff7e6"' : '' ?>>
                <td><?= $n ?></td>
                <td><?= e($c['type']) ?></td>
                <td><?= e($c['name']) ?></td>
                <td><?= (int) $c['sort_order'] ?></td>
                <td style="white-space:nowrap">
                    <a class="btn s" href="?edit_cat=<?= (int) $c['id'] ?>#categories">Edit</a>
                    <form method="post" style="display:inline"
                          onsubmit="return confirm('Delete this category and all its items?')">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="del_cat">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button class="btn">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$cats): ?><tr><td colspan="5">No categories yet.</td></tr><?php endif; ?>
    </table>
</div>

<script>
const MAX_BYTES = 3 * 1024 * 1024;
const ALLOWED   = ['image/jpeg', 'image/png', 'image/webp'];
const input     = document.getElementById('imageInput');
const preview   = document.getElementById('imgPreview');
const hint      = document.getElementById('imgHint');
const meta      = document.getElementById('imgMeta');
const errBox    = document.getElementById('imgErr');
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
</script>

</div></body>
</html>