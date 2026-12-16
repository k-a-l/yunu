<?php
defined('YD') || exit;
$notes = Db::all('SELECT * FROM {notes} ORDER BY id DESC LIMIT 200');
$replies = [];
if ($notes) {
    $ids = implode(',', array_map(static fn ($n) => (int) $n['id'], $notes));
    foreach (Db::all("SELECT * FROM {note_replies} WHERE note_id IN ($ids) ORDER BY id ASC") as $r) {
        $replies[(int) $r['note_id']][] = $r;
    }
}
$enabled = !empty($settings['notes']['enabled']);
$mailReady = Mailer::configured();
$sender = Mailer::senderLine();
$answersTo = (string) ($user['email'] ?? '');
$drafts = (array) ($_SESSION['reply_draft'] ?? []);
$subject = Admin::replySubject($site);
$withEmail = count(array_filter($notes, static fn ($n) => ($n['email'] ?? '') !== ''));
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
<?php if ($notes && !$mailReady && $withEmail > 0): ?>
<p class="alert alert--info"><?= F::icon('mail') ?> <span><?= $withEmail ?> note<?= $withEmail === 1 ? '' : 's' ?> came with an email address. <a href="?p=email">Set up Email</a> to answer them right here.</span></p>
<?php endif; ?>
<?php if (!$notes): ?>
<section class="card empty-state"><p class="empty__big" aria-hidden="true">💌</p><h2>No notes yet</h2><p class="muted">When visitors leave a little note, it lands here. If they add their email, you can answer them from here too.</p></section>
<?php endif; ?>
<ul class="notes">
<?php foreach ($notes as $n): $id = (int) $n['id']; $email = (string) ($n['email'] ?? ''); $draft = is_array($drafts[$id] ?? null) ? $drafts[$id] : null; F::$scope = 'n' . $id; ?>
  <li class="note<?= (int) $n['is_read'] ? '' : ' is-new' ?>" id="note-<?= $id ?>">
    <div class="note__head">
      <b><?= e($n['name'] !== '' ? $n['name'] : 'Someone lovely') ?></b>
      <?php if ($email !== ''): ?><span class="note__email"><?= F::icon('mail') ?> <?= e($email) ?></span><?php endif; ?>
      <?php if ($n['contact'] !== '' && strtolower($n['contact']) !== $email): ?><span class="note__contact"><?= e($n['contact']) ?></span><?php endif; ?>
      <?php if ((int) ($n['replied_at'] ?? 0) > 0): ?><em class="pill pill--ok">replied</em><?php endif; ?>
      <time datetime="<?= e(date('c', (int) $n['created_at'])) ?>"><?= e(date('j M Y, H:i', (int) $n['created_at'])) ?> · <?= e(time_ago((int) $n['created_at'])) ?></time>
    </div>
    <p class="note__msg"><?= e($n['message']) ?></p>
<?php if (!empty($replies[$id])): ?>
    <ul class="note__replies" aria-label="Your replies">
<?php foreach ($replies[$id] as $r): ?>
      <li><span class="note__replied"><?= F::icon('send') ?> You replied · <time datetime="<?= e(date('c', (int) $r['created_at'])) ?>"><?= e(date('j M Y, H:i', (int) $r['created_at'])) ?></time></span><p><?= e($r['body']) ?></p></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($email !== ''): ?>
    <details class="reply"<?= $draft !== null ? ' open' : '' ?>>
      <summary class="btn btn--soft btn--sm"><?= F::icon('send') ?> <?= empty($replies[$id]) ? 'Reply by email' : 'Write again' ?></summary>
<?php if (!$mailReady): ?>
      <p class="alert alert--info"><?= F::icon('mail') ?> <span>Email sending isn’t set up yet. <a href="?p=email">Set up Email</a> (a few minutes with a Gmail App Password), then answer right here.</span></p>
<?php else: ?>
      <form method="post" class="stack reply__form">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="note.reply">
        <input type="hidden" name="id" value="<?= $id ?>">
        <p class="reply__meta">To <b><?= e($email) ?></b><?php if ($sender !== ''): ?> · from <?= e($sender) ?><?php endif; ?><?php if ($answersTo !== ''): ?> · their answer comes back to <b><?= e($answersTo) ?></b><?php endif; ?></p>
        <?= F::text('subject', 'Subject', $draft['subject'] ?? $subject, ['maxlength' => 150]) ?>
        <?= F::area('body', 'Your reply', $draft['body'] ?? '', ['rows' => 6, 'maxlength' => 5000, 'required' => true, 'placeholder' => 'Hi ' . ($n['name'] !== '' ? $n['name'] : 'there') . ', thank you for your lovely note…']) ?>
        <?= F::toggle('quote', 'Include their note below my reply', $draft === null || !empty($draft['quote'])) ?>
        <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('send') ?> Send reply</button></div>
      </form>
<?php endif; ?>
    </details>
<?php endif; ?>
    <div class="row row--end note__actions">
      <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="note.read"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="read" value="<?= (int) $n['is_read'] ? '0' : '1' ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= (int) $n['is_read'] ? 'Mark unread' : 'Mark read' ?></button></form>
      <form method="post" data-confirm="Delete this note?"><?= Auth::csrfField() ?><input type="hidden" name="action" value="note.delete"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn--danger btn--sm" type="submit" aria-label="Delete this note"><?= F::icon('trash') ?></button></form>
    </div>
  </li>
<?php endforeach; F::$scope = ''; ?>
</ul>
