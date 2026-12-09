<?php
defined('YD') || exit;
$id = $settings['identity'];
$c = $settings['content'];
$facts = implode("\n", array_map(static fn ($f) => $f['label'] . ' | ' . $f['value'], (array) ($c['about']['facts'] ?? [])));
?>
<p class="lead">Tip: wrap a word in <code>*stars*</code> to make it <em>italic and pink</em> in titles — like <code>Beyond the *frame.*</code></p>
<form method="post" class="stack">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="content.save">

  <section class="card">
    <h2>Her name & roles</h2>
    <div class="grid2">
      <?= F::text('displayName', 'Full name (as shown)', $id['displayName'] ?? '') ?>
      <?= F::text('alsoKnownAs', 'Also written as', $id['alsoKnownAs'] ?? '') ?>
      <?= F::text('firstName', 'First name', $id['firstName'] ?? '') ?>
      <?= F::text('lastName', 'Last name', $id['lastName'] ?? '') ?>
    </div>
    <?= F::text('roles', 'Roles (comma separated)', implode(', ', (array) ($id['roles'] ?? [])), ['help' => 'e.g. Content Creator, Social Media']) ?>
    <?= F::text('tagline', 'Tagline', $id['tagline'] ?? '') ?>
  </section>

  <section class="card">
    <h2>Top of the page</h2>
    <div class="grid2">
      <?= F::text('hero_eyebrow', 'Little greeting', $c['hero']['eyebrow'] ?? '') ?>
      <?= F::text('hero_cover', 'Cover photo caption', $c['hero']['cover'] ?? '') ?>
      <?= F::text('hero_quoteA', 'Quote — first part', $c['hero']['quoteA'] ?? '') ?>
      <?= F::text('hero_quoteB', 'Quote — second part (pink)', $c['hero']['quoteB'] ?? '') ?>
    </div>
    <?= F::text('hero_sub', 'Short line under the quote', $c['hero']['sub'] ?? '') ?>
    <div class="grid3">
      <?= F::text('hero_ctaPrimary', 'Main button', $c['hero']['ctaPrimary'] ?? '') ?>
      <?= F::text('hero_ctaSecondary', 'Second button', $c['hero']['ctaSecondary'] ?? '') ?>
      <?= F::text('hero_introTagline', 'Intro tagline (Ethereal)', $c['hero']['introTagline'] ?? '') ?>
    </div>
    <?= F::area('phrases', 'Moving ribbon phrases (one per line)', F::lines((array) ($c['phrases'] ?? [])), ['rows' => 5]) ?>
  </section>

  <section class="card">
    <h2>About</h2>
    <div class="grid2">
      <?= F::text('about_eyebrow', 'Small heading', $c['about']['eyebrow'] ?? '') ?>
      <?= F::text('about_title', 'Title', $c['about']['title'] ?? '') ?>
    </div>
    <?= F::area('about_body', 'Paragraph', $c['about']['body'] ?? '', ['rows' => 4]) ?>
    <?= F::text('about_bodyEnd', 'Closing line (pink)', $c['about']['bodyEnd'] ?? '') ?>
    <?= F::area('facts', 'Fact cards — one per line as  Label | Value', $facts, ['rows' => 6, 'help' => 'Only true facts, please. The chatbot uses these to answer visitors.']) ?>
  </section>

  <section class="card">
    <h2>Work & spirit</h2>
    <div class="grid3">
      <?= F::text('craft_kicker', 'Small heading', $c['craft']['kicker'] ?? '') ?>
      <?= F::text('craft_titleA', 'Title — first part', $c['craft']['titleA'] ?? '') ?>
      <?= F::text('craft_titleB', 'Title — second part', $c['craft']['titleB'] ?? '') ?>
    </div>
    <?= F::area('craft_intro', 'Intro', $c['craft']['intro'] ?? '', ['rows' => 2]) ?>
<?php for ($i = 0; $i < 3; $i++): $item = $c['craft']['items'][$i] ?? []; ?>
    <div class="subcard">
      <div class="grid-emoji">
        <?= F::text("craft_emoji_$i", 'Emoji', $item['emoji'] ?? '✨', ['maxlength' => 8]) ?>
        <?= F::text("craft_title_$i", 'Card ' . ($i + 1) . ' title', $item['title'] ?? '') ?>
      </div>
      <?= F::area("craft_desc_$i", 'Card ' . ($i + 1) . ' text', $item['desc'] ?? '', ['rows' => 2]) ?>
    </div>
<?php endfor; ?>
  </section>

  <section class="card">
    <h2>Gallery, story & social</h2>
    <div class="grid2">
      <?= F::text('gallery_title', 'Gallery title', $c['gallery']['title'] ?? '') ?>
      <?= F::text('social_title', 'Social section title', $c['social']['title'] ?? '') ?>
    </div>
    <?= F::area('gallery_intro', 'Gallery intro', $c['gallery']['intro'] ?? '', ['rows' => 2]) ?>
    <?= F::area('social_intro', 'Social intro', $c['social']['intro'] ?? '', ['rows' => 2]) ?>
    <div class="grid3">
      <?= F::text('story_lineA', 'Story quote — line 1', $c['story']['lineA'] ?? '') ?>
      <?= F::text('story_lineB', 'Story quote — line 2 (pink)', $c['story']['lineB'] ?? '') ?>
      <?= F::text('story_caption', 'Story caption', $c['story']['caption'] ?? '') ?>
    </div>
  </section>

  <section class="card">
    <h2>Note form & goodbye</h2>
    <div class="grid2">
      <?= F::text('note_title', 'Note title', $c['note']['title'] ?? '') ?>
      <?= F::text('note_button', 'Send button', $c['note']['button'] ?? '') ?>
    </div>
    <?= F::text('note_intro', 'Note intro', $c['note']['intro'] ?? '') ?>
    <?= F::text('note_thanks', 'Thank-you message', $c['note']['thanks'] ?? '') ?>
    <div class="grid2">
      <?= F::text('footer_kicker', 'Footer small heading', $c['footer']['kicker'] ?? '') ?>
      <?= F::text('footer_thanks', 'Footer thank-you', $c['footer']['thanks'] ?? '') ?>
    </div>
  </section>

  <div class="savebar"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save words</button></div>
</form>
