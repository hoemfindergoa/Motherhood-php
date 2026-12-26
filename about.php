<?php
require __DIR__ . '/includes/bootstrap.php';
$programs = programs_list();
page_header(['title' => 'About Us', 'nav' => 'about', 'description' => setting('about_text')]);
page_hero('About Motherhood', ['About Us' => ''], setting('tagline'), 'Who we are', 'kid-girl-stand.webp');
?>

<section class="section">
  <div class="container split">
    <div class="media-deco" data-reveal="left">
      <div class="media-frame"><img src="<?= e(img_src(setting('about_image'), 'img/scene-blocks.svg')) ?>" alt="Children learning at Motherhood"></div>
    </div>
    <div>
      <span class="eyebrow" data-reveal>Our philosophy</span>
      <h2 data-reveal><?= st('about_title') ?></h2>
      <p data-reveal style="color:var(--muted)"><?= st('about_text') ?></p>
      <ul class="chip-list" data-reveal>
        <li><?= icon('check', 16) ?> Montessori-inspired</li>
        <li><?= icon('check', 16) ?> Play-led learning</li>
        <li><?= icon('check', 16) ?> Care+ daycare</li>
      </ul>
      <div style="display:flex;gap:12px;flex-wrap:wrap" data-reveal>
        <a class="btn btn-brand" href="<?= url('admission') ?>">Start Admission <?= icon('arrow-right', 18) ?></a>
        <a class="btn btn-outline" href="<?= url('contact') ?>">Book a Visit</a>
      </div>
    </div>
  </div>
</section>

<section class="section bg-soft">
  <div class="container">
    <?= section_head('Our pillars', 'Four things we never', 'Every routine, every activity and every hello at the door is guided by these pillars.', 'center', 'compromise on') ?>
    <div class="card-grid">
      <?php foreach (blocks('pillar') as $i => $b): ?>
        <div class="info-card" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>;--d:<?= $i * .08 ?>s" data-reveal>
          <span class="num">0<?= $i + 1 ?></span>
          <span class="prog-icon" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>"><?= icon($b['icon'] ?: 'heart', 24) ?></span>
          <h3><?= e($b['title']) ?></h3><p><?= e($b['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="band on-dark" style="padding:150px 0 160px">
  <?= wave('wave-top') ?>
  <?= doodles() ?>
  <div class="container split" style="position:relative;z-index:2">
    <div>
      <span class="eyebrow eyebrow-light" data-reveal>Our approach</span>
      <h2 data-reveal>Confidence grows through <span class="hl">comfort.</span></h2>
      <p data-reveal><?= st('about_approach') ?></p>
      <div class="why-list" style="margin-bottom:0">
        <div class="why-item" data-reveal><span class="prog-icon" style="--c:var(--pink)"><?= icon('sparkles', 22) ?></span><div><h3>Self-Discovery</h3><p>Children explore at their own pace.</p></div></div>
        <div class="why-item" data-reveal style="--d:.08s"><span class="prog-icon" style="--c:var(--sky)"><?= icon('blocks', 22) ?></span><div><h3>Motor Skills</h3><p>Hands-on play for little hands and feet.</p></div></div>
      </div>
    </div>
    <div class="approach-pic" data-reveal="zoom">
      <span class="ap-blob"></span>
      <img src="<?= e(setting_img('about_approach_image', 'img/scene-play.svg')) ?>" alt="Children learning through play" loading="lazy">
      <span class="ap-chip c1"><?= icon('heart', 16) ?> Safe &amp; loved</span>
      <span class="ap-chip c2"><?= icon('sparkles', 16) ?> Learning through play</span>
    </div>
  </div>
  <?= cloud_edge('cloud-bottom') ?>
</section>

<section class="section">
  <div class="container">
    <?= section_head('Programs', 'Learning that grows', setting('programs_text'), 'center', 'with your child') ?>
    <div class="card-grid prog-row">
      <?php foreach ($programs as $i => $p): ?>
        <a class="info-card" href="<?= url('programs') ?>#program-<?= (int)$p['id'] ?>" style="--c:<?= e($p['color']) ?>;--d:<?= $i * .06 ?>s" data-reveal>
          <span class="prog-icon" style="--c:<?= e($p['color']) ?>"><?= icon($p['icon'] ?: 'star', 24) ?></span>
          <h3 style="color:var(--text)"><?= e($p['title']) ?></h3>
          <p><?= e($p['short_desc']) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="cta-section" style="padding-top:20px">
  <div class="container cta-wrap">
    <img class="cta-kid" src="<?= e(img_src(setting('about_cta_image'), 'img/kid-girl-stand.webp')) ?>" alt="" loading="lazy" data-reveal="left">
    <div class="cta-blob" data-reveal="zoom">
      <div><h2>Come and see us in person</h2><p>Visit a campus near you — <b>we'd love to meet you.</b></p></div>
      <a class="btn btn-lg" href="<?= url('centers') ?>">Find a Centre <?= icon('map-pin', 18) ?></a>
    </div>
  </div>
</section>

<?php page_footer(); ?>
