<?php
require __DIR__ . '/includes/bootstrap.php';
$faqs = rec_sort(rec_where('faqs', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']);
$posts = published_posts(3);
page_header(['title' => 'Parents Corner', 'nav' => 'parents', 'description' => 'A day at Motherhood, how we stay connected with families, and answers to the questions parents ask most.']);
page_hero('Parents Corner', ['Parents Corner' => ''], 'Partners in your child\'s journey — here is how a day at Motherhood feels, and answers to the questions parents ask most.', 'For families', 'kid-boy-point.webp');
?>

<section class="section" style="padding-top:30px">
  <div class="container">
    <?= section_head('A day at Motherhood', 'Gentle routines,', 'Predictable, joyful days help little ones feel safe — and ready to explore.', 'center', 'happy days') ?>
    <div class="routine">
      <?php foreach (blocks('routine') as $i => $b): ?>
        <div class="routine-step" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>;--d:<?= $i * .08 ?>s" data-reveal="<?= $i % 2 ? 'right' : 'left' ?>">
          <span class="rs-num"><?= $i + 1 ?></span>
          <span class="prog-icon" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>"><?= icon($b['icon'] ?: 'star', 22) ?></span>
          <div><h3><?= e($b['title']) ?></h3><p><?= e($b['body']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="footnote center">Routines vary by school and program — your school team will share your child's exact day.</p>
  </div>
</section>

<section class="band on-dark" style="padding:150px 0 160px">
  <?= wave('wave-top') ?>
  <?= doodles() ?>
  <div class="container" style="position:relative;z-index:2">
    <div class="section-head align-center" data-reveal><span class="eyebrow eyebrow-light">Family partnership</span><h2>How we stay <span class="hl">connected</span></h2></div>
    <div class="why-list" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
      <?php foreach (blocks('parent_promise') as $i => $w): ?>
        <div class="why-item" data-reveal style="--d:<?= $i * .07 ?>s">
          <span class="prog-icon" style="--c:<?= e($w['color'] ?: 'var(--pink)') ?>"><?= icon($w['icon'] ?: 'star', 22) ?></span>
          <div><h3><?= e($w['title']) ?></h3><p><?= e($w['body']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?= cloud_edge('cloud-bottom') ?>
</section>

<?php if ($faqs): ?>
<section class="section">
  <div class="container faq-grid">
    <div class="faq-aside">
      <?= section_head('Parent FAQs', 'Questions parents', '', 'left', 'ask most') ?>
      <div class="faq-card" data-reveal>
        <?= doodles() ?>
        <h3>Have more questions?</h3>
        <p>Our team is happy to help you choose the right program and school.</p>
        <a class="btn btn-accent" href="<?= url('contact') ?>">Talk to Us <?= icon('arrow-right', 18) ?></a>
      </div>
    </div>
    <div class="faq-list">
      <?php foreach ($faqs as $i => $f): ?>
        <details class="faq" data-reveal style="--d:<?= min($i, 6) * .05 ?>s"<?= $i === 0 ? ' open' : '' ?>>
          <summary><span class="q">Q</span><?= e($f['question']) ?><span class="tg"><?= icon('plus', 18) ?></span></summary>
          <div class="ans"><p><?= nl2br(e($f['answer'])) ?></p></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($posts): ?>
<section class="section bg-soft">
  <div class="container">
    <?= section_head('Tips for parents', 'From our', '', 'center', 'blog') ?>
    <div class="posts-grid"><?php foreach ($posts as $i => $p): ?><?= post_card($p, 'grid', $i) ?><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>

<?php page_footer(); ?>
