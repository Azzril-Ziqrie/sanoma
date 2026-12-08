<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
$item = ['id' => 0, 'name' => '', 'category' => '', 'description' => '', 'price' => '', 'photo' => null, 'available' => 1, 'featured' => 0, 'sort' => 0];
if ($edit !== '' && $edit !== 'new') {
    $item = q('SELECT * FROM menu_items WHERE id = ?', [(int) $edit])->fetch();
    if (!$item) { flash('Menu tidak ditemukan.', 'err'); redirect('admin/menu.php'); }
}

/** Categories used by menu items plus empty ones created in the dashboard. */
function all_categories(): array
{
    $used = q('SELECT DISTINCT category FROM menu_items')->fetchAll(PDO::FETCH_COLUMN);
    $saved = qa_list(q("SELECT value FROM settings WHERE key = 'category_order'")->fetchColumn() ?: '[]');
    return ordered_categories(array_values(array_unique(array_map('strval', [...$used, ...$saved]))));
}

function save_categories(array $names): void
{
    save_setting('category_order', json_encode(array_values($names), JSON_UNESCAPED_UNICODE));
}

$error = '';
if (is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'add_category') {
        $name = post('new_category');
        $existing = all_categories();
        if ($name === '') {
            flash('Isi nama kategori baru.', 'err');
        } elseif (in_array(mb_strtolower($name), array_map('mb_strtolower', $existing), true)) {
            flash('Kategori "' . $name . '" sudah ada.', 'err');
        } else {
            save_categories([...$existing, $name]);
            flash('Kategori "' . $name . '" ditambahkan. Tampil di website setelah ada menunya.');
        }
        redirect('admin/menu.php#kategori');
    }

    if ($action === 'delete_category') {
        $name = post('name');
        if (q('SELECT 1 FROM menu_items WHERE category = ?', [$name])->fetch()) {
            flash('Kategori "' . $name . '" masih berisi menu. Pindahkan atau hapus menunya dulu.', 'err');
        } else {
            save_categories(array_filter(all_categories(), fn($c) => $c !== $name));
            flash('Kategori "' . $name . '" dihapus.');
        }
        redirect('admin/menu.php#kategori');
    }

    if ($action === 'categories') {
        $old = (array) ($_POST['cat_old'] ?? []);
        $moves = [];
        $positions = [];
        foreach ($old as $n => $from) {
            $to = trim((string) ($_POST['cat_new'][$n] ?? ''));
            if ($to === '') { flash('Nama kategori tidak boleh kosong.', 'err'); redirect('admin/menu.php'); }
            // Collect ids first so that swapping two names does not merge them.
            $moves[$to] = [...($moves[$to] ?? []), ...q('SELECT id FROM menu_items WHERE category = ?', [(string) $from])->fetchAll(PDO::FETCH_COLUMN)];
            $positions[$to] = (int) ($_POST['cat_pos'][$n] ?? 0);
        }
        db()->beginTransaction();
        foreach ($moves as $to => $ids) {
            foreach ($ids as $id) q('UPDATE menu_items SET category = ? WHERE id = ?', [(string) $to, $id]);
        }
        asort($positions);
        save_categories(array_map('strval', array_keys($positions)));
        db()->commit();
        flash('Kategori disimpan.');
        redirect('admin/menu.php');
    }

    if ($action === 'delete' || $action === 'toggle') {
        $row = q('SELECT * FROM menu_items WHERE id = ?', [(int) post('id')])->fetch();
        if ($row && $action === 'delete') {
            q('DELETE FROM menu_items WHERE id = ?', [$row['id']]);
            delete_upload($row['photo']);
            flash('Menu "' . $row['name'] . '" dihapus.');
        } elseif ($row) {
            q('UPDATE menu_items SET available = 1 - available WHERE id = ?', [$row['id']]);
            flash('Status "' . $row['name'] . '" diperbarui.');
        }
        redirect('admin/menu.php');
    }

    $item = array_merge($item, [
        'name' => post('name'), 'category' => post('category'), 'description' => post('description'),
        'price' => post('price'), 'sort' => (int) post('sort'),
        'available' => empty($_POST['available']) ? 0 : 1, 'featured' => empty($_POST['featured']) ? 0 : 1,
    ]);
    if ($item['name'] === '' || $item['category'] === '') {
        $error = 'Nama dan kategori wajib diisi.';
    } elseif (!ctype_digit($item['price'])) {
        $error = 'Harga harus berupa angka tanpa titik, contoh: 28000.';
    } else {
        try {
            [$photo, $old] = photo_change('photo', $item['photo']);
            $data = [$item['name'], $item['category'], $item['description'], (int) $item['price'], $photo, $item['available'], $item['featured'], $item['sort']];
            if ($item['id']) {
                q('UPDATE menu_items SET name=?, category=?, description=?, price=?, photo=?, available=?, featured=?, sort=? WHERE id=?', [...$data, $item['id']]);
            } else {
                q('INSERT INTO menu_items (name, category, description, price, photo, available, featured, sort) VALUES (?,?,?,?,?,?,?,?)', $data);
            }
            delete_upload($old);
            flash('Menu "' . $item['name'] . '" disimpan.');
            redirect('admin/menu.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

if ($edit !== ''):
    $categories = all_categories();
    admin_start($item['id'] ? 'Edit menu' : 'Tambah menu', 'menu');
    show_error($error);
    ?>
    <form method="post" enctype="multipart/form-data" class="card" data-guard>
        <?= csrf_field() ?>
        <div class="field"><label for="name">Nama menu</label><input id="name" name="name" required value="<?= e($item['name']) ?>"></div>
        <div class="cols">
            <div class="field"><label for="category">Kategori</label>
                <input id="category" name="category" required list="cats" value="<?= e($item['category']) ?>" placeholder="Coffee, Matcha, Pastry…">
                <datalist id="cats"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach ?></datalist>
            </div>
            <div class="field"><label for="price">Harga (Rp)</label><input type="number" id="price" name="price" required min="0" step="1" inputmode="numeric" value="<?= e((string) $item['price']) ?>"></div>
            <div class="field"><label for="sort">Urutan</label><input type="number" id="sort" name="sort" value="<?= (int) $item['sort'] ?>"><small>Angka kecil tampil duluan.</small></div>
        </div>
        <div class="field"><label for="description">Deskripsi</label><textarea id="description" name="description" rows="3"><?= e($item['description']) ?></textarea></div>
        <?php photo_field('photo', 'Foto menu', $item['photo']) ?>
        <?php switch_field('available', 'Tersedia', (bool) $item['available']) ?>
        <?php switch_field('featured', 'Tandai sebagai favorit', (bool) $item['featured']) ?>
        <p class="actions"><button class="btn">Simpan menu</button> <a class="btn plain" href="<?= url('admin/menu.php') ?>">Batal</a></p>
    </form>
    <?php
else:
    $items = q('SELECT * FROM menu_items ORDER BY sort, name')->fetchAll();
    admin_start('Menu', 'menu');
    ?>
    <div class="toolbar">
        <input type="search" data-search="#menu-rows" placeholder="Cari nama atau kategori" aria-label="Cari menu">
        <a class="btn" href="<?= url('admin/menu.php?edit=new') ?>">Tambah menu</a>
    </div>
    <div class="table"><table>
        <thead><tr><th>Foto</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="menu-rows">
        <?php foreach ($items as $row): ?>
            <tr>
                <td><?php if ($row['photo']): ?><img class="mini" src="<?= e(photo_url($row['photo'])) ?>" alt=""><?php else: ?><span class="mini"></span><?php endif ?></td>
                <td><?= e($row['name']) ?><?= $row['featured'] ? ' <span class="badge">favorit</span>' : '' ?></td>
                <td><?= e($row['category']) ?></td>
                <td><?= rupiah((int) $row['price']) ?></td>
                <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <input type="hidden" name="action" value="toggle"><button class="toggle" role="switch" aria-checked="<?= $row['available'] ? 'true' : 'false' ?>" aria-label="Ketersediaan <?= e($row['name']) ?>"><span></span><?= $row['available'] ? 'Tersedia' : 'Habis' ?></button></form></td>
                <td class="ops">
                    <a href="<?= url('admin/menu.php?edit=' . (int) $row['id']) ?>">Edit</a>
                    <form method="post" data-confirm="Hapus menu &quot;<?= e($row['name']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button name="action" value="delete" class="link danger">Hapus</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$items): ?><tr><td colspan="6">Belum ada menu.</td></tr><?php endif ?>
        </tbody>
    </table></div>

    <?php
    $categories = all_categories();
    $counts = array_count_values(array_map('strval', array_column($items, 'category')));
    ?>
    <section class="card" id="kategori">
        <h2>Kategori</h2>
        <form method="post" class="toolbar">
            <?= csrf_field() ?>
            <input name="new_category" required maxlength="40" placeholder="Nama kategori baru, misal Non-Coffee" aria-label="Nama kategori baru">
            <button class="btn" name="action" value="add_category">Tambah kategori</button>
        </form>

        <?php if ($categories): ?>
        <p class="hint">Ubah nama atau urutan (angka kecil tampil duluan), lalu simpan. Hanya kategori kosong yang bisa dihapus.</p>
        <form method="post" data-guard>
            <?= csrf_field() ?>
            <?php foreach ($categories as $n => $cat): $total = $counts[$cat] ?? 0; ?>
                <div class="catrow">
                    <input type="hidden" name="cat_old[<?= $n ?>]" value="<?= e($cat) ?>">
                    <input name="cat_new[<?= $n ?>]" value="<?= e($cat) ?>" required maxlength="40" aria-label="Nama kategori <?= e($cat) ?>">
                    <input type="number" name="cat_pos[<?= $n ?>]" value="<?= $n + 1 ?>" aria-label="Urutan kategori <?= e($cat) ?>">
                    <?php if ($total): ?>
                        <span class="count"><?= $total ?> menu</span>
                    <?php else: ?>
                        <button class="link danger" form="del-cat-<?= $n ?>">Hapus</button>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
            <button class="btn plain" name="action" value="categories">Simpan kategori</button>
        </form>
        <?php foreach ($categories as $n => $cat): if (!empty($counts[$cat])) continue; ?>
            <form method="post" id="del-cat-<?= $n ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete_category"><input type="hidden" name="name" value="<?= e($cat) ?>"></form>
        <?php endforeach ?>
        <?php endif ?>
    </section>
    <?php
endif;
admin_end();
