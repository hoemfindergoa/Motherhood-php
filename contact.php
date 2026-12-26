<?php
require __DIR__ . '/includes/bootstrap.php';

$formKey = 'contact-form';
process_form($formKey, 'contact', ['name', 'phone'], 'Thanks for reaching out! We will get back to you very soon.');
$topic = (string)($_GET['topic'] ?? '');

page_header(['title' => 'Contact Us', 'nav' => 'contact', 'description' => 'Contact Motherhood Preschool & Daycare — call ' . setting('phone') . ', email ' . setting('email') . ' or book a campus visit.']);
page_hero('Say Hello', ['Contact' => ''], "Questions about programs, daycare, admissions or a campus visit? We're here to help.", 'Contact us', 'kid-jump.webp');
?>

<section class="section" style="padding-top:30px">
  <div class="container contact-grid">
    <div>
      <div class="contact-cards">
        <a class="c-card" href="<?= e(tel_link(setting('phone'))) ?>" data-reveal><span class="prog-icon" style="--c:var(--green)"><?= icon('phone', 22) ?></span><div><h3>Call us</h3><p><?= e(setting('phone')) ?></p></div></a>
        <a class="c-card" href="mailto:<?= e(setting('email')) ?>" data-reveal style="--d:.06s"><span class="prog-icon" style="--c:var(--sky)"><?= icon('mail', 22) ?></span><div><h3>Email</h3><p style="word-break:break-all"><?= e(setting('email')) ?></p></div></a>
        <a class="c-card" href="#map" data-reveal style="--d:.12s"><span class="prog-icon" style="--c:var(--pink)"><?= icon('map-pin', 22) ?></span><div><h3>Visit us</h3><p><?= nl2br(e(setting('address'))) ?></p></div></a>
        <div class="c-card" data-reveal style="--d:.18s"><span class="prog-icon" style="--c:var(--accent)"><?= icon('clock', 22) ?></span><div><h3>Office timings</h3><p><?= e(setting('hours')) ?></p></div></div>
        <a class="c-card" href="<?= e(wa_link(setting('whatsapp'), 'Hi! I have a question about Motherhood Preschool.')) ?>" target="_blank" rel="noopener" data-reveal style="--d:.24s"><span class="prog-icon" style="--c:#25d366"><?= icon('whatsapp', 22) ?></span><div><h3>Quick chat</h3><p>Chat on WhatsApp for quick replies</p></div></a>
      </div>
      <h3 style="margin-top:30px" data-reveal>We can help with</h3>
      <div class="help-chips" data-reveal>
        <?php foreach (blocks('contact_help') as $h): ?>
          <a class="pill" href="?topic=<?= e(rawurlencode($h['title'])) ?>#<?= $formKey ?>"><?= icon($h['icon'] ?: 'check', 16) ?> <?= e($h['title']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="form-card" id="<?= $formKey ?>" data-reveal="right">
      <h2>Send us a message</h2>
      <p>We usually reply within one working day.</p>
      <?= form_success($formKey) ?>
      <?= form_errors($formKey) ?>
      <?= form_open($formKey) ?>
        <?= field('text', 'name', 'Your name', ['required' => true, 'icon' => 'user', 'form' => $formKey]) ?>
        <?= field('tel', 'phone', 'Phone number', ['required' => true, 'icon' => 'phone', 'form' => $formKey]) ?>
        <?= field('email', 'email', 'Email address', ['icon' => 'mail', 'form' => $formKey]) ?>
        <?= field('select', 'subject', 'Topic', ['options' => array_merge(array_column(blocks('contact_help'), 'title'), ['Franchise', 'Careers', 'Other']), 'empty' => 'Choose a topic', 'value' => old('subject', $topic), 'form' => $formKey]) ?>
        <?= field('select', 'center_id', 'Centre (optional)', ['options' => center_options(), 'empty' => 'Any / not sure', 'wide' => true, 'form' => $formKey]) ?>
        <?= field('textarea', 'message', 'Message', ['wide' => true, 'rows' => 4, 'form' => $formKey]) ?>
        <div class="form-actions"><button type="submit" class="btn btn-accent btn-lg">Send Message <?= icon('arrow-right', 18) ?></button></div>
      </form>
    </div>
  </div>
</section>

<section class="section-sm" id="map" style="padding-top:0">
  <div class="container">
    <?= section_head('Visit the campus', 'Find us on the', '', 'center', 'map') ?>
    <div class="map-frame" data-reveal><iframe src="<?= e(map_embed_src(setting('map_query'), 13)) ?>" title="Map of <?= e(setting('address')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
    <p class="center" style="margin-top:24px"><a class="btn btn-brand" href="<?= url('centers') ?>">See all centres <?= icon('arrow-right', 18) ?></a></p>
  </div>
</section>

<?php page_footer(); ?>
