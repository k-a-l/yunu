<?php
defined('YD') || exit;
$pwa = (array) ($settings['pwa'] ?? []);
[$autoName, $autoShort] = app_names(['identity' => $settings['identity'] ?? []]);
$secureSite = str_starts_with(site_url(), 'https://');
$secureNow = Http::isHttps();
?>
<form method="post" class="stack">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="app.save">
  <div class="grid2 grid2--wide">
    <section class="card stack">
      <h2>Install as an app</h2>
      <p class="muted">Visitors can add the site to their phone’s home screen or their computer, like an app: it gets its own icon, opens without the browser’s address bar and keeps working when the internet drops.</p>
      <?= F::toggle('enabled', 'Installable and works offline', !empty($pwa['enabled']), 'Turning this off removes the offline copy from visitors’ devices the next time they visit.') ?>
      <?= F::toggle('installButton', 'Show an “Install app” button', !empty($pwa['installButton']), 'A small button appears in the corner after a few seconds — only on phones and computers that can install it, never inside the installed app. Visitors can dismiss it for two weeks.') ?>
      <?= F::text('name', 'App name', (string) ($pwa['name'] ?? ''), ['maxlength' => 45, 'placeholder' => $autoName, 'help' => 'Shown on the install screen and in the app switcher. Empty = your display name.']) ?>
      <?= F::text('shortName', 'Name under the icon', (string) ($pwa['shortName'] ?? ''), ['maxlength' => 12, 'placeholder' => $autoShort, 'help' => 'Up to 12 letters so it fits under the home-screen icon. Empty = your first name.']) ?>
      <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save</button></div>
    </section>

    <section class="card stack">
      <h2>Where it works</h2>
      <p><?php if ($secureSite && $secureNow): ?><em class="pill pill--ok">ready</em> The site runs on https://, which browsers require for installing and offline mode.<?php else: ?><em class="pill pill--warn">needs https</em> Browsers only allow installing and offline mode on secure (https://) sites. It switches on by itself as soon as the site opens over https:// — nothing else to do.<?php endif; ?></p>
      <ul class="plain-list">
        <li><b>Android</b> (Chrome, Samsung Internet, Edge): the “Install app” button, or the browser menu → <i>Install app</i>.</li>
        <li><b>iPhone and iPad</b> (Safari): Share → <i>Add to Home Screen</i>. The button shows these steps.</li>
        <li><b>Computers</b> (Chrome, Edge): the install icon in the address bar, or the button. Safari on a Mac: File → <i>Add to Dock</i>.</li>
        <li><b>Offline:</b> pages and photos a visitor has opened before still show; anything else shows a friendly “You’re offline” page that reloads by itself. The dashboard, notes and the chatbot always need the internet.</li>
        <li><b>Updates:</b> visitors get your changes the next time they’re online — the app always asks for the newest page first.</li>
      </ul>
      <div class="icons-row" role="group" aria-label="App icons">
        <figure><img src="<?= e(asset('assets/icons/icon-192.png')) ?>" alt=""><figcaption>Icon</figcaption></figure>
        <figure><img class="is-mask" src="<?= e(asset('assets/icons/icon-maskable-192.png')) ?>" alt=""><figcaption>Android (round)</figcaption></figure>
        <figure><img src="<?= e(asset('assets/icons/apple-touch-icon.png')) ?>" alt=""><figcaption>iPhone</figcaption></figure>
      </div>
    </section>
  </div>
</form>
