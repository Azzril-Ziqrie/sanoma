<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

const DEFAULT_QUESTIONS = [
    'Kapan pertama kali tertarik dengan dunia kopi atau matcha?',
    'Bagaimana rasanya satu hari di balik bar Sanōma?',
    'Minuman apa yang wajib dicoba pengunjung baru, dan kenapa?',
    'Apa momen paling berkesan dengan pelanggan?',
];

$edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
$row = ['id' => 0, 'slug' => '', 'name' => '', 'role' => 'Barista', 'title' => '', 'intro' => '', 'quote' => '', 'favorite' => '', 'photo' => null, 'published' => 0, 'date' => date('Y-m-d'),
    'qa' => json_encode(array_map(fn($q) => ['q' => $q, 'a' => ''], DEFAULT_QUESTIONS))];
if ($edit !== '' && $edit !== 'new') {
    $row = q('SELECT * FROM interviews WHERE id = ?', [(int) $edit])->fetch();
    if (!$row) { flash('Wawancara tidak ditemukan.', 'err'); redirect('admin/wawancara.php'); }
}
$pairs = qa_list($row['qa']);

$error = '';
if (is_post()) {
    csrf_check();

    if (post('action') === 'delete') {
        $old = q('SELECT * FROM interviews WHERE id = ?', [(int) post('id')])->fetch();
        if ($old) {
            q('DELETE FROM interviews WHERE id = ?', [$old['id']]);
            delete_upload($old['photo']);
            flash('Wawancara "' . $old['title'] . '" dihapus.');
        }
        redirect('admin/wawancara.php');
    }

    foreach (['name', 'role', 'title', 'intro', 'quote', 'favorite', 'date'] as $k) $row[$k] = post($k);
    $row['published'] = post('action') === 'publish' ? 1 : 0;

    $questions = (array) ($_POST['q'] ?? []);
    $answers = (array) ($_POST['a'] ?? []);
    $pairs = [];
    foreach ($questions as $n => $question) {
        $question = is_string($question) ? trim($question) : '';
        $answer = is_string($answers[$n] ?? null) ? trim($answers[$n]) : '';
        if ($question !== '' || $answer !== '') $pairs[] = ['q' => $question, 'a' => $answer];
    }
    $answered = array_filter($pairs, fn($p) => $p['q'] !== '' && $p['a'] !== '');

    if ($row['name'] === '' || $row['title'] === '') {
        $error = 'Nama barista dan judul wajib diisi.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date'])) {
        $error = 'Tanggal tidak valid.';
    } elseif ($row['published'] && !$answered) {
        $error = 'Untuk menerbitkan, isi minimal satu pertanyaan beserta jawabannya.';
    } else {
        try {
            [$photo, $old] = photo_change('photo', $row['photo']);
            // When publishing, questions without an answer are left out.
            $save = $row['published'] ? array_values($answered) : $pairs;
            $slug = $row['slug'] ?: unique_slug(slugify($row['title']));
            $data = [$slug, $row['name'], $row['role'], $row['title'], $row['intro'], $row['quote'], $row['favorite'], json_encode($save, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $photo, $row['published'], $row['date']];
            if ($row['id']) {
                q('UPDATE interviews SET slug=?, name=?, role=?, title=?, intro=?, quote=?, favorite=?, qa=?, photo=?, published=?, date=? WHERE id=?', [...$data, $row['id']]);
            } else {
                q('INSERT INTO interviews (slug, name, role, title, intro, quote, favorite, qa, photo, published, date) VALUES (?,?,?,?,?,?,?,?,?,?,?)', $data);
            }
            delete_upload($old);
            flash($row['published'] ? 'Wawancara diterbitkan.' : 'Draf disimpan.');
            redirect('admin/wawancara.php');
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
        <textarea name="a[]" rows="4" placeholder="Jawaban barista" aria-label="Jawaban"><?= e($a) ?></textarea>
        <button type="button" class="link danger" data-remove>Hapus pertanyaan</button>
    </div>
    <?php
}

if ($edit !== ''):
    admin_start($row['id'] ? 'Edit wawancara' : 'Wawancara baru', 'wawancara');
    show_error($error);
    ?>
    <form method="post" enctype="multipart/form-data" class="card" data-guard>
        <?= csrf_field() ?>
        <div class="cols">
            <div class="field"><label for="name">Nama barista</label><input id="name" name="name" required value="<?= e($row['name']) ?>"></div>
            <div class="field"><label for="role">Posisi</label><input id="role" name="role" value="<?= e($row['role']) ?>"></div>
            <div class="field"><label for="date">Tanggal</label><input type="date" id="date" name="date" required value="<?= e($row['date']) ?>"></div>
        </div>
        <div class="field"><label for="title">Judul artikel</label><input id="title" name="title" required value="<?= e($row['title']) ?>"></div>
        <div class="field"><label for="intro">Pengantar</label><textarea id="intro" name="intro" rows="3"><?= e($row['intro']) ?></textarea></div>
        <div class="field"><label for="quote">Kutipan utama</label><input id="quote" name="quote" value="<?= e($row['quote']) ?>"></div>
        <div class="field"><label for="favorite">Minuman favorit barista</label><input id="favorite" name="favorite" value="<?= e($row['favorite']) ?>"></div>
        <?php photo_field('photo', 'Foto barista', $row['photo']) ?>

        <h2>Tanya jawab</h2>
        <div id="qa-list"><?php foreach ($pairs ?: [['q' => '', 'a' => '']] as $p) qa_row($p['q'] ?? '', $p['a'] ?? '') ?></div>
        <template id="qa-template"><?php qa_row() ?></template>
        <p><button type="button" class="btn plain" id="qa-add">+ Tambah pertanyaan</button></p>

        <p class="actions">
            <button class="btn" name="action" value="publish">Terbitkan</button>
            <button class="btn plain" name="action" value="draft">Simpan sebagai draf</button>
            <a class="link" href="<?= url('admin/wawancara.php') ?>">Batal</a>
        </p>
    </form>
    <?php
else:
    $list = q('SELECT * FROM interviews ORDER BY date DESC, id DESC')->fetchAll();
    admin_start('Wawancara Barista', 'wawancara');
    ?>
    <p class="actions"><a class="btn" href="<?= url('admin/wawancara.php?edit=new') ?>">Tulis wawancara</a></p>
    <div class="table"><table>
        <thead><tr><th>Foto</th><th>Judul</th><th>Barista</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($list as $i): ?>
            <tr>
                <td><?php if ($i['photo']): ?><img class="mini" src="<?= e(photo_url($i['photo'])) ?>" alt=""><?php else: ?><span class="mini"></span><?php endif ?></td>
                <td><?= e($i['title']) ?></td>
                <td><?= e($i['name']) ?></td>
                <td><?= e(tanggal($i['date'])) ?></td>
                <td><span class="badge <?= $i['published'] ? 'on' : 'off' ?>"><?= $i['published'] ? 'terbit' : 'draf' ?></span></td>
                <td class="ops">
                    <a href="<?= url('wawancara.php?slug=' . rawurlencode($i['slug'])) ?>" target="_blank">Lihat</a>
                    <a href="<?= url('admin/wawancara.php?edit=' . (int) $i['id']) ?>">Edit</a>
                    <form method="post" data-confirm="Hapus wawancara &quot;<?= e($i['title']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $i['id'] ?>"><button name="action" value="delete" class="link danger">Hapus</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$list): ?><tr><td colspan="6">Belum ada wawancara.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <?php
endif;
admin_end();
