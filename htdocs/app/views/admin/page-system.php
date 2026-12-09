<?php
defined('YD') || exit;
$h = Admin::health();
?>
<div class="grid2 grid2--wide">
  <section class="card">
    <h2>Health check</h2>
    <dl class="health">
      <div class="<?= $h['phpOk'] ? 'ok' : 'bad' ?>"><dt>PHP</dt><dd><?= e($h['php']) ?></dd></div>
      <div class="ok"><dt>Database</dt><dd><?= e(Db::driver() . ' · ' . $h['db']) ?></dd></div>
      <div class="<?= Http::isHttps() ? 'ok' : 'warn' ?>"><dt>HTTPS</dt><dd><?= Http::isHttps() ? 'Secure connection' : 'Not yet — turn on SSL, then uncomment the HTTPS rule in .htaccess' ?></dd></div>
<?php foreach ($h['ext'] as $name => $ok): ?>
      <div class="<?= $ok ? 'ok' : 'warn' ?>"><dt><?= e($name) ?></dt><dd><?= $ok ? 'available' : 'missing' ?></dd></div>
<?php endforeach; ?>
<?php foreach ($h['writable'] as $dir => $ok): ?>
      <div class="<?= $ok ? 'ok' : 'bad' ?>"><dt><?= e($dir) ?></dt><dd><?= $ok ? 'writable' : 'not writable' ?></dd></div>
<?php endforeach; ?>
<?php foreach ($h['limits'] as $k => $val): ?>
      <div><dt><?= e($k) ?></dt><dd><?= e($val) ?></dd></div>
<?php endforeach; ?>
      <div><dt>Site cache</dt><dd>built <?= e($h['cacheAge']) ?></dd></div>
      <div><dt>App version</dt><dd><?= e(YD_VERSION) ?> · schema <?= (int) Schema::version() ?></dd></div>
    </dl>
  </section>
  <div class="stack">
    <section class="card stack">
      <h2>Cache</h2>
      <p class="muted">Visitors are served from a fast cached copy that refreshes on every save. Rebuild it if something looks out of date.</p>
      <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="system.rebuild"><button class="btn btn--soft" type="submit"><?= F::icon('refresh') ?> Rebuild cache</button></form>
    </section>
    <section class="card stack">
      <h2>Backup</h2>
      <p class="muted">Downloads all words, settings, links and photo details as one file (photos themselves stay on the server and in GitHub).</p>
      <a class="btn btn--soft" href="?p=system&amp;export=1"><?= F::icon('upload') ?> Download backup</a>
      <form method="post" enctype="multipart/form-data" class="stack" data-confirm="Restore this backup? Current words and settings will be replaced.">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="system.import">
        <label class="fld"><span>Restore from a backup file</span><input type="file" name="backup" accept="application/json,.json" required></label>
        <button class="btn btn--ghost" type="submit"><?= F::icon('refresh') ?> Restore</button>
      </form>
    </section>
  </div>
</div>
