<?php
require __DIR__ . '/includes/bootstrap.php';

$formKey = 'career-form';
process_form($formKey, 'career', ['name', 'phone', 'position'], 'Thank you for applying! Our team will review your details and contact you if there is a suitable opening.');

page_header(['title' => 'Careers', 'nav' => 'career', 'description' => setting('career_text')]);
page_hero(setting('career_title'), ['Careers' => ''], setting('career_text'), 'Join our team', 'kid-boy-arms.webp');
?>

<section class="section" style="padding-top:30px">
  <div class="container">
    <div class="card-grid">
      <?php foreach (blocks('career_perk') as $i => $b): ?>
        <div class="info-card" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>;--d:<?= $i * .08 ?>s" data-reveal>
          <span class="prog-icon" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>"><?= icon($b['icon'] ?: 'star', 24) ?></span>
          <h3><?= e($b['title']) ?></h3><p><?= e($b['body']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section bg-soft">
  <div class="container contact-grid">
    <div>
      <?= section_head('Open roles', 'We are', 'Send your details for any of these roles and our team will be in touch.', 'left', 'hiring') ?>
      <ul class="doc-list">
        <?php foreach (lines(setting('career_positions')) as $i => $pos): ?>
          <li data-reveal style="--d:<?= $i * .05 ?>s"><span><?= icon('briefcase', 18) ?></span><?= e($pos) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="form-card" id="<?= $formKey ?>" data-reveal="right">
      <h2>Apply now</h2>
      <p>Share a few details — no long forms.</p>
      <?= form_success($formKey) ?>
      <?= form_errors($formKey) ?>
      <?= form_open($formKey) ?>
        <?= field('text', 'name', 'Full name', ['required' => true, 'icon' => 'user', 'form' => $formKey]) ?>
        <?= field('tel', 'phone', 'Phone number', ['required' => true, 'icon' => 'phone', 'form' => $formKey]) ?>
        <?= field('email', 'email', 'Email address', ['icon' => 'mail', 'form' => $formKey]) ?>
        <?= field('text', 'city', 'City', ['icon' => 'map-pin', 'form' => $formKey]) ?>
        <?= field('select', 'position', 'Position', ['required' => true, 'options' => lines(setting('career_positions')), 'empty' => 'Choose a role', 'form' => $formKey]) ?>
        <?= field('text', 'experience', 'Experience', ['placeholder' => 'e.g. 3 years as preschool teacher', 'form' => $formKey]) ?>
        <?= field('url', 'link', 'Link to your CV (Google Drive, LinkedIn…)', ['wide' => true, 'icon' => 'external', 'placeholder' => 'https://', 'form' => $formKey]) ?>
        <?= field('textarea', 'message', 'Tell us about yourself', ['wide' => true, 'rows' => 3, 'form' => $formKey]) ?>
        <div class="form-actions"><button type="submit" class="btn btn-accent btn-lg">Submit Application <?= icon('arrow-right', 18) ?></button></div>
      </form>
    </div>
  </div>
</section>

<?php page_footer(); ?>
