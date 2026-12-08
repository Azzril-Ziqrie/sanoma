<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
$row = ['id' => 0, 'slug' => '', 'name' => '', 'title' => '', 'intro' => '', 'body' => '', 'quote' => '', 'qa' => '[]', 'photo' => null, 'published' => 0, 'date' => date('Y-m-d')];
if ($edit !== '' && $edit !== 'new') {
    $row = q('SELECT * FROM posts WHERE id = ?', [(int) $edit])->fetch();
    if (!$row) { flash('Tulisan tidak ditemukan.', 'err'); redirect('admin/blog.php'); }
}
$pairs = qa_list($row['qa']);

$error = '';
if (is_post()) {
    csrf_check();

    if (post('action') === 'delete') {
        $old = q('SELECT * FROM posts WHERE id = ?', [(int) post('id')])->fetch();
        if ($old) {
            q('DELETE FROM posts WHERE id = ?', [$old['id']]);
            delete_upload($old['photo']);
            flash('Tulisan "' . $old['title'] . '" dihapus.');
        }
        redirect('admin/blog.php');
    }

    foreach (['name', 'title', 'intro', 'body', 'quote', 'date'] as $k) $row[$k] = post($k);
    $row['published'] = post('action') === 'publish' ? 1 : 0;

    $answers = (array) ($_POST['a'] ?? []);
    $pairs = [];
    foreach ((array) ($_POST['q'] ?? []) as $n => $question) {
        $question = is_string($question) ? trim($question) : '';
        $answer = is_string($answers[$n] ?? null) ? trim($answers[$n]) : '';
        if ($question !== '' || $answer !== '') $pairs[] = ['q' => $question, 'a' => $answer];
    }
    $answered = array_filter($pairs, fn($p) => $p['q'] !== '' && $p['a'] !== '');

    if ($row['title'] === '') {
        $error = 'Isi judul tulisan.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date'])) {
        $error = 'Pilih tanggal yang valid.';
    } elseif ($row['published'] && $row['body'] === '' && !$answered) {
        $error = 'Untuk menerbitkan, tulis isi blog atau isi minimal satu tanya jawab.';
    } else {
        try {
            [$photo, $old] = photo_change('photo', $row['photo']);
            // When publishing, questions without an answer are left out.
            $save = $row['published'] ? array_values($answered) : $pairs;
            $slug = $row['slug'] ?: unique_slug(slugify($row['title']));
            $data = [$slug, $row['name'], $row['title'], $row['intro'], $row['body'], $row['quote'], json_encode($save, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $photo, $row['published'], $row['date']];
            if ($row['id']) {
                q('UPDATE posts SET slug=?, name=?, title=?, intro=?, body=?, quote=?, qa=?, photo=?, published=?, date=? WHERE id=?', [...$data, $row['id']]);
            } else {
                q('INSERT INTO posts (slug, name, title, intro, body, quote, qa, photo, published, date) VALUES (?,?,?,?,?,?,?,?,?,?)', $data);
            }
            delete_upload($old);
            flash($row['published'] ? 'Tulisan diterbitkan.' : 'Draf disimpan.');
            redirect('admin/blog.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

function qa_row(string $q = '', string $a = ''): void
{
    ?>
    <div class="qa">
        <input name="q[]" value="<?= e($q) ?>" placeholder="Pertanyaan" aria-label="Pertanyaan">
        <textarea name="a[]" rows="4" placeholder="Jawaban" aria-label="Jawaban"><?= e($a) ?></textarea>
        <button type="button" class="link danger" data-remove>Hapus pertanyaan</button>
    </div>
    <?php
}

if ($edit !== ''):
    admin_start($row['id'] ? 'Edit tulisan' : 'Tulisan baru', 'blog');
    show_error($error);
    ?>
    <form method="post" enctype="multipart/form-data" class="card" data-guard>
        <?= csrf_field() ?>
        <?php text_field('title', 'Judul', $row['title'], 'required') ?>
        <div class="cols">
            <?php text_field('name', 'Penulis (boleh kosong)', $row['name']) ?>
            <?php text_field('date', 'Tanggal', $row['date'], 'type="date" required') ?>
        </div>
        <div class="field"><label for="intro">Ringkasan</label><textarea id="intro" name="intro" rows="2"><?= e($row['intro']) ?></textarea></div>
        <?php photo_field('photo', 'Foto sampul', $row['photo']) ?>
        <div class="field"><label for="body">Isi tulisan</label><textarea id="body" name="body" rows="14"><?= e($row['body']) ?></textarea>
            <small>Baris kosong memulai paragraf baru. Awali baris dengan ## untuk subjudul.</small></div>
        <?php text_field('quote', 'Kutipan sorotan (boleh kosong)', $row['quote']) ?>

        <h2>Tanya jawab (opsional)</h2>
        <p class="hint">Untuk tulisan berbentuk wawancara.</p>
        <div id="qa-list"><?php foreach ($pairs as $p) qa_row($p['q'] ?? '', $p['a'] ?? '') ?></div>
        <template id="qa-template"><?php qa_row() ?></template>
        <p><button type="button" class="btn plain" id="qa-add">Tambah pertanyaan</button></p>

        <p class="actions">
            <button class="btn" name="action" value="publish">Terbitkan</button>
            <button class="btn plain" name="action" value="draft">Simpan sebagai draf</button>
            <a class="link" href="<?= url('admin/blog.php') ?>">Batal</a>
        </p>
    </form>
    <?php
else:
    $list = q('SELECT * FROM posts ORDER BY date DESC, id DESC')->fetchAll();
    admin_start('Blogs', 'blog');
    ?>
    <p class="actions"><a class="btn" href="<?= url('admin/blog.php?edit=new') ?>">Tulis blog</a></p>
    <div class="table"><table>
        <thead><tr><th>Foto</th><th>Judul</th><th>Penulis</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($list as $post): ?>
            <tr>
                <td><?php if ($post['photo']): ?><img class="mini" src="<?= e(photo_url($post['photo'])) ?>" alt=""><?php else: ?><span class="mini"></span><?php endif ?></td>
                <td><?= e($post['title']) ?></td>
                <td><?= e($post['name'] ?: '—') ?></td>
                <td><?= e(tanggal($post['date'])) ?></td>
                <td><span class="badge <?= $post['published'] ? 'on' : 'off' ?>"><?= $post['published'] ? 'Terbit' : 'Draf' ?></span></td>
                <td class="ops">
                    <a href="<?= url('blog.php?slug=' . rawurlencode($post['slug'])) ?>" target="_blank">Lihat</a>
                    <a href="<?= url('admin/blog.php?edit=' . (int) $post['id']) ?>">Edit</a>
                    <form method="post" data-confirm="Hapus tulisan &quot;<?= e($post['title']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $post['id'] ?>"><button name="action" value="delete" class="link danger">Hapus</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$list): ?><tr><td colspan="6">Belum ada tulisan.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <?php
endif;
admin_end();
