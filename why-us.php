<?php
require __DIR__ . '/includes/bootstrap.php';
page_header(['title' => 'Why Choose Motherhood', 'nav' => 'why-us', 'description' => setting('why_text')]);
page_hero('Why Motherhood?', ['Why Us' => ''], 'The feeling your child carries home.', 'Why choose us', 'kid-boy-arms.webp');
?>

<section class="section">
  <div class="container">
    <?= section_head('Our values', 'Safety, affection,', 'Four simple values shape everything we do — from the first hello to the last goodbye of the day.', 'center', 'confidence & joy') ?>
    <div class="card-grid">
      <?php foreach (blocks('value') as $i => $b): ?>
        <div class="info-card center" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>;--d:<?= $i * .08 ?>s" data-reveal>
          <span class="prog-icon" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>;margin-inline:auto"><?= icon($b['icon'] ?: 'heart', 26) ?></span>
          <h3><?= e($b['title']) ?></h3><p><?= e($b['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="band on-dark why-band">
  <?= butterflies('why', 5) ?>
  <?= petals(6) ?>
  <?= wave('wave-top') ?>
  <?= doodles() ?>
  <div class="container" style="position:relative;z-index:2">
    <div class="section-head align-center" data-reveal><span class="eyebrow eyebrow-light">What makes us different</span><h2>Five reasons families <span class="hl">choose us</span></h2></div>
    <div class="why-list" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
      <?php foreach (blocks('why') as $i => $w): ?>
        <div class="why-item" data-reveal style="--d:<?= $i * .07 ?>s">
          <span class="prog-icon" style="--c:<?= e($w['color'] ?: 'var(--pink)') ?>"><?= icon($w['icon'] ?: 'star', 22) ?></span>
          <div><h3><?= e($w['title']) ?></h3><p><?= e($w['body']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?= cloud_edge('cloud-bottom') ?>
</section>

<section class="section">
  <div class="container split">
    <div class="media-deco" data-reveal="left">
      <div class="media-frame"><img src="<?= e(img_src(setting('whyus_image'), 'img/scene-play.svg')) ?>" alt=""></div>
    </div>
    <div>
      <span class="eyebrow" data-reveal>The Motherhood experience</span>
      <h2 data-reveal>Premium quality, with a <span class="hl">home-like feel</span></h2>
      <ul class="doc-list" style="margin-top:24px">
        <?php foreach (blocks('experience') as $i => $x): ?>
          <li data-reveal style="--d:<?= $i * .06 ?>s"><span><?= icon('check', 18) ?></span><?= e($x['title']) ?></li>
        <?php endforeach; ?>
      </ul>
      <p style="margin-top:28px" data-reveal><a class="btn btn-brand" href="<?= url('contact') ?>">Book A Visit <?= icon('arrow-right', 18) ?></a></p>
    </div>
  </div>
</section>

<?php page_footer(); ?>
