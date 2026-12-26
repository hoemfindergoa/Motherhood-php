<?php
require __DIR__ . '/includes/bootstrap.php';

$open = center_count('admission_open');
$soon = center_count('opening_shortly');
$states = count(array_unique(array_filter(array_column(centers_list(), 'state'))));

page_header([
    'title' => 'Our Schools — Admission Open & Opening Shortly',
    'description' => 'Find a Motherhood Preschool & Daycare near you. Choose your state to see ' . $open . ' schools with admission open and ' . $soon . ' opening shortly across ' . $states . ' states.',
    'nav' => 'centers',
]);
page_hero('Our Schools', ['Our Schools' => ''], 'Choose your state to find a Motherhood preschool & daycare near you — and apply online in 1 minute.', 'Find a school near you', 'kid-girl-stand.webp');
?>

<section class="section finder-section" style="padding-top:30px">
  <div class="container">
    <div class="finder-stats" data-reveal>
      <div><b data-count="<?= $open ?>"><?= $open ?></b><span><i class="dot dot-open"></i> Admission Open</span></div>
      <div><b data-count="<?= $soon ?>"><?= $soon ?></b><span><i class="dot dot-soon"></i> Opening Shortly</span></div>
      <div><b data-count="<?= $states ?>"><?= $states ?></b><span><?= icon('map', 14) ?> States</span></div>
    </div>
    <?= section_head('Find a school near you', 'Choose Your', 'Select your state to see all Motherhood schools there. Apply online in 1 minute!', 'center', 'State') ?>
    <?= school_finder('all', 'centers', false) ?>
  </div>
</section>

<section class="section-sm">
  <div class="container">
    <div class="cta-strip" data-reveal>
      <?= doodles() ?>
      <div><h2>Can't find a school in your area?</h2><p>We are opening new schools across India. Tell us where you live — or bring Motherhood to your city.</p></div>
      <div class="cta-strip-btns">
        <a class="btn btn-light" href="<?= url('contact') ?>?topic=Admissions">Tell Us Your Area <?= icon('arrow-right', 18) ?></a>
        <a class="btn btn-accent" href="<?= url('franchise') ?>">Start a Franchise <?= icon('handshake', 18) ?></a>
      </div>
    </div>
  </div>
</section>

<?php page_footer(); ?>
