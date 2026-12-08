<?php
require __DIR__ . '/_auth.php';

$msg = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

$perPage = 10; // items per page

// ---------- SEARCH TERM ----------
$q = trim($_GET['q'] ?? ($_POST['q'] ?? ''));
$q = mb_substr($q, 0, 100);

// Builds a URL that keeps the page number and the search term
function items_url(int $p = 1, string $q = ''): string
{
    $params = ['page' => $p];
    if ($q !== '') {
        $params['q'] = $q;
    }
    return 'items.php?' . http_build_query($params);
}

// ---------- POST ACTIONS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act  = $_POST['action'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);
    $back = max(1, (int) ($_POST['page'] ?? 1));

    // APPROVE / UNAPPROVE
    if ($act === 'set_approval') {
        $val = ($_POST['approve'] ?? '') === '1' ? 1 : 0;
        $pdo->prepare("UPDATE menu_items SET is_active=? WHERE id=?")->execute([$val, $id]);
        $_SESSION['flash_msg'] = $val ? 'Item approved and now visible on the website.' : 'Item unapproved and hidden from the website.';
        header('Location: ' . items_url($back, $q));
        exit;
    }

    // DELETE
    if ($act === 'del_item') {
        $s = $pdo->prepare("SELECT image FROM menu_items WHERE id=?");
        $s->execute([$id]);
        $image = $s->fetchColumn();

        $pdo->prepare("DELETE FROM menu_items WHERE id=?")->execute([$id]);

        if ($image) {
            $c = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE image=?");
            $c->execute([$image]);
            $path = __DIR__ . '/../uploads/items/' . basename($image);
            if (!$c->fetchColumn() && is_file($path)) {
                @unlink($path);
            }
        }

        $_SESSION['flash_msg'] = 'Item deleted.';
        header('Location: ' . items_url($back, $q));
        exit;
    }
}

// ---------- SEARCH FILTER ----------
$where  = '';
$params = [];
if ($q !== '') {
    // Escape LIKE wildcards typed by the user
    $like  = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where = " WHERE (i.name LIKE :q1 OR i.description LIKE :q2 OR c.name LIKE :q3)";
    $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
}

// ---------- PAGINATION ----------
$cnt = $pdo->prepare(
    "SELECT COUNT(*) FROM menu_items i JOIN menu_categories c ON c.id = i.category_id" . $where
);
$cnt->execute($params);
$total      = (int) $cnt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$offset     = ($page - 1) * $perPage;

$st = $pdo->prepare(
    "SELECT i.*, c.name AS cat, c.type
     FROM menu_items i
     JOIN menu_categories c ON c.id = i.category_id" . $where . "
     ORDER BY c.type, c.sort_order, i.id
     LIMIT :lim OFFSET :off"
);
foreach ($params as $k => $v) {
    $st->bindValue($k, $v, PDO::PARAM_STR);
}
$st->bindValue(':lim', $perPage, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();
$items = $st->fetchAll();

$from = $total ? $offset + 1 : 0;
$to   = min($offset + $perPage, $total);

function page_url(int $p): string
{
    global $q;
    return items_url($p, $q);
}

include __DIR__ . '/_header.php';
?>
<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>

<style>
.btn-add{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;background:linear-gradient(135deg,#b08d57,#e5c78b);color:#25180f;font-weight:700;text-decoration:none;border-radius:8px;transition:.3s ease}
.btn-add:hover{background:#25180f;color:#e5c78b;transform:translateY(-2px)}

/* Top bar: add button + search */
.topbar{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:16px}
.searchform{display:flex;gap:6px;flex:1;min-width:240px;max-width:460px}
.searchform input{flex:1;padding:10px 12px;border:1px solid #ccc;border-radius:8px;font:inherit}
.searchform .btn{padding:10px 16px}
.searchinfo{background:#fdf2e3;border-radius:8px;padding:9px 12px;font-size:.88rem;margin-bottom:12px}
.searchinfo a{color:#c0392b;font-weight:600;margin-left:6px}
td.sn,th.sn{width:48px;text-align:center;color:#666;font-weight:600}

/* Status badge + approve buttons */
.badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:.75rem;font-weight:700;color:#fff}
.badge.ok{background:#27ae60}.badge.wait{background:#e67e22}
.btn.approve{background:#27ae60}
.btn.unapprove{background:#e67e22}

/* Pagination */
.pager{display:flex;flex-wrap:wrap;gap:6px;align-items:center;justify-content:space-between;margin-top:14px}
.pager .info{font-size:.85rem;color:#666}
.pager .links{display:flex;flex-wrap:wrap;gap:4px}
.pager a,.pager span.cur,.pager span.dis{min-width:34px;text-align:center;padding:7px 10px;border-radius:6px;font-size:.85rem;text-decoration:none;border:1px solid #ddd;color:#2d1b12;background:#fff}
.pager a:hover{background:#fdebd0}
.pager span.cur{background:#c0392b;border-color:#c0392b;color:#fff;font-weight:700}
.pager span.dis{opacity:.45}

/* Confirmation modal */
#approve{position:fixed;inset:0;background:#000a;display:none;align-items:center;justify-content:center;z-index:999;padding:16px}
#approve.show{display:flex}
#approve .card{background:#fff;border-radius:12px;padding:22px;width:100%;max-width:380px;text-align:center;box-shadow:0 10px 30px #0005}
#approve h4{margin:0 0 8px;font-size:1.1rem}
#approve p{margin:0 0 18px;color:#555;font-size:.92rem}
#approve .acts{display:flex;gap:10px;justify-content:center}
#approve .acts button{padding:9px 20px;border:0;border-radius:6px;cursor:pointer;font-weight:600}
#approve .yes{background:#c0392b;color:#fff}
#approve .yes.edit,#approve .yes.approve{background:#27ae60}
#approve .yes.unapprove{background:#e67e22}
#approve .no{background:#e5e5e5;color:#333}

/* Thumbnails + zoom */
.thumb{width:50px;height:50px;object-fit:cover;border-radius:6px;cursor:zoom-in;border:1px solid #eee}
.noimg{display:inline-flex;width:50px;height:50px;border-radius:6px;background:#fde7c8;align-items:center;justify-content:center;font-size:1.4rem}
#lightbox{position:fixed;inset:0;background:#000b;display:none;align-items:center;justify-content:center;z-index:998;cursor:zoom-out;padding:20px}
#lightbox.show{display:flex}
#lightbox img{max-width:100%;max-height:100%;border-radius:10px}
</style>

<div class="box">

    <div class="topbar">
        <a href="add-items.php" class="btn-add">＋ Add New Item</a>

        <!-- SEARCH -->
        <form method="get" action="items.php" class="searchform">
            <input type="search" name="q" value="<?= e($q) ?>" maxlength="100"
                   placeholder="Search name, description or category...">
            <button class="btn">Search</button>
            <?php if ($q !== ''): ?><a class="btn s" href="items.php">Clear</a><?php endif; ?>
        </form>
    </div>

    <?php if ($q !== ''): ?>
        <div class="searchinfo">
            <?= $total ?> result<?= $total === 1 ? '' : 's' ?> for "<b><?= e($q) ?></b>"
            <a href="items.php">Clear search</a>
        </div>
    <?php endif; ?>

    <h3>All Items (<?= $total ?>)</h3>

    <table>
        <tr>
            <th class="sn">S/N</th>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>

        <?php $sn = $offset; foreach ($items as $i): $sn++; ?>
        <tr>
            <td class="sn"><?= $sn ?></td>
            <td>
                <?php if ($i['image']): ?>
                    <img class="thumb" src="../uploads/items/<?= e(rawurlencode($i['image'])) ?>"
                         alt="<?= e($i['name']) ?>" onclick="zoomImg(this.src)">
                <?php else: ?>
                    <span class="noimg">🍽️</span>
                <?php endif; ?>
            </td>
            <td><?= e($i['name']) ?><br><small><?= e($i['description']) ?></small></td>
            <td><?= e($i['type'] . ' – ' . $i['cat']) ?></td>
            <td><?= number_format($i['price'], 2) ?></td>
            <td>
                <?php if ($i['is_active']): ?>
                    <span class="badge ok">Approved</span>
                <?php else: ?>
                    <span class="badge wait">Not approved</span>
                <?php endif; ?>
            </td>
            <td style="white-space:nowrap">

                <!-- APPROVE / UNAPPROVE -->
                <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="set_approval">
                    <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                    <input type="hidden" name="page" value="<?= $page ?>">
                    <input type="hidden" name="q" value="<?= e($q) ?>">
                    <?php if ($i['is_active']): ?>
                        <input type="hidden" name="approve" value="0">
                        <button type="button" class="btn unapprove" data-approve="unapprove"
                                data-name="<?= e($i['name']) ?>">Unapprove</button>
                    <?php else: ?>
                        <input type="hidden" name="approve" value="1">
                        <button type="button" class="btn approve" data-approve="approve"
                                data-name="<?= e($i['name']) ?>">Approve</button>
                    <?php endif; ?>
                </form>

                <!-- EDIT -->
                <button type="button" class="btn s" data-approve="edit"
                        data-name="<?= e($i['name']) ?>"
                        data-url="add-items.php?edit=<?= (int) $i['id'] ?>">Edit</button>

                <!-- DELETE -->
                <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="del_item">
                    <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                    <input type="hidden" name="page" value="<?= $page ?>">
                    <input type="hidden" name="q" value="<?= e($q) ?>">
                    <button type="button" class="btn" data-approve="delete"
                            data-name="<?= e($i['name']) ?>">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>

        <?php if (!$items): ?>
        <tr><td colspan="7"><?= $q !== '' ? 'No items match your search.' : 'No items yet.' ?></td></tr>
        <?php endif; ?>
    </table>

    <!-- PAGINATION -->
    <?php if ($totalPages > 1): ?>
    <div class="pager">
        <div class="info">Showing <?= $from ?>–<?= $to ?> of <?= $total ?> items</div>
        <div class="links">
            <?php if ($page > 1): ?>
                <a href="<?= e(page_url(1)) ?>">«</a>
                <a href="<?= e(page_url($page - 1)) ?>">‹ Prev</a>
            <?php else: ?>
                <span class="dis">«</span><span class="dis">‹ Prev</span>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);
            if ($start > 1): ?><a href="<?= e(page_url(1)) ?>">1</a><?php if ($start > 2): ?><span class="dis">…</span><?php endif; endif;
            for ($p = $start; $p <= $end; $p++):
                if ($p === $page): ?><span class="cur"><?= $p ?></span>
                <?php else: ?><a href="<?= e(page_url($p)) ?>"><?= $p ?></a><?php endif;
            endfor;
            if ($end < $totalPages): if ($end < $totalPages - 1): ?><span class="dis">…</span><?php endif; ?><a href="<?= e(page_url($totalPages)) ?>"><?= $totalPages ?></a><?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= e(page_url($page + 1)) ?>">Next ›</a>
                <a href="<?= e(page_url($totalPages)) ?>">»</a>
            <?php else: ?>
                <span class="dis">Next ›</span><span class="dis">»</span>
            <?php endif; ?>
        </div>
    </div>
    <?php elseif ($total): ?>
        <div class="pager"><div class="info">Showing <?= $from ?>–<?= $to ?> of <?= $total ?> items</div></div>
    <?php endif; ?>

</div>

<!-- CONFIRMATION MODAL -->
<div id="approve">
    <div class="card">
        <h4 id="apTitle"></h4>
        <p id="apText"></p>
        <div class="acts">
            <button type="button" class="no" id="apNo">Cancel</button>
            <button type="button" class="yes" id="apYes">Yes</button>
        </div>
    </div>
</div>

<!-- IMAGE LIGHTBOX -->
<div id="lightbox" onclick="this.classList.remove('show')"><img id="lightboxImg" alt=""></div>

<script>
const modal   = document.getElementById('approve');
const apTitle = document.getElementById('apTitle');
const apText  = document.getElementById('apText');
const apYes   = document.getElementById('apYes');
let pendingAction = null;

const TEXTS = {
    approve:   {t: 'Approve this item?',   p: n => '"' + n + '" will become visible to customers on the website.', y: 'Yes, approve',   c: 'yes approve'},
    unapprove: {t: 'Unapprove this item?', p: n => '"' + n + '" will be hidden from the website.',                 y: 'Yes, unapprove', c: 'yes unapprove'},
    edit:      {t: 'Edit this item?',      p: n => 'Open "' + n + '" in the edit form?',                           y: 'Yes, edit',      c: 'yes edit'},
    delete:    {t: 'Delete this item?',    p: n => '"' + n + '" will be permanently removed. This cannot be undone.', y: 'Yes, delete', c: 'yes'}
};

function openModal(kind, name, run) {
    const x = TEXTS[kind];
    apTitle.textContent = x.t;
    apText.textContent  = x.p(name);
    apYes.textContent   = x.y;
    apYes.className     = x.c;
    pendingAction = run;
    modal.classList.add('show');
}
function closeModal() { modal.classList.remove('show'); pendingAction = null; }

document.querySelectorAll('[data-approve]').forEach(btn => {
    btn.addEventListener('click', () => {
        const kind = btn.dataset.approve;
        const name = btn.dataset.name;
        if (kind === 'edit') {
            openModal(kind, name, () => { window.location.href = btn.dataset.url; });
        } else {
            openModal(kind, name, () => { btn.closest('form').submit(); });
        }
    });
});

apYes.addEventListener('click', () => { const run = pendingAction; closeModal(); if (run) run(); });
document.getElementById('apNo').addEventListener('click', closeModal);
modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });

function zoomImg(src) {
    document.getElementById('lightboxImg').src = src;
    document.getElementById('lightbox').classList.add('show');
}
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.getElementById('lightbox').classList.remove('show');
        closeModal();
    }
});
</script>

</div></body>
</html>