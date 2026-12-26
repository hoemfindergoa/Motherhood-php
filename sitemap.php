<?php
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$urls = [['', 'weekly', '1.0'], ['about', 'monthly', '0.7'], ['programs', 'monthly', '0.8'], ['why-us', 'monthly', '0.6'],
    ['admission', 'weekly', '0.9'], ['centers', 'weekly', '0.9'], ['franchise', 'monthly', '0.8'], ['blog', 'weekly', '0.7'],
    ['career', 'monthly', '0.5'], ['contact', 'monthly', '0.7'], ['privacy-policy', 'yearly', '0.2']];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$path, $freq, $prio]) {
    echo '  <url><loc>' . e(full_url($path)) . '</loc><changefreq>' . $freq . '</changefreq><priority>' . $prio . "</priority></url>\n";
}
foreach (centers_list() as $c) {
    echo '  <url><loc>' . e(full_url('centers/' . $c['slug'])) . '</loc><lastmod>' . e(date('Y-m-d', strtotime((string)$c['updated_at']) ?: time())) . "</lastmod><priority>0.9</priority></url>\n";
}
foreach (published_posts() as $b) {
    echo '  <url><loc>' . e(full_url('blog/' . $b['slug'])) . '</loc><lastmod>' . e(date('Y-m-d', strtotime((string)$b['updated_at']) ?: time())) . "</lastmod><priority>0.6</priority></url>\n";
}
echo '</urlset>';
