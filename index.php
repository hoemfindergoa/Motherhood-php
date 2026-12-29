<?php
require __DIR__ . '/includes/bootstrap.php';

$programs = programs_list();
$centers = centers_list();
$featured = array_slice($centers, 0, 6);
$gallery = array_slice(rec_sort(rec_where('gallery', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'desc']), 0, 12);
$testimonials = rec_sort(rec_where('testimonials', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']);
$faqs = array_slice(rec_sort(rec_where('faqs', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']), 0, 6);
$posts = published_posts(3);
$why = blocks('why');
$slides = rec_sort(rec_where('slides', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']);
if (!$slides) {
    $slides = [['badge' => setting('hero_badge'), 'title' => setting('hero_title'), 'highlight' => setting('hero_highlight'), 'text' => setting('hero_text'),
        'image' => setting('hero_image'), 'btn1_text' => setting('hero_btn1'), 'btn1_link' => 'admission', 'btn2_text' => setting('hero_btn2'), 'btn2_link' => 'contact']];
}
$videos = array_slice(rec_sort(rec_where('videos', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'desc']), 0, 6);
$awards = rec_sort(rec_where('awards', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']);

page_header([
    'nav' => 'home',
    'body_class' => 'home',
    'jsonld' => [
        '@context' => 'https://schema.org', '@type' => 'Preschool', 'name' => setting('site_name'),
        'url' => full_url(), 'telephone' => setting('phone'), 'email' => setting('email'),
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => setting('address'), 'addressCountry' => 'IN'],
        'description' => setting('meta_description'),
    ],
]);
?>

<!-- ============ HERO SLIDER (Admin → Home Slides) ============ -->
<?php [$phc, $phs] = photo_bg('home_bg'); ?>
<section class="hero<?= $phc ?>"<?= $phs ?> data-parallax data-hero-slider>
  <?= doodles() ?>
  <?= butterflies('hero', 3) ?>
  <span class="bubble bb1"></span><span class="bubble bb2"></span><span class="bubble bb3"></span><span class="bubble bb4"></span><span class="bubble bb5"></span>
  <div class="hero-slides">
  <?php foreach ($slides as $si => $sl): ?>
    <div class="container hero-grid hero-slide<?= $si === 0 ? ' is-active' : '' ?>" data-slide<?= $si ? ' aria-hidden="true"' : '' ?>>
      <div class="hero-copy">
        <?php if ($sl['badge'] !== ''): ?><div class="hero-badge"><b>New</b> <?= e(tokens($sl['badge'])) ?></div><?php endif; ?>
        <<?= $si === 0 ? 'h1' : 'h2' ?> class="hero-title"><?= e(tokens($sl['title'])) ?> <span class="hl"><?= e(tokens($sl['highlight'])) ?></span><?= deco('squiggle', 'squiggle') ?></<?= $si === 0 ? 'h1' : 'h2' ?>>
        <p class="hero-text"><?= e(tokens($sl['text'])) ?></p>
        <div class="hero-cta">
          <?php if ($sl['btn1_text']): ?><a class="btn btn-accent btn-lg" href="<?= e(slide_link($sl['btn1_link'])) ?>"><?= e($sl['btn1_text']) ?> <?= icon('arrow-right', 18) ?></a><?php endif; ?>
          <?php if ($sl['btn2_text']): ?><a class="btn btn-light btn-lg" href="<?= e(slide_link($sl['btn2_link'])) ?>"><?= e($sl['btn2_text']) ?> <span class="play-dot"><?= icon('play', 12) ?></span></a><?php endif; ?>
        </div>
        <div class="hero-chips">
          <?php foreach (blocks('hero_chip') as $b): ?>
            <span class="hero-chip"><span style="background:<?= e($b['color'] ?: 'var(--green)') ?>"><?= icon($b['icon'] ?: 'check', 19) ?></span><?= e($b['title']) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="hero-visual">
        <div class="hero-ring" data-depth="8"></div>
        <div class="hero-disc"></div>
        <span class="hero-shadow"></span>
        <?= deco('star', 'twinkle t1') ?><?= deco('star', 'twinkle t2') ?><?= deco('star', 'twinkle t3') ?><?= deco('star', 'twinkle t4') ?>
        <img class="hero-kid" src="<?= e(img_src($sl['image'], 'img/kid-jump.webp')) ?>" alt="Happy child at Motherhood Preschool"<?= $si === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
        <?php if (!str_contains((string)$sl['btn1_link'], 'franchise')): ?><?= admission_stamp('as-hero') ?><?php endif; ?>
        <span class="hero-float hf-star" data-depth="26"><?= deco('star') ?></span>
        <span class="hero-float hf-gem" data-depth="-20"><?= deco('gem') ?></span>
        <span class="hero-float hf-plane" data-depth="14"><?= deco('plane') ?></span>
        <span class="hero-float hf-rainbow" data-depth="-12"><?= deco('rainbow') ?></span>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
  <?php if (count($slides) > 1): ?>
  <div class="hero-nav container">
    <button type="button" class="hn-btn" data-slide-prev aria-label="Previous slide"><?= icon('chevron-left', 22) ?></button>
    <div class="hero-dots"><?php foreach ($slides as $si => $_): ?><button type="button" class="<?= $si === 0 ? 'on' : '' ?>" data-slide-dot="<?= $si ?>" aria-label="Slide <?= $si + 1 ?>"><i></i></button><?php endforeach; ?></div>
    <button type="button" class="hn-btn" data-slide-next aria-label="Next slide"><?= icon('chevron-right', 22) ?></button>
  </div>
  <?php endif; ?>
</section>


<!-- ============ CENTRES TICKER ============ -->
<div class="ticker" aria-label="Our centres">
  <div class="ticker-track">
    <?php for ($loop = 0; $loop < 2; $loop++): foreach ($centers as $c): $cs = center_status($c['status']); ?>
      <a class="tick" href="<?= e(center_url($c)) ?>"<?= $loop ? ' aria-hidden="true" tabindex="-1"' : '' ?>><?= icon('map-pin', 16) ?> <?= e(center_title($c)) ?> <small class="<?= $cs['class'] ?>"><?= e($cs['label']) ?></small></a>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- ============ PROGRAMS ============ -->
<section class="section" style="padding-top:40px">
  <div class="container programs-grid">
    <div>
      <?= section_head('What we offer', setting('programs_title'), setting('programs_text'), 'left') ?>
      <div class="prog-list">
        <?php foreach ($programs as $i => $p): ?>
          <a class="prog-item" href="<?= url('programs') ?>#program-<?= (int)$p['id'] ?>" data-reveal style="--d:<?= $i * .06 ?>s">
            <?php if ($p['image']): ?><span class="prog-thumb" style="--c:<?= e($p['color']) ?>"><img src="<?= e(img_src($p['image'])) ?>" alt="" loading="lazy"></span><?php else: ?><span class="prog-icon" style="--c:<?= e($p['color']) ?>"><?= icon($p['icon'] ?: 'star', 26) ?></span><?php endif; ?>
            <span><h3><?= e($p['title']) ?></h3></span>
          </a>
        <?php endforeach; ?>
      </div>
      <a class="btn btn-brand" href="<?= url('programs') ?>" data-reveal>Explore All Programs <?= icon('arrow-right', 18) ?></a>
    </div>
    <div class="learn-card" data-reveal="right">
      <div style="position:relative;z-index:2">
        <h3><?= st('learning_title') ?> <span class="hl"><?= st('learning_highlight') ?></span></h3>
        <p><?= st('learning_text') ?></p>
        <a class="round-link" href="<?= url('about') ?>" aria-label="About our approach"><?= icon('arrow-right', 20) ?></a>
      </div>
      <img src="<?= e(img_src(setting('learning_image'), 'img/scene-art.svg')) ?>" alt="" loading="lazy"<?= setting('learning_image') === '' ? ' class="is-default"' : '' ?>>
    </div>
  </div>
</section>

<!-- ============ WHY CHOOSE US ============ -->
<section class="band on-dark why-band">
  <?= wave('wave-top') ?>
  <?= doodles() ?>
  <?= deco('rocket', 'rocket') ?>
  <?= butterflies('why', 5) ?>
  <?= petals(7) ?>
  <span class="why-heart h1" aria-hidden="true"><?= icon('heart', 22) ?></span><span class="why-heart h2" aria-hidden="true"><?= icon('heart', 16) ?></span><span class="why-heart h3" aria-hidden="true"><?= icon('star', 18) ?></span><span class="why-heart h4" aria-hidden="true"><?= icon('heart', 14) ?></span><span class="why-heart h5" aria-hidden="true"><?= icon('sparkles', 18) ?></span>
  <div class="container why-grid">
    <div class="why-visual" data-reveal="left">
      <div class="why-arc"></div>
      <span class="why-orbit" aria-hidden="true"><i class="o1" style="--c:#ff4f9a"><?= icon('heart', 18) ?></i><i class="o2" style="--c:#7bd35a"><?= icon('shield-check', 18) ?></i><i class="o3" style="--c:#ffb21d"><?= icon('star', 18) ?></i><i class="o4" style="--c:#27b6f5"><?= icon('smile', 18) ?></i></span>
      <img class="why-kid" src="<?= e(img_src(setting('why_image'), 'img/kid-boy-arms.webp')) ?>" alt="" loading="lazy">
    </div>
    <div>
      <h2 class="why-title" data-reveal><?= st('why_title') ?></h2>
      <p data-reveal><?= st('why_text') ?></p>
      <div class="why-list">
        <?php foreach ($why as $i => $w): ?>
          <div class="why-item<?= ($i === count($why) - 1 && count($why) % 2) ? ' wide' : '' ?>" data-reveal style="--d:<?= $i * .07 ?>s">
            <span class="prog-icon" style="--c:<?= e($w['color'] ?: 'var(--pink)') ?>"><?= icon($w['icon'] ?: 'star', 22) ?></span>
            <div><h3><?= e($w['title']) ?></h3><?php if ($w['body']): ?><p><?= e($w['body']) ?></p><?php endif; ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <a class="btn btn-light" href="<?= url('why-us') ?>" data-reveal>Learn More <?= icon('arrow-right', 18) ?></a>
    </div>
  </div>
  <?= cloud_edge('cloud-bottom') ?>
</section>

<!-- ============ HOLISTIC + ADMISSION BANNER ============ -->
<section class="holistic">
  <div class="container holistic-grid">
    <div style="padding-bottom:70px">
      <?= section_head('Growing the whole child', setting('holistic_title'), setting('holistic_text'), 'left') ?>
      <ul class="check-list">
        <?php foreach (blocks('holistic') as $i => $h): ?>
          <li data-reveal style="--d:<?= $i * .05 ?>s"><span><?= icon('check', 16) ?></span><?= e($h['title']) ?></li>
        <?php endforeach; ?>
      </ul>
      <a class="btn btn-brand" href="<?= url('about') ?>" data-reveal>Read More <?= icon('arrow-right', 18) ?></a>
    </div>
    <div class="holistic-visual" data-reveal="right">
      <?= deco('globe', 'globe') ?>
      <?= deco('flower', 'flower') ?>
      <img src="<?= e(img_src(setting('holistic_image'), 'img/kid-girl-stand.webp')) ?>" alt="" loading="lazy">
    </div>
  </div>
</section>
<div class="grass">
  <?= wave('wave-g') ?>
  <div class="container">
    <div class="banner-pill" data-reveal="zoom">
      <span class="bp-icon"><?= icon('graduation', 28) ?></span>
      <div><h3><?= st('banner_title') ?></h3><p><?= st('banner_text') ?></p></div>
      <a class="btn btn-brand" href="<?= url('admission') ?>">Enroll Now <?= icon('arrow-right', 18) ?></a>
    </div>
  </div>
</div>

<!-- ============ OUR SCHOOLS (state finder) ============ -->
<section class="section bg-soft finder-section" id="schools">
  <?= cloud_edge('cloud-top-soft') ?>
  <div class="container">
    <?= section_head('Our Schools', setting('centers_title'), setting('centers_text')) ?>
    <?= school_finder('all', 'centers', false) ?>
  </div>
</section>

<!-- ============ DAYCARE ============ -->
<section class="section">
  <div class="container split">
    <div class="media-deco" data-reveal="left">
      <div class="media-frame"><img src="<?= e(img_src(setting('daycare_image'), 'img/scene-daycare.svg')) ?>" alt="Daycare at Motherhood" loading="lazy"></div>
    </div>
    <div>
      <span class="eyebrow" data-reveal>Care+</span>
      <h2 data-reveal><?= st('daycare_title') ?></h2>
      <p class="sub-title" data-reveal><?= st('daycare_sub') ?></p>
      <p data-reveal style="color:var(--muted)"><?= st('daycare_text') ?></p>
      <div class="feature-grid">
        <?php foreach (blocks('daycare') as $i => $b): ?>
          <div class="feature" data-reveal style="--d:<?= $i * .07 ?>s">
            <span class="prog-icon" style="--c:<?= e($b['color'] ?: 'var(--brand)') ?>"><?= icon($b['icon'] ?: 'heart', 20) ?></span>
            <div><h3><?= e($b['title']) ?></h3><p><?= e($b['body']) ?></p></div>
          </div>
        <?php endforeach; ?>
      </div>
      <p style="margin-top:28px" data-reveal><a class="btn btn-pink" href="<?= url('contact') ?>?topic=Daycare">Ask About Daycare <?= icon('arrow-right', 18) ?></a></p>
    </div>
  </div>
</section>

<!-- ============ PHOTOS & VIDEOS ============ -->
<?php if ($gallery || $videos): ?>
<section class="section media-section">
  <div class="container">
    <?= section_head('Photos & Videos', 'Little moments,', 'A peek into the joyful days at Motherhood — classrooms, celebrations, art, music and play.', 'center', 'big smiles') ?>
    <div class="media-tabs" data-media-tabs data-reveal>
      <button type="button" class="on" data-media="photos"><?= icon('camera', 18) ?> Photos <b><?= count($gallery) ?></b></button>
      <button type="button" data-media="videos"><?= icon('video', 18) ?> Videos <b><?= count($videos) ?></b></button>
    </div>
    <div data-media-panel="photos">
      <div class="carousel" data-carousel data-autoplay="3800" data-reveal>
        <button type="button" class="car-btn car-prev" data-prev aria-label="Previous"><?= icon('chevron-left', 22) ?></button>
        <div class="carousel-track">
          <?php foreach ($gallery as $g): ?>
            <button type="button" class="g-item" data-lightbox="<?= e(img_src($g['image'])) ?>" data-caption="<?= e($g['title']) ?>">
              <img src="<?= e(img_src($g['image'])) ?>" alt="<?= e($g['title']) ?>" loading="lazy"><span><?= e($g['title']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <button type="button" class="car-btn car-next" data-next aria-label="Next"><?= icon('chevron-right', 22) ?></button>
      </div>
    </div>
    <div data-media-panel="videos" hidden>
      <?php if ($videos): ?>
        <div class="video-grid"><?php foreach ($videos as $i => $v): ?><?= video_tile($v, $i) ?><?php endforeach; ?></div>
      <?php else: ?>
        <div class="empty-state"><?= icon('video', 42) ?><h3>Videos coming soon</h3><p>Annual day, festivals and classroom moments will appear here.</p></div>
      <?php endif; ?>
    </div>
    <p class="center" style="margin-top:34px" data-reveal><a class="btn btn-brand" href="<?= url('gallery') ?>"><?= icon('image', 18) ?> Open Photos &amp; Videos</a></p>
  </div>
</section>
<?php endif; ?>

<!-- ============ AWARDS ============ -->
<?= awards_section($awards) ?>

<!-- ============ TESTIMONIALS ============ -->
<?php if ($testimonials): ?>
<section class="testi-band">
  <?= doodles() ?>
  <div class="container testi-grid">
    <div data-reveal="left">
      <span class="eyebrow eyebrow-light" style="color:#fff">Testimonials</span>
      <h2>What Parents Say About Us</h2>
      <div class="stars"><?php for ($i = 0; $i < 5; $i++) echo icon('star', 24); ?></div>
    </div>
    <div class="carousel" data-carousel data-autoplay="6500" data-reveal="right">
      <div class="carousel-track testi-track">
        <?php foreach ($testimonials as $t): ?>
          <div class="testi">
            <blockquote><?= icon('quote', 38) ?><?= e($t['message']) ?></blockquote>
            <div class="testi-person">
              <?php if ($t['photo']): ?><img src="<?= e(img_src($t['photo'])) ?>" alt=""><?php else: ?><span class="avatar"><?= e(mb_substr($t['name'], 0, 1)) ?></span><?php endif; ?>
              <div><b><?= e($t['name']) ?></b><small><?= e($t['role']) ?><?= $t['center'] ? ' · ' . e($t['center']) : '' ?></small></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (count($testimonials) > 1): ?>
      <div class="testi-nav"><button type="button" data-prev aria-label="Previous"><?= icon('arrow-left', 20) ?></button><button type="button" data-next aria-label="Next"><?= icon('arrow-right', 20) ?></button></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ FAQ ============ -->
<?php if ($faqs): ?>
<section class="section">
  <div class="container faq-grid">
    <div class="faq-aside">
      <?= section_head('Parent FAQ', 'Questions parents', '', 'left', 'often ask') ?>
      <p style="color:var(--muted)" data-reveal>Everything you need to know about programs, safety, timings and admissions. Can't find your answer? We're happy to help.</p>
      <div class="faq-card" data-reveal>
        <?= doodles() ?>
        <h3>Still have questions?</h3>
        <p>Talk to our admissions team or visit a centre near you.</p>
        <a class="btn btn-accent" href="<?= e(tel_link(setting('phone'))) ?>"><?= icon('phone', 18) ?> <?= e(setting('phone')) ?></a>
      </div>
    </div>
    <div class="faq-list">
      <?php foreach ($faqs as $i => $f): ?>
        <details class="faq" data-reveal style="--d:<?= $i * .05 ?>s"<?= $i === 0 ? ' open' : '' ?>>
          <summary><span class="q">Q</span><?= e($f['question']) ?><span class="tg"><?= icon('plus', 18) ?></span></summary>
          <div class="ans"><p><?= nl2br(e($f['answer'])) ?></p></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ LATEST NEWS ============ -->
<?php if ($posts): ?>
<section class="section bg-soft" style="padding-top:90px">
  <div class="container">
    <?= section_head('From our blog', 'Latest', 'Tips, ideas and stories for parents of little learners.', 'center', 'News') ?>
    <div class="posts-mini">
      <?php foreach ($posts as $i => $p): ?><?= post_card($p, 'mini', $i) ?><?php endforeach; ?>
    </div>
    <p class="center" style="margin-top:36px" data-reveal><a class="btn btn-outline" href="<?= url('blog') ?>">View All Articles <?= icon('arrow-right', 18) ?></a></p>
  </div>
</section>
<?php endif; ?>

<!-- ============ CTA ============ -->
<section class="cta-section">
  <div class="container cta-wrap">
    <img class="cta-kid" src="<?= e(img_src(setting('cta_image'), 'img/kid-boy-point.webp')) ?>" alt="" loading="lazy" data-reveal="left">
    <div class="cta-blob" data-reveal="zoom">
      <?= deco('star', 'cta-star a') ?><?= deco('star', 'cta-star b') ?>
      <div>
        <h2><?= st('cta_title') ?></h2>
        <p><?= st('cta_text') ?></p>
      </div>
      <a class="btn btn-lg" href="<?= url('admission') ?>">Enroll Now <?= icon('arrow-right', 18) ?></a>
    </div>
  </div>
</section>

<?php
/* ===== POPUP BANNER (shows for 10 seconds, works on mobile too) =====
   Change the file name below. Image or video both work, e.g.
   popup/1.mp4   popup/1.jpg   popup/banner.png                         */
$popup = 'popup/1.mp4';

if (is_file(__DIR__ . '/' . $popup)):
    $is_video = in_array(strtolower(pathinfo($popup, PATHINFO_EXTENSION)), ['mp4', 'webm']);
    $src = $popup . '?v=' . filemtime(__DIR__ . '/' . $popup);
?>
<div id="ldPopup" class="ld-popup" role="dialog" aria-modal="true">
  <div class="ld-popup-box">
    <button type="button" class="ld-popup-close" aria-label="Close">&times;</button>
    <?php if ($is_video): ?>
      <video src="<?= $src ?>" autoplay muted playsinline webkit-playsinline loop preload="auto"></video>
    <?php else: ?>
      <img src="<?= $src ?>" alt="Little Dreamers at Cambridge">
    <?php endif; ?>
    <div class="ld-popup-timer"><span></span></div>
  </div>
</div>
<style>
.ld-popup{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(10,20,15,.75);opacity:0;visibility:hidden;transition:opacity .4s,visibility .4s;-webkit-tap-highlight-color:transparent}
.ld-popup.show{opacity:1;visibility:visible}
.ld-popup-box{position:relative;width:auto;max-width:min(720px,94vw);border-radius:22px;overflow:hidden;background:#fff;box-shadow:0 30px 80px rgba(0,0,0,.45);transform:scale(.7);transition:transform .55s cubic-bezier(.22,1.5,.36,1)}
.ld-popup.show .ld-popup-box{transform:none}
.ld-popup-box img,.ld-popup-box video{display:block;width:auto;height:auto;max-width:100%;max-height:85vh;max-height:85dvh;margin:auto;object-fit:contain;background:#000}
.ld-popup-box img{background:#fff}
.ld-popup-close{position:absolute;top:10px;right:10px;z-index:2;width:42px;height:42px;border:0;border-radius:50%;background:#fff;color:#173d2a;font-size:30px;line-height:40px;cursor:pointer;box-shadow:0 6px 16px rgba(0,0,0,.3);touch-action:manipulation}
.ld-popup-timer{height:6px;background:#e7efe9}
.ld-popup-timer span{display:block;height:100%;background:linear-gradient(90deg,#2e9d4f,#ffd43b,#e8434b);transform-origin:left}
.ld-popup.show .ld-popup-timer span{animation:ldPopupTime 10s linear forwards}
@keyframes ldPopupTime{from{transform:scaleX(1)}to{transform:scaleX(0)}}
body.ld-popup-open{overflow:hidden}

/* ---- mobile phones ---- */
@media (max-width:640px){
  .ld-popup{padding:12px}
  .ld-popup-box{max-width:100%;width:100%;border-radius:16px}
  .ld-popup-box img,.ld-popup-box video{width:100%;max-height:78vh;max-height:78dvh}
  .ld-popup-close{top:8px;right:8px;width:46px;height:46px;font-size:32px;line-height:44px}
}
</style>
<script>
(function () {
  var p = document.getElementById('ldPopup'), v = p.querySelector('video'), t;
  function close() {
    p.classList.remove('show'); document.body.classList.remove('ld-popup-open');
    clearTimeout(t); if (v) v.pause();
    setTimeout(function () { p.remove(); }, 450);
  }
  window.addEventListener('load', function () {
    setTimeout(function () {
      p.classList.add('show'); document.body.classList.add('ld-popup-open');
      if (v) { var pr = v.play(); if (pr && pr.catch) pr.catch(function () {}); }
      t = setTimeout(close, 10000);            // 10 seconds
    }, 600);
  });
  p.querySelector('.ld-popup-close').addEventListener('click', close);
  p.addEventListener('click', function (e) { if (e.target === p) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
</script>
<?php endif; ?>

<?php page_footer(); ?>
