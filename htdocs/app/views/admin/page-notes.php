<?php
defined('YD') || exit;
$notes = Db::all('SELECT * FROM {notes} ORDER BY id DESC LIMIT 200');
$enabled = !empty($settings['notes']['enabled']);
?>
<section class="card card--row">
  <form method="post" class="row">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="notes.toggle">
    <input type="hidden" name="enabled" value="<?= $enabled ? '0' : '1' ?>">
    <span><?= $enabled ? '💌 Visitors can leave notes.' : '🙈 The note form is hidden.' ?></span>
    <button class="btn btn--soft btn--sm" type="submit"><?= $enabled ? 'Hide the form' : 'Show the form' ?></button>
  </form>
<?php if ($unread > 0): ?>
  <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="notes.readall"><button class="btn btn--ghost btn--sm" type="submit"><?= F::icon('check') ?> Mark all as read</button></form>
<?php endif; ?>
</section>
<?php if (!$notes): ?>
<section class="card empty-state"><p class="empty__big" aria-hidden="true">💌</p><h2>No notes yet</h2><p class="muted">When visitors leave a little note, it lands here.</p></section>
<?php endif; ?>
<ul class="notes">
<?php foreach ($notes as $n): ?>
  <li class="note<?= (int) $n['is_read'] ? '' : ' is-new' ?>">
    <div class="note__head">
      <b><?= e($n['name'] !== '' ? $n['name'] : 'Someone lovely') ?></b>
      <?php if ($n['contact'] !== ''): ?><span class="note__contact"><?= e($n['contact']) ?></span><?php endif; ?>
      <time><?= e(date('j M Y, H:i', (int) $n['created_at'])) ?> · <?= e(time_ago((int) $n['created_at'])) ?></time>
    </div>
    <p class="note__msg"><?= nl2br(e($n['message'])) ?></p>
    <div class="row row--end">
      <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="note.read"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><input type="hidden" name="read" value="<?= (int) $n['is_read'] ? '0' : '1' ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= (int) $n['is_read'] ? 'Mark unread' : 'Mark read' ?></button></form>
      <form method="post" data-confirm="Delete this note?"><?= Auth::csrfField() ?><input type="hidden" name="action" value="note.delete"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="btn btn--danger btn--sm" type="submit"><?= F::icon('trash') ?></button></form>
    </div>
  </li>
<?php endforeach; ?>
</ul>
