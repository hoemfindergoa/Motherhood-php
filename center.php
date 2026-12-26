<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = (string)($_GET['slug'] ?? '');
$c = $slug !== '' ? rec_first('centers', fn($r) => $r['slug'] === $slug && (int)$r['is_active'] === 1) : null;
if (!$c) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$isOpen = $c['status'] === 'admission_open';
$title = center_title($c);
$formKey = 'apply';
process_form($formKey, $isOpen ? 'admission' : 'interest', ['name', 'phone'], $isOpen
    ? 'Thank you! Your admission application for ' . $title . ' has been received. Our team will call you within 24 hours.'
    : 'Thank you! You are registered for ' . $title . '. We will call you first as soon as admissions open.');

$phones = phone_list((string)$c['phone']);
$callPhone = $phones[0] ?? setting('phone');
$whatsapp = $c['whatsapp'] ?: ($phones[0] ?? setting('whatsapp'));
// header, top strip, footer and WhatsApp button on this page use the school's own number
if ($phones) {
    page_contact($phones[0], $c['whatsapp'] ?: $phones[0]);
}
$timings = $c['timings'] ?: ($isOpen ? setting('hours') : '');
$mapQ = center_map_query($c);
$programNames = lines($c['programs']);
$allPrograms = programs_list();
$classOptions = $programNames ?: array_column($allPrograms, 'title');
$facilities = lines($c['facilities']);
$gallery = lines($c['gallery']);
foreach (rec_sort(rec_where('gallery', fn($g) => (int)$g['center_id'] === (int)$c['id'] && (int)$g['is_active'] === 1), ['sort_order' => 'asc']) as $g) {
    $gallery[] = $g['image'];
}
$videos = rec_where('videos', fn($v) => (int)$v['center_id'] === (int)$c['id'] && (int)$v['is_active'] === 1);
$location = center_location($c);
$nearby = array_slice(rec_sort(
    rec_where('centers', fn($r) => (int)$r['is_active'] === 1 && (int)$r['id'] !== (int)$c['id']),
    [[fn($r) => $r['state'] === $c['state'] ? 0 : 1, 'asc'], [fn($r) => $r['status'] === 'admission_open' ? 0 : 1, 'asc'], 'sort_order' => 'asc']
), 0, 3);
$statusLabel = center_status($c['status'])['label'];

$metaTitle = $c['meta_title'] ?: (setting('brand_short') . ' Preschool & Daycare ' . $c['name'] . ' | ' . $statusLabel . ($isOpen ? ' ' . date('Y') : ''));
$metaDesc = $c['meta_description'] ?: ($isOpen
    ? 'Admissions open at ' . $title . ', ' . $location . '. Play Group, Nursery, LKG, UKG and Daycare. Apply online in 1 minute.'
    : $title . ' is opening shortly in ' . $location . '. Register your interest for Play Group, Nursery, LKG, UKG and Daycare.');

$jsonld = [
    '@context' => 'https://schema.org', '@type' => 'Preschool', 'name' => $title,
    'url' => full_url('centers/' . $c['slug']), 'telephone' => $callPhone,
    'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $c['address'], 'addressLocality' => $c['city'],
        'addressRegion' => $c['state'], 'postalCode' => $c['pincode'], 'addressCountry' => 'IN']),
    'parentOrganization' => ['@type' => 'Organization', 'name' => setting('site_name'), 'url' => full_url()],
];
if ($c['latitude'] !== null && $c['latitude'] !== '') {
    $jsonld['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$c['latitude'], 'longitude' => (float)$c['longitude']];
}

page_header(['full_title' => $metaTitle, 'description' => $metaDesc, 'nav' => 'centers', 'jsonld' => $jsonld,
    'image' => $c['cover_image'] ? img_src($c['cover_image']) : null]);
?>

<section class="page-hero center-hero">
  <?= doodles() ?>
  <?= butterflies('hero', 3) ?>
  <span class="ch-fly fl1" aria-hidden="true"><?= deco('star') ?></span>
  <span class="ch-fly fl2" aria-hidden="true"><?= deco('plane') ?></span>
  <span class="ch-fly fl3" aria-hidden="true"><?= deco('gem') ?></span>
  <span class="ch-balloon bl1" aria-hidden="true"></span><span class="ch-balloon bl2" aria-hidden="true"></span>
  <div class="container page-hero-inner">
    <div class="ch-grid">
      <div>
        <nav class="crumbs" aria-label="Breadcrumb" data-reveal>
          <a href="<?= url() ?>"><?= icon('home', 15) ?> Home</a><span><?= icon('chevron-right', 14) ?></span>
          <a href="<?= url('centers') ?>">Our Schools</a><span><?= icon('chevron-right', 14) ?></span>
          <a href="<?= url('centers') ?>?state=<?= e(rawurlencode((string)$c['state'])) ?>#finder"><?= e($c['state']) ?></a>
        </nav>
        <div data-reveal style="margin-top:18px"><?= status_badge($c['status']) ?></div>
        <p class="brand-line" data-reveal><?= e(setting('site_name')) ?></p>
        <h1 data-reveal style="--d:.06s"><?= e($c['name']) ?></h1>
        <p class="ch-meta ch-pop" data-reveal style="--d:.12s">
          <span><?= icon('map-pin', 18) ?> <?= e($location) ?></span>
          <?php if ($c['capacity']): ?><span><?= icon('users', 18) ?> <?= e($c['capacity']) ?></span><?php endif; ?>
          <?php if (!$isOpen && $c['opening_date']): ?><span><?= icon('calendar', 18) ?> Opening <?= e($c['opening_date']) ?></span><?php endif; ?>
        </p>
        <div class="ch-cta" data-reveal style="--d:.18s">
          <a class="btn <?= $isOpen ? 'btn-accent' : 'btn-soon' ?> btn-lg btn-pulse" href="#apply"><?= $isOpen ? 'Apply for Admission' : 'Register Interest' ?> <?= icon($isOpen ? 'arrow-right' : 'bell', 18) ?></a>
          <a class="btn btn-ghost btn-lg" href="<?= e(tel_link($callPhone)) ?>"><?= icon('phone', 18) ?> <?= e($callPhone) ?></a>
        </div>
      </div>
      <div class="ch-photo-wrap" data-reveal="zoom">
        <span class="ch-ring" aria-hidden="true"></span>
        <div class="ch-photo"><img src="<?= e(img_src($c['cover_image'], school_default_image(!$isOpen))) ?>" alt="<?= e($title) ?>"></div>
        <span class="ch-badge b1"><?= icon('shield-check', 16) ?> Safe &amp; Caring</span>
        <?php if ($isOpen): ?><span class="ch-badge b2"><?= icon('star', 16) ?> Seats Filling Fast</span><?php else: ?><span class="ch-badge b2 soon"><?= icon('clock', 16) ?> Opening Soon</span><?php endif; ?>
      </div>
    </div>
  </div>
  <?= wave('wave-bottom') ?>
</section>

<section class="section" style="padding-top:0">
  <div class="container center-body">
    <div>
      <div class="panel apply-panel <?= $isOpen ? 'is-open' : 'is-soon' ?>" id="<?= $formKey ?>" data-reveal>
        <?php if ($isOpen): ?>
          <div class="ap-head"><span class="ap-ico"><?= icon('file-pen', 24) ?></span><div><h2>Apply for Admission</h2><p>Fill in this short form. Our <?= e($c['name']) ?> team will call you within 24 hours.</p></div></div>
        <?php else: ?>
          <div class="ap-head"><span class="ap-ico"><?= icon('bell', 24) ?></span><div><h2>Opening Shortly — Register Your Interest</h2><p>This school is opening soon. Leave your details and we'll call you first when admissions open.</p></div></div>
        <?php endif; ?>
        <?= form_success($formKey) ?>
        <?= form_errors($formKey) ?>
        <?= form_open($formKey) ?>
          <input type="hidden" name="center_id" value="<?= (int)$c['id'] ?>">
          <input type="hidden" name="city" value="<?= e($c['city']) ?>">
          <input type="hidden" name="state" value="<?= e($c['state']) ?>">
          <?= field('text', 'name', 'Parent name', ['required' => true, 'icon' => 'user', 'placeholder' => 'Your full name', 'form' => $formKey]) ?>
          <?= field('tel', 'phone', 'Mobile number', ['required' => true, 'icon' => 'phone', 'placeholder' => '10-digit mobile', 'form' => $formKey]) ?>
          <?= field('email', 'email', 'Email (optional)', ['icon' => 'mail', 'placeholder' => 'you@example.com', 'form' => $formKey]) ?>
          <?= field('select', 'program', 'Class', ['options' => $classOptions, 'empty' => 'Choose a class', 'form' => $formKey]) ?>
          <?= field('text', 'child_name', "Child's name", ['icon' => 'smile', 'form' => $formKey]) ?>
          <?= field('textarea', 'message', 'Message (optional)', ['wide' => true, 'rows' => 2, 'form' => $formKey]) ?>
          <div class="form-actions">
            <button type="submit" class="btn <?= $isOpen ? 'btn-brand' : 'btn-soon' ?> btn-lg"><?= $isOpen ? 'Submit Application' : 'Register Interest' ?> <?= icon('send', 18) ?></button>
            <small><?= icon('lock', 14) ?> Your details are only shared with Motherhood.</small>
          </div>
        </form>
      </div>

      <div class="panel" data-reveal>
        <span class="eyebrow">About this school</span>
        <h2><?= $isOpen ? 'A warm start in ' . e($c['name']) : 'Coming soon to ' . e($c['name']) ?></h2>
        <div class="prose"><?= $c['description'] ?: '<p>' . e($c['short_desc']) . '</p>' ?></div>
      </div>

      <?php if ($programNames): ?>
      <div class="panel" data-reveal>
        <span class="eyebrow">Classes offered</span>
        <h2>Programs at this school</h2>
        <div class="cp-grid">
          <?php $pi = 0; foreach ($allPrograms as $p): if (!in_array($p['title'], $programNames, true)) continue; ?>
            <a class="cp-card" href="<?= url('programs') ?>#program-<?= (int)$p['id'] ?>" style="--c:<?= e($p['color']) ?>;--d:<?= ($pi++) * .08 ?>s" data-reveal="zoom">
              <span class="cp-img"><?php if ($p['image']): ?><img src="<?= e(img_src($p['image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy"><?php else: ?><?= icon($p['icon'] ?: 'star', 44) ?><?php endif; ?></span>
              <span class="cp-txt"><b><?= e($p['title']) ?></b></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($facilities): ?>
      <div class="panel" data-reveal>
        <span class="eyebrow">Facilities</span>
        <h2>What you'll find here</h2>
        <ul class="check-list pop-list"><?php foreach ($facilities as $fi => $f): ?><li style="--i:<?= $fi ?>"><span><?= icon('check', 16) ?></span><?= e($f) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>

      <?php if ($gallery || $videos): ?>
      <div class="panel" data-reveal>
        <span class="eyebrow">Photos &amp; videos</span>
        <h2>Inside <?= e($title) ?></h2>
        <div class="gallery-grid">
          <?php foreach ($videos as $v): ?><?= video_tile($v) ?><?php endforeach; ?>
          <?php foreach ($gallery as $g): ?>
            <button type="button" class="g-item" data-lightbox="<?= e(img_src($g)) ?>" data-caption="<?= e($title) ?>"><img src="<?= e(img_src($g)) ?>" alt="<?= e($title) ?> photo" loading="lazy"></button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="panel center-map" id="map" data-reveal>
        <span class="eyebrow">Location</span>
        <h2>Find us on the map</h2>
        <p style="color:var(--muted)"><?= icon('map-pin', 16) ?> <?= e($c['address'] ?: $location) ?></p>
        <div class="map-frame"><iframe src="<?= e(map_embed_src($mapQ, $c['address'] ? 15 : 13)) ?>" title="Map of <?= e($title) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
        <div class="map-actions">
          <a class="btn btn-brand btn-sm" href="<?= e(map_directions_link($mapQ)) ?>" target="_blank" rel="noopener"><?= icon('navigation', 16) ?> Get Directions</a>
          <a class="btn btn-outline btn-sm" href="https://www.google.com/maps/search/?api=1&query=<?= e(rawurlencode($mapQ)) ?>" target="_blank" rel="noopener"><?= icon('external', 16) ?> Open in Google Maps</a>
        </div>
      </div>
    </div>

    <aside class="sticky-side">
      <div class="panel contact-card" data-reveal="right">
        <h3>Contact this school</h3>
        <ul class="cc-list">
          <?php if ($c['head_name']): ?><li><span class="prog-icon" style="--c:var(--violet)"><?= icon('user', 18) ?></span><div><small>School head</small><b><?= e($c['head_name']) ?></b></div></li><?php endif; ?>
          <li><span class="prog-icon" style="--c:var(--pink)"><?= icon('map-pin', 18) ?></span><div><small>Address</small><b><?= $c['address'] ? nl2br(e($c['address'])) : '<span class="muted">Will be shared soon</span>' ?></b></div></li>
          <li><span class="prog-icon" style="--c:var(--green)"><?= icon('phone', 18) ?></span><div><small><?= $phones ? 'Phone' : 'Admissions helpline' ?></small><?php foreach ($phones ?: [setting('phone')] as $p): ?><a href="<?= e(tel_link($p)) ?>"><?= e($p) ?></a><?php endforeach; ?></div></li>
          <?php if ($c['email']): ?><li><span class="prog-icon" style="--c:var(--sky)"><?= icon('mail', 18) ?></span><div><small>Email</small><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></div></li><?php endif; ?>
          <?php if ($timings): ?><li><span class="prog-icon" style="--c:var(--accent)"><?= icon('clock', 18) ?></span><div><small><?= $c['timings'] ? 'Timings' : 'Office timings' ?></small><b><?= e($timings) ?></b></div></li><?php endif; ?>
        </ul>
        <div class="map-actions">
          <a class="btn btn-sm" style="--bg:#25d366" href="<?= e(wa_link($whatsapp, 'Hi! I would like to know about admission at ' . $title . '.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> WhatsApp</a>
          <a class="btn btn-outline btn-sm" href="<?= e(map_directions_link($mapQ)) ?>" target="_blank" rel="noopener"><?= icon('navigation', 16) ?> Directions</a>
        </div>
      </div>
      <?php if ($nearby): ?>
      <div class="panel" data-reveal="right">
        <h3>More Motherhood schools</h3>
        <ul class="side-list">
          <?php foreach ($nearby as $n): ?>
            <li><a href="<?= e(center_url($n)) ?>"><img src="<?= e(img_src($n['cover_image'], school_default_image($n['status'] !== 'admission_open'))) ?>" alt="" loading="lazy"><span><?= e($n['name']) ?><br><?= status_badge($n['status'], 'badge-sm') ?></span></a></li>
          <?php endforeach; ?>
        </ul>
        <a class="read-more" style="margin-top:14px" href="<?= url('centers') ?>?state=<?= e(rawurlencode((string)$c['state'])) ?>#finder">All schools in <?= e($c['state']) ?> <?= icon('arrow-right', 15) ?></a>
      </div>
      <?php endif; ?>
    </aside>
  </div>
</section>

<?php page_footer(); ?>
