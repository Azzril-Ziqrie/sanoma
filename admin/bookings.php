<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

if (is_post()) {
    csrf_check();
    $id = (int) post('id');
    if (post('action') === 'delete') {
        q('DELETE FROM bookings WHERE id = ?', [$id]);
        flash('Booking deleted.');
    } else {
        q('UPDATE bookings SET confirmed = 1 - confirmed WHERE id = ?', [$id]);
        flash('Booking updated.');
    }
    redirect('admin/bookings.php');
}

$list = q('SELECT * FROM bookings ORDER BY date DESC, time DESC')->fetchAll();
admin_start('Bookings', 'bookings');
?>
<p class="hint">Contact the guest first, then mark the booking as confirmed. Nothing is sent automatically.</p>
<div class="table"><table>
    <thead><tr><th>Date</th><th>Name</th><th>Phone</th><th>Guests</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($list as $b): ?>
        <tr>
            <td><?= e(format_date($b['date']) . ' ' . $b['time']) ?></td>
            <td><?= e($b['name']) ?></td>
            <td><?= e($b['phone']) ?></td>
            <td><?= (int) $b['guests'] ?></td>
            <td><?= e($b['notes'] ?: '—') ?></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="toggle">
                <button class="toggle" role="switch" aria-checked="<?= $b['confirmed'] ? 'true' : 'false' ?>" aria-label="Confirmed: <?= e($b['name']) ?>"><span></span><?= $b['confirmed'] ? 'Confirmed' : 'New' ?></button></form></td>
            <td class="ops"><form method="post" data-confirm="Delete the booking from &quot;<?= e($b['name']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><button name="action" value="delete" class="link danger">Delete</button></form></td>
        </tr>
    <?php endforeach ?>
    <?php if (!$list): ?><tr><td colspan="7">No booking requests yet.</td></tr><?php endif ?>
    </tbody>
</table></div>
<?php admin_end();
