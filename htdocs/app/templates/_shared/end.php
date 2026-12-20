<?php
/** Shared end of <body>: the chatbot, mood picker, toast and the print notice. Expects $site. */
defined('YD') || exit;
?>
  <svg class="yd-sprite-extra" aria-hidden="true" focusable="false"><symbol id="i-chat" viewBox="0 0 24 24"><path d="M4.5 6.5A2.5 2.5 0 0 1 7 4h10a2.5 2.5 0 0 1 2.5 2.5v7A2.5 2.5 0 0 1 17 16h-5.2l-4.3 3.6V16H7a2.5 2.5 0 0 1-2.5-2.5Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M12 12.6s-2.6-1.6-3.1-3.1c-.4-1.1.3-2.1 1.3-2.1.7 0 1.2.4 1.8 1 .6-.6 1.1-1 1.8-1 1 0 1.7 1 1.3 2.1-.5 1.5-3.1 3.1-3.1 3.1Z" fill="currentColor"/></symbol><symbol id="i-hand" viewBox="0 0 24 24"><path d="M9 11.5V5.2a1.6 1.6 0 0 1 3.2 0v5.3m0-1.6a1.6 1.6 0 0 1 3.2 0v1.8m0-.6a1.6 1.6 0 0 1 3.1.3v4.7c0 3.4-2.4 5.9-5.8 5.9h-.6c-2 0-3.4-.8-4.6-2.4L4.6 15a1.6 1.6 0 0 1 2.5-2l1.9 1.9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></symbol><symbol id="i-share" viewBox="0 0 24 24"><path d="M12 3v12M7.5 7.5 12 3l4.5 4.5M7 11H5.5A1.5 1.5 0 0 0 4 12.5v7A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5v-7a1.5 1.5 0 0 0-1.5-1.5H17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol><symbol id="i-app" viewBox="0 0 24 24"><rect x="6" y="2.5" width="12" height="19" rx="3" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v7.5M9 11.8l3 3 3-3M10.5 18.5h3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol><symbol id="i-plus-square" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 8v8M8 12h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol></svg>
<?php Tpl::partial('contact', ['site' => $site]); ?>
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
