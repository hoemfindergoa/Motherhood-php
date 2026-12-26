<?php
require __DIR__ . '/includes/bootstrap.php';

$photos = rec_sort(rec_where('gallery', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'desc']);
$videos = rec_sort(rec_where('videos', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'desc']);
$schoolNames = [];
foreach (rec_where('centers') as $c) {
    $schoolNames[(int)$c['id']] = $c['name'];
}
$cats = [];
foreach (array_merge($photos, $videos) as $m) {
    if ($m['category'] !== '') {
        $cats[$m['category']] = true;
    }
}
ksort($cats);
$tab = ($_GET['tab'] ?? '') === 'videos' ? 'videos' : 'photos';

page_header(['title' => 'Photos & Videos', 'nav' => 'gallery', 'description' => 'Photos and videos from Motherhood Preschool & Daycare — classrooms, celebrations, art, music and play.']);
page_hero('Photos & Videos', ['Photos & Videos' => ''], 'Little moments, big smiles — a peek into the joyful days at Motherhood.', 'Gallery', 'kid-boy-arms.webp');
?>

<section class="section" style="padding-top:30px">
  <div class="container">
    <div class="media-tabs big" data-media-tabs data-reveal>
      <button type="button" class="<?= $tab === 'photos' ? 'on' : '' ?>" data-media="photos"><?= icon('camera', 20) ?> Photos <b><?= count($photos) ?></b></button>
      <button type="button" class="<?= $tab === 'videos' ? 'on' : '' ?>" data-media="videos"><?= icon('video', 20) ?> Videos <b><?= count($videos) ?></b></button>
    </div>
    <?php if ($cats || count(array_filter(array_column(array_merge($photos, $videos), 'center_id')))): ?>
    <div class="media-filters" data-reveal>
      <button type="button" class="chip on" data-mfilter="">All</button>
      <?php foreach (array_keys($cats) as $cat): ?><button type="button" class="chip" data-mfilter="<?= e(mb_strtolower($cat)) ?>"><?= e($cat) ?></button><?php endforeach; ?>
      <?php foreach (array_unique(array_filter(array_map('intval', array_column(array_merge($photos, $videos), 'center_id')))) as $cid): if (!isset($schoolNames[$cid])) continue; ?>
        <button type="button" class="chip" data-mfilter="school-<?= $cid ?>"><?= icon('school', 14) ?> <?= e($schoolNames[$cid]) ?></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div data-media-panel="photos"<?= $tab === 'photos' ? '' : ' hidden' ?>>
      <?php if ($photos): ?>
      <div class="masonry">
        <?php foreach ($photos as $i => $p): ?>
          <button type="button" class="g-item m-item" data-lightbox="<?= e(img_src($p['image'])) ?>" data-caption="<?= e($p['title']) ?>" data-tags="<?= e(mb_strtolower($p['category']) . ' school-' . (int)$p['center_id']) ?>" data-reveal="zoom" style="--d:<?= ($i % 4) * .06 ?>s">
            <img src="<?= e(img_src($p['image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
            <span><?= e($p['title']) ?><?php if (isset($schoolNames[(int)$p['center_id']])): ?><small><?= e($schoolNames[(int)$p['center_id']]) ?></small><?php endif; ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
        <div class="empty-state"><?= icon('camera', 42) ?><h3>Photos coming soon</h3></div>
      <?php endif; ?>
    </div>

    <div data-media-panel="videos"<?= $tab === 'videos' ? '' : ' hidden' ?>>
      <?php if ($videos): ?>
        <div class="video-grid">
          <?php foreach ($videos as $i => $v): ?><?= str_replace('class="v-item"', 'class="v-item" data-tags="' . e(mb_strtolower($v['category']) . ' school-' . (int)$v['center_id']) . '"', video_tile($v, $i)) ?><?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state"><?= icon('video', 42) ?><h3>Videos coming soon</h3><p>Annual day, festivals and classroom moments will appear here.</p></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?= awards_section(rec_sort(rec_where('awards', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc'])) ?>

<?php page_footer(); ?>
