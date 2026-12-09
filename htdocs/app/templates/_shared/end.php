<?php
/** Shared end of <body>: the chatbot, mood picker, toast and the print notice. Expects $site. */
defined('YD') || exit;
?>
  <div class="yd-print-note" aria-hidden="true"><?= e(plain($site['protection']['message'] ?? '')) ?></div>
  <div class="yd-toast" role="status" aria-live="polite"></div>
  <div class="yd-dock" data-yd-dock>
<?php if (!empty($site['design']['moodSwitcher'])): ?>
    <div class="yd-moods" data-yd-moods></div>
<?php endif; ?>
<?php if (!empty($site['companion']['enabled'])): ?>
    <div class="yd-buddy" data-yd-buddy></div>
<?php endif; ?>
  </div>
