<?php
require __DIR__ . '/includes/bootstrap.php';

$formKey = 'admission-form';
process_form($formKey, 'admission', ['name', 'phone', 'city'], 'Your admission enquiry has been received. Our team will contact you shortly to guide you through the next steps.');

$programs = programs_list();
$preProgram = (string)($_GET['program'] ?? '');
$preCenter = (string)($_GET['center'] ?? '');

$openSchools = centers_list('admission_open');
$openStates = count(array_unique(array_filter(array_column($openSchools, 'state'))));
$classes = array_column($programs, 'title');
page_header(['title' => tokens(setting('admission_title')) . ' — Campus Admission', 'nav' => 'admission', 'description' => 'Admissions open at Motherhood Preschool & Daycare. Choose your state, pick a school and apply online in 1 minute.']);
?>
<?php [$phc, $phs] = photo_bg('admission_bg'); ?>
<section class="adm-hero<?= $phc ?>"<?= $phs ?>>
  <?= butterflies('hero', 3) ?>
  <?= doodles() ?>
  <span class="balloon b1"></span><span class="balloon b2"></span><span class="balloon b3"></span><span class="balloon b4"></span>
  <div class="container adm-grid">
    <div>
      <span class="adm-pill" data-reveal><span class="live-dot"></span> <?= st('admission_badge') ?></span>
      <h1 class="adm-title"><span class="w">Admissions</span> <span class="w accent">Open</span> <span class="w year"><?= st('admission_year') ?></span></h1>
      <p class="adm-lead" data-reveal style="--d:.2s"><?= st('admission_text') ?></p>
      <div class="adm-classes">
        <?php $cc = ['#ff7849', '#ffb21d', '#7b4dff', '#27b6f5', '#ff4f9a', '#7bd35a']; foreach ($classes as $i => $cl): ?><span style="--c:<?= $cc[$i % 6] ?>;--i:<?= $i ?>"><?= e($cl) ?></span><?php endforeach; ?>
      </div>
      <div class="adm-stats" data-reveal style="--d:.3s">
        <div><b data-count="<?= count($openSchools) ?>"><?= count($openSchools) ?></b><span>Campuses taking admissions</span></div>
        <div><b data-count="<?= $openStates ?>"><?= $openStates ?></b><span>States</span></div>
        <div><b>1 min</b><span>To apply online</span></div>
      </div>
      <div class="hero-cta" style="margin:26px 0 0;--d:.4s" data-reveal>
        <a class="btn btn-accent btn-lg" href="#finder">Choose Your Campus <?= icon('arrow-right', 18) ?></a>
        <a class="btn btn-ghost btn-lg" href="#admission-form">General Enquiry</a>
      </div>
    </div>
    <div class="adm-visual" data-reveal="zoom">
      <?= admission_stamp('as-adm') ?>
      <div class="hero-ring"></div>
      <span class="hero-shadow"></span>
      <?= deco('star', 'twinkle t1') ?><?= deco('star', 'twinkle t2') ?><?= deco('star', 'twinkle t3') ?>
      <img class="hero-kid" src="<?= e(img_src(setting('admission_image'), 'img/kid-jump.webp')) ?>" alt="Happy Motherhood student">
    </div>
  </div>
  <?= wave('wave-bottom') ?>
</section>

<section class="section bg-soft" style="padding-top:40px">
  <div class="container">
    <div class="adm-steps" data-reveal>
      <div><b>1</b><span>Choose your state</span></div><?= icon('arrow-right', 20) ?>
      <div><b>2</b><span>Pick a campus near you</span></div><?= icon('arrow-right', 20) ?>
      <div><b>3</b><span>Fill the short form</span></div>
    </div>
    <?= school_finder('all', 'admission', false) ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <?= section_head('How it works', 'Admission in', 'A simple, friendly process — our team guides you at every step.', 'center', '4 easy steps') ?>
    <div class="steps">
      <?php foreach (blocks('admission_step') as $i => $s): ?>
        <div class="step" data-reveal style="--d:<?= $i * .1 ?>s">
          <span class="prog-icon" style="--c:<?= e($s['color'] ?: 'var(--brand)') ?>"><?= icon($s['icon'] ?: 'star', 32) ?></span>
          <h3><?= e($s['title']) ?></h3><p><?= e($s['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section bg-soft">
  <div class="container contact-grid">
    <div>
      <span class="eyebrow" data-reveal>Before you apply</span>
      <h2 data-reveal>Our <span class="hl">programs</span></h2>
      <div class="prog-chips" data-reveal style="margin:18px 0 34px">
        <?php foreach ($programs as $i => $p): ?>
          <a class="prog-chip" href="<?= url('programs') ?>#program-<?= (int)$p['id'] ?>" style="--c:<?= e($p['color']) ?>;--i:<?= $i ?>"><span class="prog-icon" style="--c:<?= e($p['color']) ?>"><?= icon($p['icon'] ?: 'star', 18) ?></span><?= e($p['title']) ?></a>
        <?php endforeach; ?>
      </div>
      <h3 data-reveal>Documents required</h3>
      <ul class="doc-list" style="margin-bottom:30px">
        <?php foreach (blocks('document') as $i => $dct): ?>
          <li data-reveal style="--d:<?= $i * .05 ?>s"><span><?= icon($dct['icon'] ?: 'file-text', 18) ?></span><?= e($dct['title']) ?></li>
        <?php endforeach; ?>
      </ul>
      <div class="feature" data-reveal>
        <span class="prog-icon" style="--c:var(--green)"><?= icon('sun', 22) ?></span>
        <div><h3>Joyful &amp; Safe Play</h3><p>Indoor and outdoor play areas that support every child's physical development.</p></div>
      </div>
    </div>

    <div class="form-card" id="<?= $formKey ?>" data-reveal="right">
      <h2>General admission enquiry</h2>
      <p>Not sure which campus? Tell us about your child and we'll help you choose the right start.</p>
      <?= form_success($formKey) ?>
      <?= form_errors($formKey) ?>
      <?= form_open($formKey) ?>
        <?= field('text', 'name', 'Parent name', ['required' => true, 'icon' => 'user', 'placeholder' => 'Your full name', 'form' => $formKey]) ?>
        <?= field('tel', 'phone', 'Phone number', ['required' => true, 'icon' => 'phone', 'placeholder' => '10-digit mobile', 'form' => $formKey]) ?>
        <?= field('email', 'email', 'Email address', ['icon' => 'mail', 'placeholder' => 'you@example.com', 'form' => $formKey]) ?>
        <?= field('text', 'child_name', "Child's name", ['icon' => 'smile', 'form' => $formKey]) ?>
        <?= field('select', 'program', 'Program', ['options' => array_column($programs, 'title'), 'empty' => 'Choose a program', 'value' => old('program', $preProgram), 'form' => $formKey]) ?>
        <?= field('text', 'city', 'City', ['required' => true, 'icon' => 'map-pin', 'form' => $formKey]) ?>
        <?= field('select', 'state', 'State', ['options' => states_list(), 'empty' => 'Select state', 'form' => $formKey]) ?>
        <?= field('select', 'center_id', 'Preferred centre', ['options' => center_options(), 'empty' => 'Not sure yet / nearest to me', 'value' => old('center_id', $preCenter), 'wide' => true, 'form' => $formKey]) ?>
        <?= field('textarea', 'message', 'Message', ['wide' => true, 'rows' => 3, 'placeholder' => 'Anything you would like us to know?', 'form' => $formKey]) ?>
        <div class="form-actions">
          <button type="submit" class="btn btn-accent btn-lg">Submit Enquiry <?= icon('arrow-right', 18) ?></button>
          <small><?= icon('lock', 14) ?> Your details are safe with us.</small>
        </div>
      </form>
    </div>
  </div>
</section>

<?php
$faqs = rec_sort(rec_where('faqs', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']);
if ($faqs): ?>
<section class="section">
  <div class="container" style="max-width:900px">
    <?= section_head('FAQ', 'Admission', '', 'center', 'questions') ?>
    <div class="faq-list">
      <?php foreach ($faqs as $i => $f): ?>
        <details class="faq" data-reveal style="--d:<?= min($i, 5) * .05 ?>s">
          <summary><span class="q">Q</span><?= e($f['question']) ?><span class="tg"><?= icon('plus', 18) ?></span></summary>
          <div class="ans"><p><?= nl2br(e($f['answer'])) ?></p></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php page_footer(); ?>
