<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
$row = ['id' => 0, 'slug' => '', 'name' => '', 'title' => '', 'intro' => '', 'body' => '', 'quote' => '', 'qa' => '[]', 'photo' => null, 'published' => 0, 'date' => date('Y-m-d')];
if ($edit !== '' && $edit !== 'new') {
    $row = q('SELECT * FROM posts WHERE id = ?', [(int) $edit])->fetch();
    if (!$row) { flash('Post not found.', 'err'); redirect('admin/blog.php'); }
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
            flash('Post "' . $old['title'] . '" deleted.');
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
        $error = 'Enter a title.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date'])) {
        $error = 'Choose a valid date.';
    } elseif ($row['published'] && $row['body'] === '' && !$answered) {
        $error = 'To publish, write the post or answer at least one question.';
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
            flash($row['published'] ? 'Post published.' : 'Draft saved.');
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
        <input name="q[]" value="<?= e($q) ?>" placeholder="Question" aria-label="Question">
        <textarea name="a[]" rows="4" placeholder="Answer" aria-label="Answer"><?= e($a) ?></textarea>
        <button type="button" class="link danger" data-remove>Delete question</button>
    </div>
    <?php
}

if ($edit !== ''):
    admin_start($row['id'] ? 'Edit post' : 'New post', 'blog');
    show_error($error);
    ?>
    <form method="post" enctype="multipart/form-data" class="card" data-guard>
        <?= csrf_field() ?>
        <?php text_field('title', 'Title', $row['title'], 'required') ?>
        <div class="cols">
            <?php text_field('name', 'Author (optional)', $row['name']) ?>
            <?php text_field('date', 'Date', $row['date'], 'type="date" required') ?>
        </div>
        <div class="field"><label for="intro">Summary</label><textarea id="intro" name="intro" rows="2"><?= e($row['intro']) ?></textarea></div>
        <?php photo_field('photo', 'Cover photo', $row['photo']) ?>
        <div class="field"><label for="body">Body</label><textarea id="body" name="body" rows="14"><?= e($row['body']) ?></textarea>
            <small>A blank line starts a new paragraph. Start a line with ## for a subheading.</small></div>
        <?php text_field('quote', 'Pull quote (optional)', $row['quote']) ?>

        <h2>Questions and answers (optional)</h2>
        <p class="hint">For interview-style posts.</p>
        <div id="qa-list"><?php foreach ($pairs as $p) qa_row($p['q'] ?? '', $p['a'] ?? '') ?></div>
        <template id="qa-template"><?php qa_row() ?></template>
        <p><button type="button" class="btn plain" id="qa-add">Add question</button></p>

        <p class="actions">
            <button class="btn" name="action" value="publish">Publish</button>
            <button class="btn plain" name="action" value="draft">Save draft</button>
            <a class="link" href="<?= url('admin/blog.php') ?>">Cancel</a>
        </p>
    </form>
    <?php
else:
    $list = q('SELECT * FROM posts ORDER BY date DESC, id DESC')->fetchAll();
    admin_start('Journal', 'blog');
    ?>
    <p class="actions"><a class="btn" href="<?= url('admin/blog.php?edit=new') ?>">Write post</a></p>
    <div class="table"><table>
        <thead><tr><th>Photo</th><th>Title</th><th>Author</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($list as $post): ?>
            <tr>
                <td><?php if ($post['photo']): ?><img class="mini" src="<?= e(photo_url($post['photo'])) ?>" alt=""><?php else: ?><span class="mini"></span><?php endif ?></td>
                <td><?= e($post['title']) ?></td>
                <td><?= e($post['name'] ?: '—') ?></td>
                <td><?= e(format_date($post['date'])) ?></td>
                <td><span class="badge <?= $post['published'] ? 'on' : 'off' ?>"><?= $post['published'] ? 'Published' : 'Draft' ?></span></td>
                <td class="ops">
                    <a href="<?= url('post.php?slug=' . rawurlencode($post['slug'])) ?>" target="_blank">View</a>
                    <a href="<?= url('admin/blog.php?edit=' . (int) $post['id']) ?>">Edit</a>
                    <form method="post" data-confirm="Delete post &quot;<?= e($post['title']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $post['id'] ?>"><button name="action" value="delete" class="link danger">Delete</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$list): ?><tr><td colspan="6">No posts yet.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <?php
endif;
admin_end();
