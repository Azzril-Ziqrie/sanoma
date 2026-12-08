<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
$row = ['id' => 0, 'title' => '', 'subtitle' => '', 'url' => '', 'children' => '', 'active' => 1,
    'sort' => (int) q('SELECT COALESCE(MAX(sort), 0) + 1 FROM links')->fetchColumn()];
if ($edit !== '' && $edit !== 'new') {
    $row = q('SELECT * FROM links WHERE id = ?', [(int) $edit])->fetch();
    if (!$row) { flash('Link not found.', 'err'); redirect('admin/links.php'); }
}
$page = ['links_title' => setting('links_title'), 'links_photo' => setting('links_photo')];

$error = '';
if (is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'delete' || $action === 'toggle') {
        $old = q('SELECT * FROM links WHERE id = ?', [(int) post('id')])->fetch();
        if ($old && $action === 'delete') {
            q('DELETE FROM links WHERE id = ?', [$old['id']]);
            flash('Link "' . $old['title'] . '" deleted.');
        } elseif ($old) {
            q('UPDATE links SET active = 1 - active WHERE id = ?', [$old['id']]);
            flash('Status of "' . $old['title'] . '" updated.');
        }
        redirect('admin/links.php');
    }

    if ($action === 'page') {
        $page['links_title'] = post('links_title');
        try {
            [$photo, $old] = photo_change('links_photo', $page['links_photo'] ?: null);
            save_setting('links_title', $page['links_title']);
            save_setting('links_photo', (string) $photo);
            delete_upload($old);
            flash('Link page saved.');
            redirect('admin/links.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    } else {
        foreach (['title', 'subtitle', 'url'] as $k) $row[$k] = post($k);
        $row['children'] = str_replace("\r\n", "\n", post('children'));
        $row['sort'] = (int) post('sort');
        $row['active'] = empty($_POST['active']) ? 0 : 1;
        $children = sub_links($row['children']);

        if ($row['title'] === '') {
            $error = 'Enter a link title.';
        } elseif ($children === null) {
            $error = 'Write each sub-link as: Name | address. Example: Email | mailto:hello@example.com';
        } elseif ($row['url'] !== '' && link_address($row['url']) === '') {
            $error = 'That address is not recognised. Examples: https://wa.me/62812…, instagram.com/name, or menu.php';
        } elseif ($row['url'] === '' && !$children) {
            $error = 'Enter an address, or add at least one sub-link.';
        } else {
            $data = [$row['title'], $row['subtitle'], link_address($row['url']), $row['children'], $row['active'], $row['sort']];
            if ($row['id']) {
                q('UPDATE links SET title=?, subtitle=?, url=?, children=?, active=?, sort=? WHERE id=?', [...$data, $row['id']]);
            } else {
                q('INSERT INTO links (title, subtitle, url, children, active, sort) VALUES (?,?,?,?,?,?)', $data);
            }
            flash('Link "' . $row['title'] . '" saved.');
            redirect('admin/links.php');
        }
    }
}

if ($edit !== ''):
    admin_start($row['id'] ? 'Edit link' : 'Add link', 'links');
    show_error($error);
    ?>
    <form method="post" class="card" data-guard>
        <?= csrf_field() ?>
        <?php text_field('title', 'Title', $row['title'], 'required maxlength="60"') ?>
        <?php text_field('subtitle', 'Subtitle (optional)', $row['subtitle'], 'maxlength="120"') ?>
        <?php text_field('url', 'Address', $row['url'], 'placeholder="https://… , instagram.com/name, or menu.php" autocapitalize="none" spellcheck="false"') ?>
        <div class="field"><label for="children">Sub-links (optional)</label>
            <textarea id="children" name="children" rows="4" placeholder="Email | mailto:hello@example.com" spellcheck="false"><?= e($row['children']) ?></textarea>
            <small>One per line: Name | address. With sub-links, this link expands with a + sign.</small></div>
        <?php text_field('sort', 'Order (lower numbers show first)', (string) $row['sort'], 'type="number"') ?>
        <?php switch_field('active', 'Show', (bool) $row['active']) ?>
        <p class="actions"><button class="btn">Save link</button> <a class="btn plain" href="<?= url('admin/links.php') ?>">Cancel</a></p>
    </form>
    <?php
else:
    $list = q('SELECT * FROM links ORDER BY sort, id')->fetchAll();
    admin_start('Bio links', 'links');
    show_error($error);
    ?>
    <p class="hint">A page for your Instagram or TikTok bio. <a href="<?= url('links.php') ?>" target="_blank">Open link page ↗</a></p>
    <p class="actions"><a class="btn" href="<?= url('admin/links.php?edit=new') ?>">Add link</a></p>
    <div class="table"><table>
        <thead><tr><th>Order</th><th>Title</th><th>Address</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($list as $link): $total = count(sub_links($link['children']) ?? []); ?>
            <tr>
                <td><?= (int) $link['sort'] ?></td>
                <td><?= e($link['title']) ?></td>
                <td><?= e($total ? "$total sub-link" : $link['url']) ?></td>
                <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $link['id'] ?>">
                    <input type="hidden" name="action" value="toggle"><button class="toggle" role="switch" aria-checked="<?= $link['active'] ? 'true' : 'false' ?>" aria-label="Show <?= e($link['title']) ?>"><span></span><?= $link['active'] ? 'Shown' : 'Hidden' ?></button></form></td>
                <td class="ops">
                    <a href="<?= url('admin/links.php?edit=' . (int) $link['id']) ?>">Edit</a>
                    <form method="post" data-confirm="Delete link &quot;<?= e($link['title']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $link['id'] ?>"><button name="action" value="delete" class="link danger">Delete</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$list): ?><tr><td colspan="5">No links yet.</td></tr><?php endif ?>
        </tbody>
    </table></div>

    <form method="post" enctype="multipart/form-data" class="card" data-guard>
        <?= csrf_field() ?>
        <h2>Page appearance</h2>
        <?php text_field('links_title', 'Heading (optional)', $page['links_title'], 'maxlength="60"') ?>
        <?php photo_field('links_photo', 'Photo', $page['links_photo'] ?: null) ?>
        <button class="btn" name="action" value="page">Save appearance</button>
    </form>
    <?php
endif;
admin_end();
