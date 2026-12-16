<?php
/** "Leave a little note" form, styled by each mood. Expects $site; optional $variant. */
defined('YD') || exit;
$note = $site['content']['note'] ?? [];
$variant = $variant ?? 'card';
?>
<form class="yd-note yd-note--<?= e($variant) ?>" data-yd-note novalidate>
  <div class="yd-note__row">
    <label class="yd-field"><span>Your name <small>(optional)</small></span><input type="text" name="name" maxlength="80" autocomplete="name" placeholder="A friendly name"></label>
    <label class="yd-field"><span>Your email <small>(optional — only if you’d like a reply)</small></span><input type="email" name="email" maxlength="190" autocomplete="email" inputmode="email" spellcheck="false" placeholder="you@example.com"></label>
    <label class="yd-field"><span>How to reach you <small>(optional)</small></span><input type="text" name="contact" maxlength="190" autocomplete="off" placeholder="Instagram, TikTok…"></label>
  </div>
  <label class="yd-field"><span>Your note</span><textarea name="message" required maxlength="1000" rows="4" placeholder="Write something sweet…"></textarea></label>
  <label class="yd-hp" aria-hidden="true">Leave this empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
  <div class="yd-note__foot">
    <button class="yd-btn yd-btn--solid" type="submit"><span><?= e(plain($note['button'] ?? 'Send')) ?></span><?= Tpl::icon('heart') ?></button>
    <p class="yd-note__status" role="status" aria-live="polite"></p>
  </div>
</form>
