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

<section class="card stack">
  <h2>The dashboard as an app</h2>
  <p class="muted">Put this dashboard on your own phone or computer too. It gets a pink <b>Dashboard</b> icon, separate from the public site’s app. On iPhone, iPad and Safari on a Mac the app keeps its own sign-in, so sign in once inside it.</p>
<?php if (empty($pwa['enabled'])): ?>
  <p><em class="pill pill--warn">off</em> Switch on <b>Installable and works offline</b> above and save — it covers the dashboard app too.</p>
<?php else: ?>
  <div class="row"><button class="btn btn--primary" type="button" data-app-install hidden><?= F::icon('phone') ?> Install the dashboard</button><span class="muted" data-app-state>No button? Use the steps below — some browsers only install from their own menu.</span></div>
<?php endif; ?>
  <ul class="plain-list">
    <li><b>Android</b> (Chrome, Edge, Samsung Internet) and <b>computers</b> (Chrome, Edge): the button above, or the browser menu → <i>Install app</i> while you are on this dashboard.</li>
    <li><b>iPhone and iPad</b>: open the dashboard in Safari → Share → <i>Add to Home Screen</i>. <b>Safari on a Mac:</b> File → <i>Add to Dock</i>.</li>
    <li><b>Offline:</b> the dashboard needs the internet to save changes. Without a connection it shows a friendly offline page. Its pages and the photos you open in it are never stored on the device, so nothing private stays behind.</li>
  </ul>
  <div class="icons-row" role="group" aria-label="Dashboard app icons">
    <figure><img src="<?= e(asset('assets/icons/admin-icon-192.png')) ?>" alt=""><figcaption>Dashboard</figcaption></figure>
    <figure><img class="is-mask" src="<?= e(asset('assets/icons/admin-icon-maskable-192.png')) ?>" alt=""><figcaption>Android (round)</figcaption></figure>
  </div>
</section>
