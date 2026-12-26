<?php
require __DIR__ . '/includes/bootstrap.php';

$formKey = 'franchise-form';
$budgets = lines(setting('franchise_budgets'));
if (is_post() && ($_POST['_form'] ?? '') === $formKey) {
    $mi = (int)($_POST['fr_model'] ?? -1);
    if (isset($budgets[$mi])) {
        $_POST['budget'] = $budgets[$mi];
        $_POST['program'] = trim(explode('(', $budgets[$mi])[0]);
    }
}
process_form($formKey, 'franchise', ['name', 'phone', 'city'], 'Thank you for your interest in a Motherhood franchise! Our partnership team will call you within 24–48 hours and share the brochure.');

$centers = centers_list();
$models = blocks('franchise_model');
$faqs = blocks('franchise_faq');
$nStates = count(array_unique(array_filter(array_column($centers, 'state'))));

page_header([
    'title' => 'Preschool & Daycare Franchise — Zero Royalty',
    'nav' => 'franchise',
    'description' => 'Start a Motherhood Preschool & Daycare franchise with a zero royalty model. Playway (₹5–6 Lakh) and Montessori (₹6–7 Lakh) formats with setup, branding, curriculum, teacher training, marketing and admission support.',
]);
?>

<?php [$phc, $phs] = photo_bg('franchise_image'); ?>
<section class="fr-hero<?= $phc ?>"<?= $phs ?>>
  <?= butterflies('hero', 3) ?>
  <?= doodles() ?>
  <span class="bubble bb1"></span><span class="bubble bb2"></span><span class="bubble bb3"></span>
  <div class="container fr-grid">
    <div class="fr-copy">
      <span class="adm-pill" data-reveal><?= icon('handshake', 16) ?> Franchise Opportunity</span>
      <h1 data-reveal style="--d:.06s"><?= st('franchise_title') ?></h1>
      <p class="adm-lead" data-reveal style="--d:.12s"><?= st('franchise_text') ?></p>
      <div class="fr-chips" data-reveal style="--d:.18s">
        <span><?= icon('percent', 16) ?> Zero monthly royalty</span>
        <span><?= icon('rocket', 16) ?> Setup to first batch</span>
        <?php foreach ($budgets as $b): ?><span class="m"><?= icon('school', 16) ?> <?= e($b) ?></span><?php endforeach; ?>
      </div>
    </div>

    <div class="fr-form-card" id="<?= $formKey ?>" data-reveal="zoom">
      <div class="ffc-head"><span class="ap-ico"><?= icon('handshake', 24) ?></span><div><h2>Franchise Enquiry</h2><p>Our team will call you within 24–48 hours</p></div></div>
      <?= form_success($formKey) ?>
      <?= form_errors($formKey) ?>
      <?= form_open($formKey) ?>
        <?php if ($budgets): ?>
        <div class="field field-wide"><label>Franchise model <em>*</em></label>
          <div class="model-pick">
            <?php foreach ($budgets as $i => $b): $parts = explode('(', $b, 2); ?>
              <label><input type="radio" name="fr_model" value="<?= $i ?>" required<?= (string)($_SESSION['old']['budget'] ?? '') === $b ? ' checked' : '' ?>><span><b><?= e(trim($parts[0])) ?></b><?php if (isset($parts[1])): ?><em><?= e(rtrim($parts[1], ')')) ?></em><?php endif; ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <?= field('text', 'name', 'Full name', ['required' => true, 'icon' => 'user', 'form' => $formKey]) ?>
        <?= field('tel', 'phone', 'Mobile number', ['required' => true, 'icon' => 'phone', 'form' => $formKey]) ?>
        <?= field('email', 'email', 'Email', ['icon' => 'mail', 'form' => $formKey]) ?>
        <?= field('text', 'city', 'City / location', ['required' => true, 'icon' => 'map-pin', 'form' => $formKey]) ?>
        <?= field('select', 'state', 'State', ['options' => states_list(), 'empty' => 'Select state', 'form' => $formKey]) ?>
        <?= field('select', 'property', 'Property', ['options' => ['I own a property', 'I will rent / lease', 'Not decided yet'], 'empty' => 'Select an option', 'form' => $formKey]) ?>
        <?= field('textarea', 'message', 'Message (optional)', ['wide' => true, 'rows' => 2, 'form' => $formKey]) ?>
        <div class="form-actions"><button type="submit" class="btn btn-accent btn-lg btn-block">Send Enquiry <?= icon('send', 18) ?></button></div>
      </form>
    </div>
  </div>
  <?= wave('wave-bottom') ?>
</section>




<section class="section" style="padding-top:40px">
  <div class="container">
    <?= section_head('Support', 'Everything you need to', 'From the first brick to your first batch — you are never on your own.', 'center', 'launch & grow') ?>
    <div class="card-grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
      <?php foreach (blocks('franchise_support') as $i => $b): ?>
        <div class="info-card" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>;--d:<?= ($i % 3) * .08 ?>s" data-reveal>
          <span class="prog-icon" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>"><?= icon($b['icon'] ?: 'star', 24) ?></span>
          <h3><?= e($b['title']) ?></h3><p><?= e($b['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>



<section class="section bg-soft">
  <div class="container">
    <?= section_head('Process', 'Your journey to', '', 'center', 'opening day') ?>
    <div class="steps">
      <?php $cols = ['#ff4f9a', '#ffb21d', '#27b6f5', '#7bd35a']; foreach (blocks('franchise_step') as $i => $s): ?>
        <div class="step" data-reveal style="--d:<?= $i * .1 ?>s">
          <span class="prog-icon" style="--c:<?= e($s['color'] ?: $cols[$i % 4]) ?>"><?= icon($s['icon'] ?: 'star', 32) ?></span>
          <h3><?= e($s['title']) ?></h3><p><?= e($s['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($faqs): ?>
<section class="section">
  <div class="container" style="max-width:900px">
    <?= section_head('FAQs', 'Franchise', '', 'center', 'questions') ?>
    <div class="faq-list">
      <?php foreach ($faqs as $i => $f): ?>
        <details class="faq" data-reveal style="--d:<?= $i * .05 ?>s"<?= $i === 0 ? ' open' : '' ?>>
          <summary><span class="q">Q</span><?= e($f['title']) ?><span class="tg"><?= icon('plus', 18) ?></span></summary>
          <div class="ans"><p><?= nl2br(e($f['body'])) ?></p></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section bg-soft">
  <div class="container">
    <?= section_head('Our network', 'Growing', 'Motherhood is partnering across India. Here is where we are today.', 'center', 'every year') ?>
    <div class="network-chips">
      <?php foreach ($centers as $i => $c): ?>
        <a class="tick" href="<?= e(center_url($c)) ?>" data-reveal style="--d:<?= min($i, 10) * .04 ?>s"><?= icon('map-pin', 16) ?> <?= e($c['name']) ?> <small class="<?= center_status($c['status'])['class'] ?>"><?= e(center_status($c['status'])['label']) ?></small></a>
      <?php endforeach; ?>
    </div>
    <p class="center" style="margin-top:34px"><a class="btn btn-accent btn-lg" href="#<?= $formKey ?>">Start Your Motherhood Journey <?= icon('arrow-right', 18) ?></a></p>
  </div>
</section>

<?php page_footer(); ?>
