<?php
// One editor for the Slides, Store, Press and Events lists.
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

// field => [label, input type]
$types = [
    'slides' => ['Slides', 'slide', ['title' => ['Caption (optional)', 'text'], 'url' => ['Link (optional)', 'url'], 'sort' => ['Order (lower shows first)', 'number']]],
    'products' => ['Store', 'product', ['title' => ['Name', 'text'], 'price' => ['Price (Rp)', 'number'], 'description' => ['Description', 'textarea']]],
    'press' => ['Press', 'article', ['title' => ['Headline', 'text'], 'outlet' => ['Publication', 'text'], 'url' => ['Article link', 'url'], 'date' => ['Date', 'date']]],
    'events' => ['Events', 'event', ['title' => ['Name', 'text'], 'date' => ['Date', 'date'], 'time' => ['Time (optional)', 'time'], 'description' => ['Description', 'textarea']]],
];
$type = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : 'products';
[$heading, $noun, $fields] = $types[$type];
$here = "admin/content.php?type=$type";
$nav = "content.php?type=$type";

$edit = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';
$row = ['id' => 0, 'photo' => null, 'active' => 1] + array_fill_keys(array_keys($fields), '');
if ($edit !== '' && $edit !== 'new') {
    $row = q("SELECT * FROM $type WHERE id = ?", [(int) $edit])->fetch();
    if (!$row) { flash('Not found.', 'err'); redirect($here); }
}

$error = '';
if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        $old = q("SELECT * FROM $type WHERE id = ?", [(int) post('id')])->fetch();
        if ($old) {
            q("DELETE FROM $type WHERE id = ?", [$old['id']]);
            delete_upload($old['photo']);
            flash('"' . $old['title'] . '" deleted.');
        }
        redirect($here);
    }
    foreach (array_keys($fields) as $k) $row[$k] = post($k);
    $row['active'] = empty($_POST['active']) ? 0 : 1;

    if ($type === 'slides') $row['sort'] = (int) $row['sort'];
    if ($type !== 'slides' && $row['title'] === '') {
        $error = 'Enter a ' . strtolower($fields['title'][0]) . '.';
    } elseif ($type === 'slides' && (!empty($_POST['remove_photo']) || !$row['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $error = 'Choose a photo for the slide.';
    } elseif (isset($fields['date']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date'])) {
        $error = 'Choose a date.';
    } elseif (isset($fields['price']) && !ctype_digit((string) $row['price'])) {
        $error = 'Enter the price as digits only, for example 150000.';
    } elseif (isset($fields['url']) && $row['url'] !== '' && !safe_link($row['url'])) {
        $error = 'The link must start with http:// or https://';
    } else {
        try {
            [$photo, $old] = photo_change('photo', $row['photo']);
            $columns = [...array_keys($fields), 'photo', 'active'];
            $data = [...array_map(fn($k) => $row[$k], array_keys($fields)), $photo, $row['active']];
            if ($row['id']) {
                q("UPDATE $type SET " . implode(' = ?, ', $columns) . ' = ? WHERE id = ?', [...$data, $row['id']]);
            } else {
                q("INSERT INTO $type (" . implode(', ', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')', $data);
            }
            delete_upload($old);
            flash('"' . $row['title'] . '" saved.');
            redirect($here);
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

if ($edit !== ''):
    admin_start(($row['id'] ? 'Edit ' : 'Add ') . $noun, $nav);
    show_error($error);
    ?>
    <form method="post" enctype="multipart/form-data" class="card" data-guard>
        <?= csrf_field() ?>
        <?php foreach ($fields as $k => [$label, $input]): ?>
            <?php if ($input === 'textarea'): ?>
                <div class="field"><label for="<?= $k ?>"><?= $label ?></label><textarea id="<?= $k ?>" name="<?= $k ?>" rows="4"><?= e($row[$k]) ?></textarea></div>
            <?php else: text_field($k, $label, (string) $row[$k], "type=\"$input\"" . (in_array($k, $type === 'slides' ? [] : ['title', 'date', 'price'], true) ? ' required' : '')); endif ?>
        <?php endforeach ?>
        <?php photo_field('photo', 'Photo', $row['photo']) ?>
        <?php switch_field('active', 'Show on the website', (bool) $row['active']) ?>
        <p class="actions"><button class="btn">Save <?= $noun ?></button> <a class="btn plain" href="<?= url($here) ?>">Cancel</a></p>
    </form>
    <?php
else:
    $list = q("SELECT * FROM $type ORDER BY " . ($type === 'slides' ? 'sort, id' : (isset($fields['date']) ? 'date DESC, id DESC' : 'id DESC')))->fetchAll();
    admin_start($heading, $nav);
    ?>
    <p class="actions"><a class="btn" href="<?= url("$here&edit=new") ?>">Add <?= $noun ?></a></p>
    <div class="table"><table>
        <thead><tr><th>Photo</th><th><?= $fields['title'][0] ?></th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($list as $item): ?>
            <tr>
                <td><?php if ($item['photo']): ?><img class="mini" src="<?= e(photo_url($item['photo'])) ?>" alt=""><?php else: ?><span class="mini"></span><?php endif ?></td>
                <td><?= e($item['title'] ?: '—') ?></td>
                <td><span class="badge <?= $item['active'] ? 'on' : 'off' ?>"><?= $item['active'] ? 'Shown' : 'Hidden' ?></span></td>
                <td class="ops">
                    <a href="<?= url("$here&edit=" . (int) $item['id']) ?>">Edit</a>
                    <form method="post" data-confirm="Delete &quot;<?= e($item['title']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button name="action" value="delete" class="link danger">Delete</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$list): ?><tr><td colspan="4">Nothing here yet.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <?php
endif;
admin_end();
