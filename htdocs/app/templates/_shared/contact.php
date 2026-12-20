<?php
/** The Contact panel, opened by "Contact" in every theme's menu ([data-yd-contact-open]). Expects $site. */
defined('YD') || exit;
$email = (string) ($site['contact']['email'] ?? '');
$first = plain((string) ($site['identity']['firstName'] ?? ''));
?>
  <div class="yd-contact" id="yd-contact" data-yd-contact role="dialog" aria-modal="true" aria-labelledby="yd-contact-title" hidden>
    <div class="yd-contact__sheet">
      <div class="yd-contact__head">
        <p class="yd-contact__kicker"><?= Tpl::icon('sparkle') ?> Get in touch</p>
        <h2 class="yd-contact__title" id="yd-contact-title">Say hello to <?= e($first) ?></h2>
        <button class="yd-contact__x" type="button" data-yd-contact-close aria-label="Close"><?= Tpl::icon('close') ?></button>
      </div>
      <ul class="yd-contact__list">
<?php foreach ($site['socials'] as $soc): ?>
        <li><a class="yd-contact__item" <?= Tpl::ext($soc['url']) ?>><span class="yd-contact__icon"><?= Tpl::icon($soc['platform']) ?></span><span class="yd-contact__text"><b><?= e($soc['label']) ?></b><small><?= e($soc['handle']) ?></small></span><?= Tpl::icon('arrow-out', 'yd-contact__go') ?></a></li>
<?php endforeach; ?>
<?php if ($email !== ''): ?>
        <li><a class="yd-contact__item" href="mailto:<?= e($email) ?>"><span class="yd-contact__icon"><?= Tpl::icon('email') ?></span><span class="yd-contact__text"><b>Email</b><small><?= e($email) ?></small></span><?= Tpl::icon('arrow-out', 'yd-contact__go') ?></a></li>
<?php endif; ?>
      </ul>
<?php if (!empty($site['notes']['enabled']) || !empty($site['companion']['enabled'])): ?>
      <div class="yd-contact__actions">
<?php if (!empty($site['notes']['enabled'])): ?>
        <a class="yd-btn yd-btn--solid" href="#note" data-yd-contact-note><?= Tpl::icon('note') ?><span>Leave a note</span></a>
<?php endif; ?>
<?php if (!empty($site['companion']['enabled'])): ?>
        <button class="yd-btn yd-btn--ghost" type="button" data-yd-talk data-yd-contact-close><?= Tpl::icon('talk') ?><span>Talk to <?= e((string) $site['companion']['name']) ?></span></button>
<?php endif; ?>
      </div>
<?php endif; ?>
    </div>
  </div>
