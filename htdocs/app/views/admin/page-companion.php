<?php
defined('YD') || exit;
$c = (array) ($settings['companion'] ?? []);
$v = (array) ($c['voice'] ?? []);
$keys = Companion::keys();
$keyOptions = [0 => '— choose a key —'];
foreach ($keys as $k) {
    $keyOptions[$k['id']] = $k['label'] . ' (' . $k['provider'] . ', ' . $k['hint'] . ')';
}
$providers = array_map(static fn ($p) => $p['label'], Companion::PROVIDERS);
$botName = Companion::name($c);
?>
<div class="grid2 grid2--wide">
  <form method="post" class="card stack">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="companion.save">
    <h2>Meet <?= e($botName) ?></h2>
    <?= F::toggle('enabled', 'Show the companion on the site', !empty($c['enabled'])) ?>
    <div class="grid2">
      <?= F::text('name', 'Name', $botName, ['maxlength' => 30, 'help' => 'Shown everywhere on the site — buttons, chat and greeting.']) ?>
      <?= F::select('persona', 'Personality', ['sweet' => 'Sweet & gentle', 'playful' => 'Playful & bubbly', 'elegant' => 'Elegant & poised'], $c['persona'] ?? 'sweet') ?>
    </div>
    <fieldset class="avatars"><legend>Look</legend>
<?php foreach (['mochi' => 'Strawberry mochi', 'kitty' => 'Kitty', 'cloud' => 'Cloud'] as $a => $label): ?>
      <label class="avatar"><input type="radio" name="avatar" value="<?= e($a) ?>"<?= ($c['avatar'] ?? 'mochi') === $a ? ' checked' : '' ?>><span class="avatar__pic" data-mascot="<?= e($a) ?>"></span><small><?= e($label) ?></small></label>
<?php endforeach; ?>
    </fieldset>
    <?= F::area('greeting', 'First message', $c['greeting'] ?? '', ['rows' => 2, 'maxlength' => 220, 'help' => 'Write <code>{name}</code> where the bot’s name should go — it follows the name above.']) ?>
    <?= F::area('quickReplies', 'Quick questions (one per line)', F::lines((array) ($c['quickReplies'] ?? [])), ['rows' => 4]) ?>
    <?= F::area('knowledge', 'Extra things ' . $botName . ' may tell visitors', $c['knowledge'] ?? '', ['rows' => 4, 'maxlength' => 1200, 'help' => 'Only share what you’re happy for anyone to read. ' . e($botName) . ' already knows the words on the site.']) ?>

    <h3>Brain</h3>
    <div class="radios">
      <label><input type="radio" name="provider" value="pollinations"<?= ($c['provider'] ?? 'pollinations') === 'pollinations' ? ' checked' : '' ?>> <b>Free — Pollinations</b> <small>No key, no sign-up. Each visitor’s browser asks Pollinations directly.</small></label>
      <label><input type="radio" name="provider" value="key"<?= ($c['provider'] ?? '') === 'key' ? ' checked' : '' ?>> <b>Your API key</b> <small>Uses a key saved below, from this server only — visitors never see it.</small></label>
      <label><input type="radio" name="provider" value="offline"<?= ($c['provider'] ?? '') === 'offline' ? ' checked' : '' ?>> <b>Built-in brain</b> <small>No AI at all — friendly answers from the site’s own words.</small></label>
    </div>
    <?= F::select('keyId', 'Key to use (for “Your API key”)', $keyOptions, (int) ($c['keyId'] ?? 0)) ?>
    <?= F::toggle('fallback', 'If the key fails, try the free brain before the built-in one', !empty($c['fallback'])) ?>

    <h3>Voice</h3>
    <?= F::toggle('voice_enabled', $botName . ' can talk out loud', !empty($v['enabled']), 'Uses the visitor’s own device voices — free and private.') ?>
    <?= F::toggle('voice_autoSpeak', 'Speak replies automatically', !empty($v['autoSpeak']), 'Off = visitors tap the speaker button.') ?>
    <?= F::toggle('voice_listen', 'Visitors can talk with the microphone', !empty($v['listen']), 'Chrome, Edge and Safari.') ?>
    <div class="grid2">
      <?= F::range('voice_pitch', 'Voice pitch', (float) ($v['pitch'] ?? 1.25), 0.5, 2, 0.05) ?>
      <?= F::range('voice_rate', 'Speaking speed', (float) ($v['rate'] ?? 1), 0.6, 1.6, 0.05) ?>
    </div>
    <div class="row"><button class="btn btn--soft" type="button" data-voice-test><?= Tpl::icon('speaker') ?> Hear the voice</button></div>
    <?= F::text('limitPerHour', 'Messages per visitor per hour (key mode)', (int) ($c['limitPerHour'] ?? 40), ['type' => 'number', 'min' => 5, 'max' => 500]) ?>
    <div class="savebar"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save <?= e($botName) ?></button></div>
  </form>

  <div class="stack">
    <section class="card">
      <h2><?= F::icon('key') ?> API keys</h2>
      <p class="muted">Keys are encrypted before they are stored and are only ever used by this server.</p>
<?php if (!$keys): ?>
      <p class="empty">No keys yet — <?= e($botName) ?> is happily using the free brain.</p>
<?php else: ?>
      <ul class="keys">
<?php foreach ($keys as $k): ?>
        <li>
          <div><b><?= e($k['label']) ?></b><small><?= e(Companion::PROVIDERS[$k['provider']]['label'] ?? $k['provider']) ?> · <?= e($k['model'] ?: (Companion::PROVIDERS[$k['provider']]['model'] ?? '')) ?> · <?= e($k['hint']) ?> · used <?= e(time_ago((int) $k['last_used_at'])) ?></small></div>
          <div class="row">
            <button class="btn btn--soft btn--sm" type="button" data-key-test="<?= (int) $k['id'] ?>"><?= F::icon('sparkle') ?> Test</button>
            <form method="post" data-confirm="Delete this key?"><?= Auth::csrfField() ?><input type="hidden" name="action" value="key.delete"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button class="btn btn--danger btn--sm" type="submit"><?= F::icon('trash') ?></button></form>
          </div>
          <output class="keys__out" data-key-out="<?= (int) $k['id'] ?>"></output>
        </li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>
    <form method="post" class="card stack" autocomplete="off">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="key.add">
      <h2><?= F::icon('plus') ?> Add a key</h2>
      <?= F::select('provider', 'Provider', $providers, 'gemini') ?>
      <ul class="provider-links">
<?php foreach (Companion::PROVIDERS as $pid => $p): if ($p['keys'] === '') { continue; } ?>
        <li><a href="<?= e($p['keys']) ?>" target="_blank" rel="noopener noreferrer"><?= e($p['label']) ?> <?= F::icon('external') ?></a></li>
<?php endforeach; ?>
      </ul>
      <?= F::text('label', 'Nickname', '', ['placeholder' => 'e.g. My Gemini key']) ?>
      <?= F::text('secret', 'API key', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'off']) ?>
      <?= F::text('model', 'Model (optional)', '', ['placeholder' => 'leave empty for the default', 'help' => 'Defaults: Gemini gemini-flash-latest · Groq llama-3.1-8b-instant · Mistral mistral-small-latest. OpenRouter needs a model ending in :free.']) ?>
      <?= F::text('base_url', 'Base URL (custom providers only)', '', ['placeholder' => 'https://api.example.com/v1']) ?>
      <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('lock') ?> Save key securely</button></div>
    </form>
  </div>
</div>
