<?php
require __DIR__ . '/includes/bootstrap.php';

$perPage = 9;
$page = max(1, (int)($_GET['page'] ?? 1));
$cat = trim((string)($_GET['category'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$all = published_posts(0, 0, $cat, $q);
$total = count($all);
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$posts = array_slice($all, ($page - 1) * $perPage, $perPage);
$cats = [];
foreach (published_posts() as $bp) {
    if ($bp['category'] !== '') {
        $cats[$bp['category']] = ($cats[$bp['category']] ?? 0) + 1;
    }
}
ksort($cats);
$cats = array_map(fn($k, $n) => ['category' => $k, 'n' => $n], array_keys($cats), $cats);

function blog_link(array $params): string
{
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null && $v !== 1);
    return url('blog') . ($params ? '?' . http_build_query($params) : '');
}

page_header(['title' => 'Blog — Parenting & Early Learning Tips' . ($page > 1 ? ' (page ' . $page . ')' : ''), 'nav' => 'blog', 'description' => 'Ideas, tips and stories for parents of little learners from Motherhood Preschool & Daycare.']);
page_hero('Our Blog', ['Blog' => ''], 'Ideas, tips and stories for parents of little learners.', 'Latest news', 'kid-girl-stand.webp');
?>

<section class="section" style="padding-top:30px">
  <div class="container">
    <div class="blog-tools" data-reveal>
      <div class="cat-chips">
        <a class="status-tab<?= $cat === '' ? ' active' : '' ?>" href="<?= e(blog_link(['q' => $q])) ?>">All</a>
        <?php foreach ($cats as $c): ?>
          <a class="status-tab<?= $cat === $c['category'] ? ' active' : '' ?>" href="<?= e(blog_link(['category' => $c['category'], 'q' => $q])) ?>"><?= e($c['category']) ?> <span class="cnt"><?= (int)$c['n'] ?></span></a>
        <?php endforeach; ?>
      </div>
      <form class="blog-search" method="get" action="<?= url('blog') ?>">
        <?php if ($cat): ?><input type="hidden" name="category" value="<?= e($cat) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search articles…" aria-label="Search articles">
        <button class="btn btn-brand" type="submit" aria-label="Search"><?= icon('search', 18) ?></button>
      </form>
    </div>

    <?php if ($posts): ?>
      <div class="posts-grid">
        <?php foreach ($posts as $i => $p): ?><?= post_card($p, 'grid', $i) ?><?php endforeach; ?>
      </div>
      <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pages">
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?><span class="current"><?= $i ?></span><?php else: ?><a href="<?= e(blog_link(['category' => $cat, 'q' => $q, 'page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="empty-state"><?= icon('book', 42) ?><h3>No articles found</h3><p>Try a different search or <a href="<?= url('blog') ?>">see all articles</a>.</p></div>
    <?php endif; ?>
  </div>
</section>

<?php page_footer(); ?>
