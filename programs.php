<?php
require __DIR__ . '/includes/bootstrap.php';
$programs = programs_list();
page_header(['title' => 'Programs — Play Group, Nursery, LKG, UKG & Daycare', 'nav' => 'programs', 'description' => setting('programs_text')]);
page_hero('Our Programs', ['Programs' => ''], setting('programs_text'), 'Play Group to Upper KG', 'kid-boy-point.webp');
?>

<section class="section" style="padding-top:40px">
  <div class="container">
    <?php foreach ($programs as $i => $p): ?>
      <article class="program-block" id="program-<?= (int)$p['id'] ?>" style="--c:<?= e($p['color'] ?: 'var(--brand)') ?>">
        <div class="pb-media" data-reveal="<?= $i % 2 ? 'right' : 'left' ?>">
          <?php if ($p['image']): ?>
            <img src="<?= e(img_src($p['image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
          <?php else: ?>
            <?= icon($p['icon'] ?: 'star', 200, 'big-ico') ?>
          <?php endif; ?>
        </div>
        <div>
          <span class="eyebrow" data-reveal style="color:var(--c)">Program 0<?= $i + 1 ?></span>
          <h2 data-reveal><?= e($p['title']) ?></h2>
          <p data-reveal style="font-size:1.12rem;font-weight:700;color:var(--text-2)"><?= e($p['short_desc']) ?></p>
          <p data-reveal style="color:var(--muted)"><?= e($p['description']) ?></p>
          <?php if (lines($p['highlights'])): ?>
          <ul class="chip-list" data-reveal>
            <?php foreach (lines($p['highlights']) as $h): ?><li><?= icon('check', 16) ?> <?= e($h) ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <div data-reveal style="display:flex;gap:12px;flex-wrap:wrap">
            <a class="btn" style="--bg:var(--c)" href="<?= url('admission') ?>?program=<?= e(rawurlencode($p['title'])) ?>">Enquire Now <?= icon('arrow-right', 18) ?></a>
            <a class="btn btn-outline" href="<?= url('centers') ?>">Find a Centre</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="section bg-soft">
  <div class="container split">
    <div>
      <?= section_head('At a glance', 'Which program is', 'Programs are planned around emotional comfort, joyful exploration and confident, happy development.', 'left', 'right for my child?') ?>
      <a class="btn btn-brand" href="<?= url('admission') ?>" data-reveal>Talk to Admissions <?= icon('arrow-right', 18) ?></a>
    </div>
    <table class="age-table" data-reveal>
      <?php foreach ($programs as $p): ?>
        <tr><td><span style="display:inline-flex;gap:12px;align-items:center"><span class="prog-icon" style="--c:<?= e($p['color']) ?>;width:38px;height:38px;border-radius:12px"><?= icon($p['icon'] ?: 'star', 18) ?></span><?= e($p['title']) ?></span></td><td><?= e($p['short_desc']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>

<?php page_footer(); ?>
