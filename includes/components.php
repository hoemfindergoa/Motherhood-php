<?php
/**
 * Re-usable front-end pieces: page header/footer, decorations, cards, form fields.
 */

function st(string $key): string
{
    return e(tokens(setting($key)));
}

/** All menu items with their default label and link. Order / labels / visibility are edited in Admin → Header Menu. */
function menu_defaults(): array
{
    return [
        'home' => ['Home', ''],
        'about' => ['About Us', 'about'],
        'programs' => ['Programs', 'programs'],
        'admission' => ['Admissions', 'admission'],
        'centers' => ['Our Schools', 'centers'],
        'franchise' => ['Franchise', 'franchise'],
        'gallery' => ['Photos & Videos', 'gallery'],
        'blog' => ['Blog', 'blog'],
        'why-us' => ['Why Us', 'why-us'],
        'parents' => ['Parents Corner', 'parents'],
        'career' => ['Careers', 'career'],
        'contact' => ['Contact', 'contact'],
        'privacy' => ['Privacy Policy', 'privacy-policy'],
    ];
}

/** Saved menu: [['key' => .., 'label' => .., 'show' => 'main'|'more'|'hide'], ...] */
function menu_config(): array
{
    $defaultPlace = ['home' => 'main', 'about' => 'main', 'programs' => 'main', 'admission' => 'main', 'centers' => 'main', 'franchise' => 'main', 'gallery' => 'more', 'blog' => 'main'];
    $saved = json_decode(setting('menu_json'), true);
    $out = [];
    if (is_array($saved)) {
        foreach ($saved as $it) {
            if (isset(menu_defaults()[$it['key'] ?? ''])) {
                $out[$it['key']] = ['key' => $it['key'], 'label' => (string)($it['label'] ?? ''), 'show' => in_array($it['show'] ?? '', ['main', 'more', 'hide'], true) ? $it['show'] : 'main'];
            }
        }
    }
    foreach (menu_defaults() as $k => [$label]) {
        $out[$k] ??= ['key' => $k, 'label' => '', 'show' => $defaultPlace[$k] ?? 'more'];
    }
    return array_values($out);
}

function nav_items(): array
{
    $defs = menu_defaults();
    $main = [];
    $more = [];
    foreach (menu_config() as $it) {
        $label = $it['label'] !== '' ? $it['label'] : $defs[$it['key']][0];
        if ($it['show'] === 'main') {
            $main[$it['key']] = [$label, $defs[$it['key']][1]];
        } elseif ($it['show'] === 'more') {
            $more[$it['key']] = [$label, $defs[$it['key']][1]];
        }
    }
    if ($more) {
        $main['more'] = [setting('menu_more_label', 'More'), null, $more];
    }
    return $main;
}

/** Custom colours / font / roundness from Admin → Site Settings → Colours & Theme. */
function theme_style_tag(): string
{
    $css = '';
    $hex = fn($v) => preg_match('/^#[0-9a-f]{6}$/i', trim($v)) ? strtolower(trim($v)) : '';
    if ($b = $hex(setting('brand_color'))) {
        $css .= "--brand:$b;--brand-2:color-mix(in srgb,$b 78%,#fff);--brand-deep:color-mix(in srgb,$b 62%,#000);--brand-soft:color-mix(in srgb,$b 10%,#fff);";
    }
    if ($a = $hex(setting('accent_color'))) {
        $css .= "--accent:$a;--accent-2:color-mix(in srgb,$a 75%,#fff);";
    }
    $font = setting('head_font', 'Outfit');
    if ($font !== 'Outfit' && preg_match('/^[A-Za-z0-9 ]+$/', $font)) {
        $css .= "--head:'$font','Plus Jakarta Sans',system-ui,sans-serif;";
    }
    $r = (int)setting('corner_radius', '24');
    if ($r && $r !== 24) {
        $css .= '--radius:' . $r . 'px;--radius-lg:' . round($r * 1.5) . 'px;';
    }
    if ($css === '') {
        return '';
    }
    $sel = setting('brand_color') !== '' ? ':root,:root[data-palette]' : ':root';
    return '<style>' . $sel . '{' . $css . '}</style>';
}

function logo_src(): string
{
    return img_src(setting('logo'), 'img/logo.png');
}

function logo_html(bool $onDark = false): string
{
    return '<span class="logo-plate"><img class="logo-img" src="' . e(logo_src()) . '" alt="' . e(setting('site_name')) . '" width="497" height="104"></span>';
}

function logo_mark_svg(): string
{
    return '<svg viewBox="0 0 48 48" width="44" height="44"><circle cx="24" cy="24" r="23" fill="var(--accent)"/>'
        . '<path d="M24 36c-7-4.5-11-8.6-11-13.3A5.8 5.8 0 0 1 24 19a5.8 5.8 0 0 1 11 3.7C35 27.4 31 31.5 24 36Z" fill="#fff"/>'
        . '<circle cx="24" cy="12.5" r="4.2" fill="#fff"/><path d="M19 27.5c1.4 1.6 3 2.4 5 2.4s3.6-.8 5-2.4" stroke="var(--accent)" stroke-width="2" fill="none" stroke-linecap="round"/></svg>';
}

/** Staff ERP login (set in code, not in the database). */
const ERP_LOGIN_URL = 'https://admin.bestpreschoolanddaycare.com/';

function page_header(array $page = []): void
{
    $siteName = setting('site_name');
    $title = $page['full_title'] ?? (isset($page['title']) && $page['title'] !== '' ? $page['title'] . ' | ' . $siteName : $siteName . ' | Play School & Early Learning');
    $desc = $page['description'] ?? setting('meta_description');
    $image = $page['image'] ?? (setting('og_image') !== '' ? img_src(setting('og_image')) : asset('img/og-default.png'));
    if ($image && !preg_match('#^https?://#', $image)) {
        $image = (str_starts_with($image, '/') ? (full_url('') . ltrim(substr($image, strlen(base_path())), '/')) : $image);
    }
    $canonical = $page['canonical'] ?? full_url(ltrim(substr(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), strlen(base_path())), '/'));
    $active = $page['nav'] ?? '';
    $mode = setting('default_mode', 'auto');
    $palette = setting('default_palette', 'crimson');
    if (!in_array($palette, ['crimson', 'purple', 'berry', 'forest'], true)) {
        $palette = 'crimson';
    }
    $favicon = setting('favicon');
    $gtm = trim(setting('gtm_id'));
    ?>
<!DOCTYPE html>
<?php
    $animOn = setting('anim_enabled', 'yes') === 'yes';
    $htmlClass = trim(($animOn ? '' : 'no-anim ') . (setting('anim_float', 'yes') === 'yes' ? '' : 'no-float ') . (setting('anim_bubbles', 'yes') === 'yes' ? '' : 'no-bubbles ')
        . (setting('anim_hover', 'yes') === 'yes' ? 'fun-hover ' : '') . ($animOn && setting('anim_cursor', 'yes') === 'yes' ? 'cursor-trail' : ''));
    $headFont = setting('head_font', 'Outfit');
    $fontQ = $headFont === 'Outfit' ? '' : '&family=' . str_replace(' ', '+', $headFont) . ':wght@500;600;700';
    ?>
<html lang="en-IN" data-theme="light" data-palette="<?= e($palette) ?>" data-anim="<?= e(setting('anim_style', 'fade-up')) ?>" data-speed="<?= e(setting('anim_speed', 'normal')) ?>" class="<?= e($htmlClass) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(excerpt($desc, 300)) ?>">
<meta name="keywords" content="<?= e(setting('meta_keywords')) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="<?= e($page['og_type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e(excerpt($desc, 300)) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="en_IN">
<?php if ($image): ?><meta property="og:image" content="<?= e($image) ?>">
<meta name="twitter:image" content="<?= e($image) ?>"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<?php if (setting('google_verification') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('google_verification')) ?>"><?php endif; ?>
<meta name="theme-color" content="#c8102e">
<link rel="icon" type="image/png" href="<?= e($favicon !== '' ? img_src($favicon) : asset('img/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e($favicon !== '' ? img_src($favicon) : asset('img/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800<?= e($fontQ) ?>&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<?= theme_style_tag() ?>
<script>
(function(){var d=document.documentElement;d.classList.add('js');var m='<?= e($mode) ?>',p='<?= e($palette) ?>';
try{<?php if (setting('show_switcher', 'yes') === 'yes'): ?>m=localStorage.getItem('mh-mode')||m;var sp=localStorage.getItem('mh-palette');if(sp&&/^(crimson|purple|berry|forest)$/.test(sp))p=sp;<?php endif; ?>}catch(e){}
if(m==='auto'){m=window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}
d.setAttribute('data-theme',m);d.setAttribute('data-palette',p);})();
</script>
<?php if (!empty($page['jsonld'])): ?><script type="application/ld+json"><?= json_encode($page['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script><?php endif; ?>
<?php if ($gtm !== '' && preg_match('/^GTM-[A-Z0-9]+$/', $gtm)): ?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtm) ?>');</script>
<?php endif; ?>
</head>
<body class="<?= e($page['body_class'] ?? '') ?>">
<?php if ($gtm !== '' && preg_match('/^GTM-[A-Z0-9]+$/', $gtm)): ?><noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($gtm) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript><?php endif; ?>
<div class="scroll-progress" data-progress></div>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header<?= setting('header_sticky', 'yes') === 'yes' ? '' : ' not-sticky' ?>" data-header>
  <?php $tick = setting('ticker_show', 'yes') === 'yes' ? lines(tokens(setting('ticker_text'))) : []; ?>
  <div class="topstrip<?= $tick ? ' has-ticker' : '' ?>">
    <div class="container ts-inner">
      <a class="ts-mail" href="mailto:<?= e(setting('email')) ?>"><?= icon('mail', 14) ?> <?= e(setting('email')) ?></a>
      <span class="ts-hours"><?= icon('clock', 14) ?> <?= e(setting('hours')) ?></span>
      <?php if ($tick): ?>
      <a class="ts-ticker" href="<?= e(slide_link(setting('ticker_link', 'admission'))) ?>" aria-label="<?= e(implode(' · ', $tick)) ?>">
        <span class="ts-track"><?php for ($r = 0; $r < 2; $r++): foreach ($tick as $t): ?><span><?= icon('sparkles', 14) ?> <?= e($t) ?></span><?php endforeach; endfor; ?></span>
      </a>
      <?php endif; ?>
      <a class="ts-phone" href="<?= e(tel_link(page_contact()[0])) ?>"><span class="ts-ring"><?= icon('phone', 13) ?></span> <?= e(page_contact()[0]) ?></a>
    </div>
  </div>
  <div class="container nav-wrap">
    <a class="logo" href="<?= url() ?>" aria-label="<?= e($siteName) ?> home"><?= logo_html() ?></a>
    <nav class="main-nav" data-nav aria-label="Main">
      <ul>
      <?php foreach (nav_items() as $key => $item): ?>
        <?php if (!empty($item[2])): $childActive = isset($item[2][$active]); ?>
        <li class="has-drop<?= $childActive ? ' active' : '' ?>">
          <button type="button" class="drop-btn" aria-expanded="false"><?= e($item[0]) ?> <?= icon('chevron-down', 16) ?></button>
          <ul class="drop">
            <?php foreach ($item[2] as $ck => $child): ?>
              <li><a href="<?= url($child[1]) ?>"<?= $ck === $active ? ' class="active" aria-current="page"' : '' ?>><?= e($child[0]) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <?php else: ?>
        <li><a href="<?= url($item[1]) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>><?= e($item[0]) ?></a></li>
        <?php endif; ?>
      <?php endforeach; ?>
      </ul>
      <div class="nav-mobile-extra">
        <a class="btn btn-accent btn-block" href="<?= url('admission') ?>">Enroll Now <?= icon('arrow-right', 18) ?></a>
        <a class="btn btn-erp btn-block" href="<?= e(ERP_LOGIN_URL) ?>" target="_blank" rel="noopener"><?= icon('lock', 17) ?> Login ERP</a>
        <?php if (setting('show_switcher', 'yes') === 'yes'): ?>
        <div class="m-theme">
          <span>Theme</span>
          <button type="button" class="m-mode" data-mode-toggle aria-label="Switch light / dark mode"><span class="i-sun"><?= icon('sun', 17) ?></span><span class="i-moon"><?= icon('moon', 17) ?></span><span class="pm-light">Dark</span><span class="pm-dark">Light</span></button>
          <?php foreach (['crimson' => 'Motherhood Red', 'purple' => 'Royal Purple', 'berry' => 'Berry Pink', 'forest' => 'Forest Green'] as $pk => $pl): ?>
            <button type="button" class="swatch sw-<?= $pk ?>" data-palette="<?= $pk ?>" title="<?= e($pl) ?>" aria-label="<?= e($pl) ?>"></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <a class="nav-call" href="<?= e(tel_link(page_contact()[0])) ?>"><?= icon('phone', 18) ?> <?= e(page_contact()[0]) ?></a>
      </div>
    </nav>
    <div class="nav-actions">
      <?php if (setting('show_switcher', 'yes') === 'yes'): ?>
      <div class="theme-tools">
        <button type="button" class="tool-btn" data-mode-toggle aria-label="Switch light / dark mode" title="Light / dark mode">
          <span class="i-sun"><?= icon('sun', 19) ?></span><span class="i-moon"><?= icon('moon', 19) ?></span>
        </button>
        <div class="palette-wrap">
          <button type="button" class="tool-btn" data-palette-toggle aria-label="Choose colour theme" aria-expanded="false" title="Colour theme"><?= icon('palette', 19) ?></button>
          <div class="palette-pop" data-palette-pop>
            <p>Colour theme</p>
            <button type="button" class="pop-mode" data-mode-toggle><span class="i-sun"><?= icon('sun', 16) ?></span><span class="i-moon"><?= icon('moon', 16) ?></span> <span class="pm-light">Switch to dark</span><span class="pm-dark">Switch to light</span></button>
            <div class="palette-list">
              <?php foreach (['crimson' => 'Motherhood Red', 'purple' => 'Royal Purple', 'berry' => 'Berry Pink', 'forest' => 'Forest Green'] as $pk => $pl): ?>
                <button type="button" class="swatch sw-<?= $pk ?>" data-palette="<?= $pk ?>" title="<?= e($pl) ?>" aria-label="<?= e($pl) ?>"></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
      <a class="btn btn-erp btn-sm hide-mobile erp-btn" href="<?= e(ERP_LOGIN_URL) ?>" target="_blank" rel="noopener" title="Login to ERP" aria-label="Login ERP"><?= icon('lock', 16) ?><span class="erp-txt">Login ERP</span></a>
      <?php if (setting('header_btn_text', 'Enroll Now') !== ''): ?><a class="btn btn-accent btn-sm hide-mobile hdr-btn" href="<?= e(slide_link(setting('header_btn_link', 'admission'))) ?>"><?= e(setting('header_btn_text', 'Enroll Now')) ?></a><?php endif; ?>
      <button type="button" class="nav-toggle" data-nav-toggle aria-label="Open menu" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
<main id="main">
<?php
    $fl = flashes();
    if ($fl): ?>
<div class="toast-stack" data-toasts>
  <?php foreach ($fl as $f): ?>
  <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= icon($f['type'] === 'success' ? 'check-circle' : 'help', 20) ?><span><?= e($f['message']) ?></span><button type="button" aria-label="Close" data-toast-close><?= icon('x', 16) ?></button></div>
  <?php endforeach; ?>
</div>
<?php endif;
}

function page_footer(): void
{
    $programs = programs_list();
    $centers = array_slice(centers_list(), 0, 6);
    $socials = ['facebook', 'instagram', 'youtube', 'twitter', 'linkedin'];
    ?>
</main>
<footer class="site-footer">
  <?= butterflies('soft', 2) ?>
  <?= cloud_edge('footer-clouds') ?>
  <div class="container footer-grid">
    <div class="f-brand">
      <a class="footer-logo" href="<?= url() ?>" aria-label="<?= e(setting('site_name')) ?> home"><img src="<?= e(setting_img('footer_logo', 'img/logo-footer.png')) ?>" alt="<?= e(setting('site_name')) ?>" width="1400" height="287" loading="lazy"></a>
      <p><?= e(setting('footer_about')) ?></p>
      <div class="f-social">
        <span class="f-social-label">Follow us</span>
        <div class="socials">
          <?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'] as $s => $label): $link = setting($s); ?>
            <a class="soc soc-<?= $s ?><?= $link === '' ? ' is-empty' : '' ?>" href="<?= $link !== '' ? e($link) : '#' ?>"<?= $link !== '' ? ' target="_blank" rel="noopener"' : ' onclick="return false" tabindex="-1"' ?> aria-label="<?= $label ?>" title="<?= $label ?>"><?= icon($s, 19) ?></a>
          <?php endforeach; ?>
          <a class="soc soc-whatsapp" href="<?= e(wa_link(page_contact()[1], 'Hi! I would like to know more about admissions.')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><?= icon('whatsapp', 19) ?></a>
        </div>
      </div>
    </div>
    <div>
      <h4>Quick Links</h4>
      <ul>
        <li><a href="<?= url('about') ?>">About Us</a></li>
        <li><a href="<?= url('why-us') ?>">Why Motherhood</a></li>
        <li><a href="<?= url('admission') ?>">Admissions</a></li>
        <li><a href="<?= url('franchise') ?>">Franchise</a></li>
        <li><a href="<?= url('blog') ?>">Blog</a></li>
        <li><a href="<?= url('career') ?>">Careers</a></li>
        <li><a href="<?= url('contact') ?>">Contact</a></li>
      </ul>
    </div>
    <div>
      <h4>Programs</h4>
      <ul>
        <?php foreach ($programs as $p): ?>
          <li><a href="<?= url('programs') ?>#program-<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Our Schools</h4>
      <ul class="f-centers">
        <?php foreach ($centers as $c): $s = center_status($c['status']); ?>
          <li><a href="<?= e(center_url($c)) ?>"><i class="dot dot-<?= $s['class'] ?>"></i><?= e($c['name']) ?></a></li>
        <?php endforeach; ?>
        <li><a class="f-more" href="<?= url('centers') ?>">View all schools <?= icon('arrow-right', 14) ?></a></li>
      </ul>
    </div>
    <div>
      <h4>Contact Us</h4>
      <ul class="f-contact">
        <li><?= icon('map-pin', 18) ?><span><?= nl2br(e(setting('address'))) ?></span></li>
        <li><?= icon('phone', 18) ?><a href="<?= e(tel_link(page_contact()[0])) ?>"><?= e(page_contact()[0]) ?></a></li>
        <li><?= icon('mail', 18) ?><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
        <li><?= icon('clock', 18) ?><span><?= e(setting('hours')) ?></span></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <p>© <?= date('Y') ?> <?= e(setting('copyright')) ?></p>
    <p><a href="<?= url('privacy-policy') ?>">Privacy Policy</a> · <a href="<?= url('sitemap.xml') ?>">Sitemap</a> · <a href="<?= url('admin/') ?>" rel="nofollow">Admin</a></p>
  </div>
</footer>
<a class="wa-float" href="<?= e(wa_link(page_contact()[1], 'Hi! I would like to know more about Motherhood Preschool.')) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><?= icon('whatsapp', 28) ?><span>Chat with us</span></a>
<button type="button" class="to-top" data-to-top aria-label="Back to top"><?= icon('arrow-up', 20) ?></button>
<script src="<?= asset('js/main.js') ?>" defer></script>
</body>
</html>
<?php
}

/* ---------------------------------------------------------------- decorations */

function doodles(string $class = ''): string
{
    return '<div class="doodles ' . e($class) . '" aria-hidden="true">
<svg class="dd dd-1" viewBox="0 0 60 60"><path d="M30 6l6.2 14.6L52 22l-12 10.4L43.6 48 30 39.6 16.4 48 20 32.4 8 22l15.8-1.4Z" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/></svg>
<svg class="dd dd-2" viewBox="0 0 120 70"><path d="M30 58h62a20 20 0 0 0 0-40 26 26 0 0 0-48-6A18 18 0 0 0 30 58Z" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>
<svg class="dd dd-3" viewBox="0 0 80 60"><path d="M4 30 76 4 52 56 38 36Z M38 36 76 4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/><path d="M4 30c-10 14 0 26 14 22" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="4 5"/></svg>
<svg class="dd dd-4" viewBox="0 0 60 60"><circle cx="30" cy="30" r="10" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M30 6v8M30 46v8M6 30h8M46 30h8M13 13l6 6M41 41l6 6M13 47l6-6M41 19l6-6" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
<svg class="dd dd-5" viewBox="0 0 120 70"><path d="M30 58h62a20 20 0 0 0 0-40 26 26 0 0 0-48-6A18 18 0 0 0 30 58Z" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>
<svg class="dd dd-6" viewBox="0 0 60 60"><path d="M10 40c6-24 34-24 40 0" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M18 40c3-13 21-13 24 0" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
<svg class="dd dd-7" viewBox="0 0 40 40"><path d="M20 4v32M4 20h32" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
<svg class="dd dd-8" viewBox="0 0 60 60"><path d="M30 6l6.2 14.6L52 22l-12 10.4L43.6 48 30 39.6 16.4 48 20 32.4 8 22l15.8-1.4Z" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/></svg>
</div>';
}

function deco(string $name, string $class = '', array $attrs = []): string
{
    $a = '';
    foreach ($attrs as $k => $v) {
        $a .= ' ' . $k . '="' . e($v) . '"';
    }
    $svgs = [
        'star' => '<svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>',
        'gem' => '<svg viewBox="0 0 48 48"><path d="M24 4 44 20 24 44 4 20Z" fill="currentColor"/><path d="M4 20h40M24 4l-8 16 8 24 8-24z" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="2"/></svg>',
        'plane' => '<svg viewBox="0 0 80 60"><path d="M4 30 76 4 52 56 38 36Z" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M38 36 76 4" stroke="currentColor" stroke-width="3"/></svg>',
        'rainbow' => '<svg viewBox="0 0 220 130"><path d="M20 110a90 90 0 0 1 180 0" fill="none" stroke="#ff4f9a" stroke-width="16"/><path d="M36 110a74 74 0 0 1 148 0" fill="none" stroke="#ffb21d" stroke-width="16"/><path d="M52 110a58 58 0 0 1 116 0" fill="none" stroke="#7bd35a" stroke-width="16"/><path d="M68 110a42 42 0 0 1 84 0" fill="none" stroke="#27b6f5" stroke-width="16"/><g fill="#fff"><circle cx="24" cy="112" r="18"/><circle cx="48" cy="108" r="22"/><circle cx="70" cy="116" r="14"/><circle cx="196" cy="112" r="18"/><circle cx="172" cy="108" r="22"/><circle cx="150" cy="116" r="14"/></g></svg>',
        'squiggle' => '<svg viewBox="0 0 320 16" preserveAspectRatio="none"><path d="M4 10c26-8 52-8 78 0s52 8 78 0 52-8 78 0 52 8 78 0" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/></svg>',
        'rocket' => '<svg viewBox="0 0 140 160"><path d="M10 150c20-10 30-30 44-46" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="3" stroke-dasharray="6 8" stroke-linecap="round"/><g transform="rotate(35 90 60)"><path d="M90 6c22 18 30 46 24 78H66c-6-32 2-60 24-78z" fill="#fff"/><path d="M90 6c10 8 17 18 21 30H69c4-12 11-22 21-30z" fill="#ff4f9a"/><circle cx="90" cy="54" r="11" fill="#27b6f5" stroke="#e8e3ff" stroke-width="4"/><path d="M66 70 50 92l18-2zM114 70l16 22-18-2z" fill="#ff4f9a"/><path d="M78 84h24l-4 18c-4 6-12 6-16 0z" fill="#ffb21d"/></g></svg>',
        'globe' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
        'flower' => '<svg viewBox="0 0 100 140"><path d="M50 60v78" stroke="#3f9a2a" stroke-width="6"/><path d="M50 110c-20-4-30-18-30-30 14 2 26 12 30 30zM50 96c18-4 28-16 28-28-12 2-24 10-28 28z" fill="#5bbf3a"/><g fill="#ff4f9a"><circle cx="50" cy="30" r="14"/><circle cx="30" cy="44" r="14"/><circle cx="70" cy="44" r="14"/><circle cx="38" cy="66" r="14"/><circle cx="62" cy="66" r="14"/></g><circle cx="50" cy="50" r="12" fill="#ffb21d"/></svg>',
    ];
    $svg = $svgs[$name] ?? '';
    return str_replace('<svg ', '<svg class="' . e($class) . '" aria-hidden="true"' . $a . ' ', $svg);
}

function wave(string $class = '', bool $flip = false): string
{
    $d = $flip
        ? 'M0,0 L1440,0 L1440,56 C1200,104 960,24 720,64 C480,104 240,24 0,72 Z'
        : 'M0,64 C240,120 480,8 720,56 C960,104 1200,24 1440,64 L1440,120 L0,120 Z';
    return '<svg class="wave ' . e($class) . '" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true"><path d="' . $d . '" fill="currentColor"/></svg>';
}

/** Soft double wave used at the bottom / top edge of coloured sections (was a cloud edge). */
function cloud_edge(string $class = ''): string
{
    return '<svg class="cloud-edge wave-edge ' . e($class) . '" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true">'
        . '<path class="we-back" d="M-80,38 C140,74 400,6 700,34 C1000,62 1220,10 1520,40 L1520,100 L-80,100 Z" fill="currentColor"/>'
        . '<path class="we-front" d="M0,62 C240,100 480,22 720,54 C960,86 1200,30 1440,60 L1440,100 L0,100 Z" fill="currentColor"/>'
        . '</svg>';
}

/**
 * Flying butterflies (pure SVG + CSS: wings flap, each flies its own looping path).
 * $set picks colours/positions: 'why', 'hero', 'soft'.
 */
function butterflies(string $set = 'soft', int $count = 4): string
{
    $palettes = [
        ['#ff4f9a', '#ffb3d1'], ['#ffb21d', '#ffe08a'], ['#27b6f5', '#a8e4ff'],
        ['#7bd35a', '#c9f2b5'], ['#b07bff', '#e0ccff'], ['#ff7849', '#ffc4a8'],
    ];
    $out = '<div class="bflies bflies-' . e($set) . '" aria-hidden="true">';
    for ($i = 0; $i < $count; $i++) {
        [$c1, $c2] = $palettes[($i + ($set === 'why' ? 0 : 2)) % count($palettes)];
        $out .= '<span class="bfly bf' . ($i + 1) . '" style="--c1:' . $c1 . ';--c2:' . $c2 . '"><span class="bf-body">'
            . '<svg viewBox="0 0 64 52"><g class="bf-wl"><path d="M31 26 C22 4 2 2 4 16 C5 26 16 28 31 27Z" fill="var(--c1)"/><path d="M31 28 C18 30 8 40 14 47 C20 52 28 40 31 30Z" fill="var(--c2)"/><circle cx="14" cy="15" r="3.4" fill="#fff" opacity=".75"/></g>'
            . '<g class="bf-wr"><path d="M33 26 C42 4 62 2 60 16 C59 26 48 28 33 27Z" fill="var(--c1)"/><path d="M33 28 C46 30 56 40 50 47 C44 52 36 40 33 30Z" fill="var(--c2)"/><circle cx="50" cy="15" r="3.4" fill="#fff" opacity=".75"/></g>'
            . '<rect x="30.2" y="14" width="3.6" height="26" rx="1.8" fill="#3a2b6b"/><path d="M31 15 q-5 -9 -9 -10 M33 15 q5 -9 9 -10" stroke="#3a2b6b" stroke-width="1.4" fill="none" stroke-linecap="round"/></svg>'
            . '</span></span>';
    }
    return $out . '</div>';
}

/** Gently drifting flower petals. */
function petals(int $count = 6): string
{
    $out = '<div class="petals" aria-hidden="true">';
    for ($i = 0; $i < $count; $i++) {
        $out .= '<span class="petal pt' . ($i + 1) . '"><svg viewBox="0 0 20 20"><path d="M10 1 C15 5 15 13 10 19 C5 13 5 5 10 1Z" fill="currentColor"/></svg></span>';
    }
    return $out . '</div>';
}

/** Animated round "Admissions Open 2027–28" stamp (session from Admin → Admission Page). */
function admission_stamp(string $class = ''): string
{
    $session = admission_session();
    $label = 'ADMISSIONS OPEN • ' . $session . ' • ENROLL NOW • ';
    $id = 'stp' . substr(md5($class . $session), 0, 6);
    return '<a class="adm-stamp ' . e($class) . '" href="' . e(url('admission')) . '" aria-label="Admissions open ' . e($session) . ' — apply now">'
        . '<svg class="as-ring" viewBox="0 0 200 200" aria-hidden="true"><defs><path id="' . $id . '" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0"/></defs>'
        . '<text><textPath href="#' . $id . '" startOffset="0">' . e($label) . '</textPath></text></svg>'
        . '<span class="as-core"><small>Admissions</small><b>' . e($session) . '</b><em>Open now</em></span>'
        . '<span class="as-spark s1"></span><span class="as-spark s2"></span><span class="as-spark s3"></span></a>';
}

/** Background-photo attributes for a banner: [' has-photo', ' style="--photo:url(...)"'] or ['', '']. */
function photo_bg(string ...$settingKeys): array
{
    foreach ($settingKeys as $k) {
        $v = setting($k);
        if ($v !== '') {
            return [' has-photo', ' style="--photo:url(\'' . e(img_src($v)) . '\')"'];
        }
    }
    return ['', ''];
}

function page_hero(string $title, array $crumbs = [], string $sub = '', string $eyebrow = '', string $kid = ''): void
{
    // Which page called us (about.php → "about") — used for the admin-editable banner images.
    $caller = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['file'] ?? '';
    $key = str_replace('-', '_', basename($caller, '.php'));
    $custom = setting('banner_' . $key);
    $kidSrc = $custom !== '' ? img_src($custom) : ($kid !== '' ? asset('img/' . $kid) : '');
    [$photoClass, $photoStyle] = photo_bg('banner_bg_' . $key, 'banner_bg');
    ?>
<section class="page-hero<?= $kidSrc ? ' has-kid' : '' ?><?= $photoClass ?>"<?= $photoStyle ?>>
  <?= doodles() ?>
  <?= butterflies('hero', 3) ?>
  <?php if ($kidSrc): ?>
  <div class="ph-kid" aria-hidden="true"><span class="ph-blob"></span><img src="<?= e($kidSrc) ?>" alt=""></div>
  <?php endif; ?>
  <div class="container page-hero-inner">
    <?php if ($eyebrow): ?><span class="eyebrow eyebrow-light"><?= e($eyebrow) ?></span><?php endif; ?>
    <h1 data-reveal><?= e($title) ?></h1>
    <?php if ($sub): ?><p class="page-hero-sub" data-reveal style="--d:.1s"><?= e($sub) ?></p><?php endif; ?>
    <nav class="crumbs" aria-label="Breadcrumb" data-reveal style="--d:.15s">
      <a href="<?= url() ?>"><?= icon('home', 15) ?> Home</a>
      <?php foreach ($crumbs as $label => $href): ?>
        <span><?= icon('chevron-right', 14) ?></span>
        <?php if ($href): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><b><?= e($label) ?></b><?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </div>
  <svg class="ph-star s1" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="currentColor"/></svg>
  <svg class="ph-star s2" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="currentColor"/></svg>
  <?= wave('wave-bottom') ?>
</section>
<?php
}

function section_head(string $eyebrow, string $title, string $text = '', string $align = 'center', string $highlight = ''): string
{
    $h = e($title);
    if ($highlight !== '') {
        $h .= ' <span class="hl">' . e($highlight) . '</span>';
    }
    return '<div class="section-head align-' . e($align) . '" data-reveal>'
        . ($eyebrow !== '' ? '<span class="eyebrow">' . e($eyebrow) . '</span>' : '')
        . '<h2>' . $h . '</h2>'
        . ($text !== '' ? '<p>' . e($text) . '</p>' : '')
        . '</div>';
}

function status_badge(string $status, string $extra = ''): string
{
    $s = center_status($status);
    return '<span class="badge badge-' . $s['class'] . ' ' . e($extra) . '"><i class="dot"></i>' . e($s['label']) . '</span>';
}

/* ---------------------------------------------------------------- cards */

function center_card(array $c, int $i = 0, bool $hidden = false): string
{
    $s = center_status((string)$c['status']);
    $soon = $c['status'] !== 'admission_open';
    $url = center_url($c);
    $phones = phone_list((string)$c['phone']);
    $default = school_default_image($soon);
    $search = mb_strtolower($c['name'] . ' ' . $c['area'] . ' ' . $c['city'] . ' ' . $c['state'] . ' ' . $c['pincode'] . ' ' . $c['address']);
    ob_start(); ?>
<article class="center-card school-card status-<?= $s['class'] ?><?= $hidden ? ' is-hidden' : '' ?>" style="--i:<?= $i % 12 ?>"
  data-center data-search="<?= e($search) ?>" data-name="<?= e(mb_strtolower($c['name'])) ?>" data-state="<?= e((string)$c['state']) ?>"
  data-status="<?= $soon ? 'soon' : 'open' ?>" data-lat="<?= e((string)$c['latitude']) ?>" data-lng="<?= e((string)$c['longitude']) ?>" data-order="<?= $i ?>">
  <a class="cc-media" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(img_src($c['cover_image'], $default)) ?>" alt="" loading="lazy">
    <?= status_badge((string)$c['status'], 'badge-float') ?>
    <span class="cc-distance" data-distance hidden></span>
  </a>
  <div class="cc-body">
    <p class="cc-state"><?= icon('map-pin', 14) ?> <?= e((string)$c['state']) ?></p>
    <h3><a href="<?= e($url) ?>"><?= e(center_title($c)) ?></a></h3>
    <?php if (trim((string)$c['address']) !== ''): ?>
      <p class="cc-addr"><?= e($c['address']) ?></p>
    <?php else: ?>
      <p class="cc-addr muted"><?= $soon ? 'Opening soon in ' . e($c['city'] ?: $c['state']) . '. Exact address will be shared soon.' : e(center_location($c)) ?></p>
    <?php endif; ?>
    <?php if ($phones): ?>
      <div class="cc-phones"><?php foreach (array_slice($phones, 0, 2) as $p): ?><a href="<?= e(tel_link($p)) ?>"><?= icon('phone', 14) ?><?= e($p) ?></a><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="cc-actions">
      <?php if ($soon): ?>
        <a class="btn btn-sm btn-soon" href="<?= e($url) ?>#apply"><?= icon('bell', 16) ?> Register Interest</a>
      <?php else: ?>
        <a class="btn btn-sm btn-brand" href="<?= e($url) ?>#apply">Apply Now <?= icon('arrow-right', 16) ?></a>
      <?php endif; ?>
      <a class="btn btn-sm btn-outline" href="<?= e($url) ?>">Details</a>
    </div>
  </div>
</article>
<?php
    return (string)ob_get_clean();
}

/**
 * State-based school finder. $mode 'all' (Our Schools / Home) or 'admission' (only Admission Open).
 * Works instantly with JavaScript, and as a normal form (?state=&q=&tab=) without it.
 */
function school_finder(string $mode = 'all', string $page = 'centers', bool $showSearch = true): string
{
    $admOnly = $mode === 'admission';
    $schools = centers_list($admOnly ? 'admission_open' : null);
    $counts = [];
    foreach ($schools as $sc) {
        $st = $sc['state'] ?: 'Other';
        $counts[$st] ??= ['open' => 0, 'soon' => 0];
        $counts[$st][$sc['status'] === 'admission_open' ? 'open' : 'soon']++;
    }
    ksort($counts);
    $pre = trim((string)($_GET['state'] ?? ''));
    foreach (array_keys($counts) as $st) {
        if (strcasecmp($st, $pre) === 0) {
            $pre = $st;
        }
    }
    $q = $showSearch ? trim((string)($_GET['q'] ?? '')) : '';
    $tab = !$admOnly && in_array($_GET['tab'] ?? '', ['open', 'soon'], true) ? $_GET['tab'] : 'all';
    $active = $pre !== '' || $q !== '';
    $n = ['all' => 0, 'open' => 0, 'soon' => 0];
    $vis = [];
    $shown = 0;
    foreach ($schools as $i => $sc) {
        $okState = $pre === '' || $pre === '*' || $sc['state'] === $pre;
        $okText = $q === '' || mb_stripos($sc['name'] . ' ' . $sc['city'] . ' ' . $sc['state'] . ' ' . $sc['address'] . ' ' . $sc['pincode'], $q) !== false;
        $k = $sc['status'] === 'admission_open' ? 'open' : 'soon';
        if ($okState && $okText) {
            $n['all']++;
            $n[$k]++;
        }
        $vis[$i] = $active && $okState && $okText && ($tab === 'all' || $tab === $k);
        $shown += $vis[$i] ? 1 : 0;
    }
    if (!$active) {
        $n = ['all' => count($schools), 'open' => center_count('admission_open'), 'soon' => $admOnly ? 0 : center_count('opening_shortly')];
    }
    $action = url($page);
    ob_start(); ?>
<div class="finder" id="finder" data-finder data-mode="<?= $admOnly ? 'admission' : 'all' ?>" data-page="<?= e($action) ?>">
  <form class="finder-bar<?= $showSearch ? '' : ' no-search' ?>" method="get" action="<?= e($action) ?>#finder" data-reveal>
    <label class="fb-field fb-state"><?= icon('map', 20) ?>
      <select name="state" data-f-state aria-label="Select your state">
        <option value="">Select your state</option>
        <?php if (!$admOnly): ?><option value="*"<?= $pre === '*' ? ' selected' : '' ?>>All states (<?= count($schools) ?> schools)</option><?php endif; ?>
        <?php foreach ($counts as $st => $cn): ?><option value="<?= e($st) ?>"<?= $pre === $st ? ' selected' : '' ?>><?= e($st) ?> (<?= $cn['open'] + $cn['soon'] ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <?php if ($showSearch): ?>
    <label class="fb-field fb-text"><?= icon('search', 20) ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search city, area or pincode…" autocomplete="off" data-f-text>
    </label>
    <?php else: ?>
    <input type="hidden" name="q" value="" data-f-text>
    <?php endif; ?>
    <input type="hidden" name="tab" value="<?= e($tab) ?>" data-f-tab>
    <button type="submit" class="btn btn-accent fb-go">Find Schools <?= icon('arrow-right', 18) ?></button>
    <button type="button" class="fb-near" data-near-me title="Sort by distance from me"><?= icon('crosshair', 18) ?><span>Near me</span></button>
  </form>

  <?php if (!$admOnly): ?>
  <div class="finder-tabs" role="tablist" data-reveal>
    <?php foreach (['all' => ['All Schools', 'school'], 'open' => ['Admission Open', 'check-circle'], 'soon' => ['Opening Shortly', 'clock']] as $tk => [$tl, $ti]): ?>
      <a href="<?= e($action . '?' . http_build_query(['state' => $pre !== '' ? $pre : '*', 'q' => $q, 'tab' => $tk])) ?>#finder" data-tab="<?= $tk ?>" class="ft-<?= $tk ?><?= $tab === $tk ? ' active' : '' ?>" role="tab"><?= icon($ti, 16) ?> <?= $tl ?> <b data-count="<?= $tk ?>"><?= $n[$tk] ?></b></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="finder-intro" data-f-intro<?= $active ? ' hidden' : '' ?>>
    <div class="fi-icon"><?= icon('map-pin', 30) ?></div>
    <h3><?= $admOnly ? 'Admissions are open near you!' : 'Where are you looking for a preschool?' ?></h3>
    <p class="muted"><?= $admOnly ? 'Choose your state to see the Motherhood schools taking admissions right now.' : 'Choose your state to see our schools there — or tap a state below.' ?></p>
    <div class="state-chips">
      <?php $ci = 0; foreach ($counts as $st => $cn): ?>
        <a href="<?= e($action . '?state=' . rawurlencode($st)) ?>#finder" data-state-chip="<?= e($st) ?>" style="--i:<?= $ci++ ?>"><span><?= e($st) ?></span>
          <?php if ($cn['open']): ?><b class="o" title="Admission Open"><?= $cn['open'] ?></b><?php endif; ?>
          <?php if ($cn['soon']): ?><b class="s" title="Opening Shortly"><?= $cn['soon'] ?></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if (!$admOnly): ?><div class="chip-legend"><span><b class="o"></b> Admission Open</span><span><b class="s"></b> Opening Shortly</span></div><?php endif; ?>
  </div>

  <div class="finder-head" data-f-head<?= $active ? '' : ' hidden' ?>>
    <h3 data-f-title><?= $shown ?> <?= $shown === 1 ? 'school' : 'schools' ?><?= $admOnly || $tab === 'open' ? ' with Admission Open' : ($tab === 'soon' ? ' Opening Shortly' : '') ?> <?= $pre !== '' && $pre !== '*' ? 'in <span>' . e($pre) . '</span>' : ($q !== '' ? 'for “<span>' . e($q) . '</span>”' : 'in <span>all states</span>') ?></h3>
    <a href="<?= e($action) ?>#finder" class="link-btn" data-f-clear><?= icon('x', 16) ?> Change state</a>
  </div>
  <div class="school-groups" data-center-grid>
    <?php foreach (['open' => ['admission_open', 'Admission Open', 'Apply now — seats are filling up.', 'check-circle'], 'soon' => ['opening_shortly', 'Opening Shortly', 'Coming soon — register your interest.', 'clock']] as $gk => [$gStatus, $gTitle, $gSub, $gIcon]):
        $gVis = 0; foreach ($schools as $i => $sc) { if ($sc['status'] === $gStatus && $vis[$i]) { $gVis++; } } ?>
    <div class="sg sg-<?= $gk ?>" data-group="<?= $gk ?>"<?= $gVis ? '' : ' hidden' ?>>
      <div class="sg-head"><span class="sg-ico"><?= icon($gIcon, 20) ?></span><div><h3><?= $gTitle ?> <b data-gcount><?= $gVis ?></b></h3><p><?= $gSub ?></p></div><span class="sg-line" aria-hidden="true"></span></div>
      <div class="centers-grid school-grid" data-group-grid>
        <?php foreach ($schools as $i => $sc): if ($sc['status'] !== $gStatus) continue; ?><?= center_card($sc, $i, !$vis[$i]) ?><?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="empty-state" data-f-empty<?= $active && !$shown ? '' : ' hidden' ?>>
    <?= icon('smile', 42) ?>
    <h3>No Motherhood school here yet</h3>
    <p>We are growing fast! Tell us where you live and we'll let you know when Motherhood opens near you — or <a href="<?= url('franchise') ?>">open one yourself</a>.</p>
    <a class="btn btn-brand" href="<?= url('contact') ?>?topic=Admissions">Tell Us Your Area <?= icon('arrow-right', 18) ?></a>
  </div>
</div>
<?php
    return (string)ob_get_clean();
}

function post_card(array $b, string $variant = 'grid', int $i = 0): string
{
    $url = post_url($b);
    ob_start();
    if ($variant === 'mini'): ?>
<article class="post-mini" data-reveal style="--d:<?= $i * 0.08 ?>s">
  <a class="pm-img" href="<?= e($url) ?>"><img src="<?= e(img_src($b['cover_image'], blog_default_image())) ?>" alt="" loading="lazy"></a>
  <div>
    <h3><a href="<?= e($url) ?>"><?= e($b['title']) ?></a></h3>
    <p class="meta"><?= icon('calendar', 14) ?> <?= e(fmt_date($b['published_at'], 'M d, Y')) ?></p>
    <a class="read-more" href="<?= e($url) ?>">Read More <?= icon('arrow-right', 15) ?></a>
  </div>
</article>
<?php else: ?>
<article class="post-card" data-reveal style="--d:<?= ($i % 3) * 0.08 ?>s">
  <a class="pc-img" href="<?= e($url) ?>"><img src="<?= e(img_src($b['cover_image'], blog_default_image())) ?>" alt="" loading="lazy"><?php if ($b['category']): ?><span class="pc-cat"><?= e($b['category']) ?></span><?php endif; ?></a>
  <div class="pc-body">
    <p class="meta"><span><?= icon('calendar', 14) ?> <?= e(fmt_date($b['published_at'])) ?></span><span><?= icon('clock', 14) ?> <?= reading_time($b['content']) ?> min read</span></p>
    <h3><a href="<?= e($url) ?>"><?= e($b['title']) ?></a></h3>
    <p><?= e(excerpt($b['excerpt'] ?: $b['content'], 130)) ?></p>
    <a class="read-more" href="<?= e($url) ?>">Read More <?= icon('arrow-right', 15) ?></a>
  </div>
</article>
<?php endif;
    return (string)ob_get_clean();
}

function slide_link(string $link): string
{
    $link = trim($link);
    if ($link === '') {
        return url();
    }
    if (preg_match('#^(https?:|mailto:|tel:|\#)#', $link)) {
        return $link;
    }
    return url(ltrim(preg_replace('/\.php$/', '', $link), '/'));
}

function video_tile(array $v, int $i = 0): string
{
    $yt = youtube_id((string)$v['youtube']);
    $src = $yt ? '' : ($v['file'] !== '' ? img_src($v['file']) : '');
    if (!$yt && $src === '') {
        return '';
    }
    $attr = $yt ? 'data-video-yt="' . e($yt) . '"' : 'data-video-src="' . e($src) . '"';
    return '<button type="button" class="v-item" ' . $attr . ' data-caption="' . e($v['title']) . '" data-reveal style="--d:' . (($i % 3) * 0.08) . 's">'
        . '<img src="' . e(video_thumb($v)) . '" alt="" loading="lazy">'
        . '<span class="v-play">' . icon('play', 26) . '</span>'
        . '<span class="v-title"><b>' . e($v['title']) . '</b>' . ($v['category'] !== '' ? '<small>' . e($v['category']) . '</small>' : '') . '</span>'
        . '</button>';
}

/** Awards section. Shows real awards from Admin → Awards; until some are added it shows the school's milestones instead. */
function awards_section(array $awards, bool $light = false): string
{
    if (!$awards) {
        return ''; // no awards added yet — show nothing (no "years / centres" numbers)
    }
    ob_start(); ?>
<section class="awards-band<?= $light ? ' light' : '' ?>">
  <?= doodles() ?>
  <span class="confetti c1"></span><span class="confetti c2"></span><span class="confetti c3"></span><span class="confetti c4"></span><span class="confetti c5"></span><span class="confetti c6"></span>
  <div class="container">
    <div class="section-head align-center" data-reveal>
      <span class="eyebrow eyebrow-light"><?= $awards ? 'Awards & Recognition' : 'Milestones' ?></span>
      <h2><?= $awards ? 'Celebrated for <span class="hl">care &amp; excellence</span>' : 'Trusted by families <span class="hl">across India</span>' ?></h2>
      <p><?= $awards ? 'Recognition that reflects the love and learning our teachers bring every day.' : 'Every milestone is a family that trusted us with their little one.' ?></p>
    </div>
    <div class="awards-grid">
      <?php if ($awards): foreach ($awards as $i => $a): ?>
        <article class="award" style="--c:<?= e($a['color'] ?: '#ffb21d') ?>;--d:<?= ($i % 4) * .08 ?>s" data-reveal="zoom">
          <div class="award-medal">
            <?php if ($a['image']): ?><img src="<?= e(img_src($a['image'])) ?>" alt="<?= e($a['title']) ?>" loading="lazy"><?php else: ?><?= icon('trophy', 40) ?><?php endif; ?>
            <span class="ribbon r1"></span><span class="ribbon r2"></span>
          </div>
          <?php if ($a['year']): ?><span class="award-year"><?= e($a['year']) ?></span><?php endif; ?>
          <h3><?= e($a['title']) ?></h3>
          <?php if ($a['awarded_by']): ?><p class="award-by"><?= e($a['awarded_by']) ?></p><?php endif; ?>
          <?php if ($a['description']): ?><p class="award-desc"><?= e($a['description']) ?></p><?php endif; ?>
        </article>
      <?php endforeach; endif; ?>
    </div>
  </div>
</section>
<?php
    return (string)ob_get_clean();
}

/* ---------------------------------------------------------------- forms */

function form_errors(string $key): string
{
    $errs = $_SESSION['form_errors'][$key] ?? [];
    unset($_SESSION['form_errors'][$key]);
    if (!$errs) {
        return '';
    }
    $out = '<div class="form-alert" role="alert">' . icon('help', 20) . '<ul>';
    foreach ($errs as $er) {
        $out .= '<li>' . e($er) . '</li>';
    }
    return $out . '</ul></div>';
}

function form_success(string $key): string
{
    if (empty($_SESSION['form_ok'][$key])) {
        return '';
    }
    $msg = $_SESSION['form_ok'][$key];
    unset($_SESSION['form_ok'][$key]);
    return '<div class="form-success" role="status"><span class="fs-icon">' . icon('check', 26) . '</span><div><b>Thank you!</b><p>' . e($msg) . '</p></div></div>';
}

/**
 * Handle a public form POST with the Post/Redirect/Get pattern.
 */
function process_form(string $formKey, string $type, array $required, string $successMsg): void
{
    if (!is_post() || ($_POST['_form'] ?? '') !== $formKey) {
        return;
    }
    if (!csrf_valid()) {
        $_SESSION['form_errors'][$formKey] = ['Your session expired. Please submit the form again.'];
    } else {
        $errors = save_enquiry($type, $_POST, $required);
        if ($errors) {
            $_SESSION['form_errors'][$formKey] = $errors;
        } else {
            $_SESSION['form_ok'][$formKey] = $successMsg;
        }
    }
    $back = strtok($_SERVER['REQUEST_URI'] ?? url(), '#');
    header('Location: ' . $back . '#' . $formKey);
    exit;
}

function field(string $type, string $name, string $label, array $o = []): string
{
    $id = 'f-' . $name . '-' . substr(md5($label . ($o['form'] ?? '')), 0, 5);
    $req = !empty($o['required']);
    $val = $o['value'] ?? old($name);
    $ph = $o['placeholder'] ?? '';
    $icon = $o['icon'] ?? '';
    $wide = !empty($o['wide']) ? ' field-wide' : '';
    $html = '<div class="field' . $wide . ($icon ? ' has-icon' : '') . '"><label for="' . $id . '">' . e($label) . ($req ? ' <em>*</em>' : '') . '</label><div class="control">';
    if ($icon) {
        $html .= icon($icon, 18, 'field-ico');
    }
    $attrs = 'id="' . $id . '" name="' . e($name) . '"' . ($req ? ' required' : '') . ($ph ? ' placeholder="' . e($ph) . '"' : '');
    if ($type === 'textarea') {
        $html .= '<textarea ' . $attrs . ' rows="' . (int)($o['rows'] ?? 4) . '">' . e($val) . '</textarea>';
    } elseif ($type === 'select') {
        $html .= '<select ' . $attrs . '><option value="">' . e($o['empty'] ?? 'Select') . '</option>';
        foreach ($o['options'] ?? [] as $k => $v) {
            if (is_array($v)) { // optgroup
                $html .= '<optgroup label="' . e($k) . '">';
                foreach ($v as $kk => $vv) {
                    $html .= '<option value="' . e($kk) . '"' . ((string)$kk === (string)$val ? ' selected' : '') . '>' . e($vv) . '</option>';
                }
                $html .= '</optgroup>';
            } else {
                $key = !empty($o['assoc']) ? $k : $v;
                $html .= '<option value="' . e($key) . '"' . ((string)$key === (string)$val ? ' selected' : '') . '>' . e($v) . '</option>';
            }
        }
        $html .= '</select>';
    } else {
        $extra = $type === 'tel' ? ' inputmode="tel" autocomplete="tel"' : ($type === 'email' ? ' autocomplete="email"' : '');
        $html .= '<input type="' . e($type) . '" ' . $attrs . ' value="' . e($val) . '"' . $extra . '>';
    }
    return $html . '</div></div>';
}

function form_open(string $key): string
{
    return '<form method="post" action="#' . e($key) . '" class="form-grid" data-form novalidate>' . csrf_field()
        . '<input type="hidden" name="_form" value="' . e($key) . '">'
        . '<div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

function center_options(): array
{
    $groups = [];
    foreach (centers_list() as $c) {
        $groups[center_status($c['status'])['label']][$c['id']] = center_title($c) . ' — ' . ($c['city'] ?: $c['state']);
    }
    return $groups;
}

function states_list(): array
{
    return ['Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh',
        'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha',
        'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
        'Andaman and Nicobar Islands', 'Chandigarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Jammu & Kashmir',
        'Ladakh', 'Lakshadweep', 'Puducherry'];
}
