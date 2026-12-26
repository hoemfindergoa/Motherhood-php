<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = (string)($_GET['slug'] ?? '');
$post = $slug !== '' ? rec_first('blogs', fn($r) => $r['slug'] === $slug) : null;
$preview = $post && $post['status'] !== 'published' && current_admin();
if (!$post || ($post['status'] !== 'published' && !$preview)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
if (!$preview) {
    try {
        rec_update('blogs', (int)$post['id'], ['views' => (int)$post['views'] + 1]);
    } catch (Throwable $ex) {
    }
}
$related = array_slice(rec_sort(
    rec_where('blogs', fn($r) => $r['status'] === 'published' && (int)$r['id'] !== (int)$post['id']),
    [[fn($r) => $r['category'] === $post['category'] ? 0 : 1, 'asc'], 'published_at' => 'desc']
), 0, 3);
$shareUrl = full_url('blog/' . $post['slug']);

page_header([
    'title' => $post['meta_title'] ?: $post['title'],
    'description' => $post['meta_description'] ?: ($post['excerpt'] ?: excerpt($post['content'], 160)),
    'nav' => 'blog',
    'og_type' => 'article',
    'image' => $post['cover_image'] ? img_src($post['cover_image']) : null,
    'jsonld' => [
        '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post['title'],
        'datePublished' => date('c', strtotime((string)$post['published_at'])), 'dateModified' => date('c', strtotime((string)$post['updated_at'])),
        'author' => ['@type' => 'Organization', 'name' => $post['author'] ?: setting('site_name')],
        'publisher' => ['@type' => 'Organization', 'name' => setting('site_name')], 'mainEntityOfPage' => $shareUrl,
    ],
]);
page_hero($post['title'], ['Blog' => url('blog'), excerpt($post['title'], 40) => ''], '', $post['category'] ?: 'Article');
?>

<section class="section" style="padding-top:20px">
  <div class="container post-layout">
    <article>
      <?php if ($preview): ?><div class="soon-box"><?= icon('eye', 22) ?> Preview — this post is a draft and is not visible to visitors.</div><?php endif; ?>
      <p class="meta" data-reveal style="margin-bottom:20px">
        <span><?= icon('user', 15) ?> <?= e($post['author'] ?: 'Motherhood Team') ?></span>
        <span><?= icon('calendar', 15) ?> <?= e(fmt_date($post['published_at'], 'd M Y')) ?></span>
        <span><?= icon('clock', 15) ?> <?= reading_time($post['content']) ?> min read</span>
      </p>
      <div class="post-cover" data-reveal><img src="<?= e(img_src($post['cover_image'], blog_default_image())) ?>" alt="<?= e($post['title']) ?>"></div>
      <div class="prose" data-reveal><?= $post['content'] ?></div>
      <?php if ($post['tags']): ?>
        <ul class="chip-list"><?php foreach (array_filter(array_map('trim', explode(',', $post['tags']))) as $t): ?><li><?= icon('tag', 14) ?> <?= e($t) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <div class="share-row">
        Share:
        <a class="icon-btn" href="<?= e(wa_link('', $post['title'] . ' ' . $shareUrl)) ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><?= icon('whatsapp', 18) ?></a>
        <a class="icon-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($shareUrl)) ?>" target="_blank" rel="noopener" aria-label="Share on Facebook"><?= icon('facebook', 18) ?></a>
        <a class="icon-btn" href="https://twitter.com/intent/tweet?url=<?= e(rawurlencode($shareUrl)) ?>&text=<?= e(rawurlencode($post['title'])) ?>" target="_blank" rel="noopener" aria-label="Share on X"><?= icon('twitter', 18) ?></a>
        <a class="icon-btn" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e(rawurlencode($shareUrl)) ?>" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><?= icon('linkedin', 18) ?></a>
        <button type="button" class="btn btn-outline btn-sm" data-copy-link><?= icon('copy', 16) ?> Copy link</button>
      </div>
    </article>

    <aside class="sticky-side">
      <div class="side-card side-cta" data-reveal="right">
        <?= doodles() ?>
        <h3><?= st('banner_title') ?></h3>
        <p><?= st('banner_text') ?></p>
        <a class="btn btn-accent btn-block" href="<?= url('admission') ?>">Enroll Now <?= icon('arrow-right', 18) ?></a>
      </div>
      <?php if ($related): ?>
      <div class="side-card" data-reveal="right">
        <h3>Related articles</h3>
        <ul class="side-list">
          <?php foreach ($related as $r): ?>
            <li><a href="<?= e(post_url($r)) ?>"><img src="<?= e(img_src($r['cover_image'], blog_default_image())) ?>" alt="" loading="lazy"><span><?= e($r['title']) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
      <div class="side-card" data-reveal="right">
        <h3>Find a centre</h3>
        <ul class="side-list">
          <?php foreach (array_slice(centers_list(), 0, 5) as $c): ?>
            <li><a href="<?= e(center_url($c)) ?>"><i class="dot dot-<?= center_status($c['status'])['class'] ?>"></i> <?= e(center_title($c)) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </aside>
  </div>
</section>

<?php page_footer(); ?>
