<?php
/**
 * Dynamic XML Sitemap Generator
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

header('Content-Type: application/xml; charset=utf-8');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$pdo = Database::getConnection();
$xmlEsc = static fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$today = date('Y-m-d');

$staticPages = [
    ['index.php', 'daily', '1.0'],
    ['admissions.php', 'weekly', '0.9'],
    ['notices.php', 'daily', '0.9'],
    ['blogs.php', 'weekly', '0.8'],
    ['courses.php', 'monthly', '0.8'],
    ['infrastructure.php', 'monthly', '0.7'],
    ['verify-student.php', 'monthly', '0.7'],
    ['faculty.php', 'monthly', '0.7'],
    ['gallery.php', 'monthly', '0.6'],
    ['downloads.php', 'monthly', '0.6'],
    ['fees.php', 'monthly', '0.6'],
    ['contact.php', 'monthly', '0.6'],
    ['disclosure.php', 'monthly', '0.5'],
    ['privacy.php', 'yearly', '0.3'],
    ['terms.php', 'yearly', '0.3'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($staticPages as [$path, $freq, $prio]): ?>
  <url>
    <loc><?= $xmlEsc(site_url($path)) ?></loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq><?= $freq ?></changefreq>
    <priority><?= $prio ?></priority>
  </url>
<?php endforeach; ?>
<?php
try {
    $blogs = $pdo->query("SELECT slug, published_at FROM blogs WHERE status = 'published'")->fetchAll();
    foreach ($blogs as $b) {
        $loc = site_url('blog-detail.php?slug=' . urlencode($b['slug']));
        $lastmod = $b['published_at'] ? date('Y-m-d', strtotime($b['published_at'])) : $today;
        echo "  <url>\n";
        echo "    <loc>" . $xmlEsc($loc) . "</loc>\n";
        echo "    <lastmod>" . $xmlEsc($lastmod) . "</lastmod>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>0.7</priority>\n";
        echo "  </url>\n";
    }
} catch (Exception $e) {}
?>
</urlset>
