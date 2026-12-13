<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
header('Content-Type: application/xml; charset=UTF-8');

require_once __DIR__ . '/blog/config/database.php';

$baseUrl = 'https://proxy.vn';

// Trang chủ, blog, 6 trang sản phẩm và 6 trang chính sách (Việc 14)
$staticPages = [
    ['loc' => $baseUrl . '/', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => $baseUrl . '/?home=blog', 'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => $baseUrl . '/?home=proxyxoay', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => $baseUrl . '/?home=muaproxy4g', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => $baseUrl . '/?home=combo', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => $baseUrl . '/?home=thuevps', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => $baseUrl . '/?home=apixoay', 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => $baseUrl . '/?home=apiv2', 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => $baseUrl . '/?home=muahang', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => $baseUrl . '/?home=sodu', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => $baseUrl . '/?home=thanhtoan', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => $baseUrl . '/?home=hoantien', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => $baseUrl . '/?home=baomat', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => $baseUrl . '/?home=dieukhoan', 'priority' => '0.6', 'changefreq' => 'monthly'],
];

// Lấy bài viết đã xuất bản, lastmod là ngày lớn hơn giữa published_at và updated_at (Việc 13)
$stmt = $pdo->query("
    SELECT slug,
           GREATEST(
               COALESCE(published_at, created_at),
               COALESCE(updated_at, created_at)
           ) AS last_mod
    FROM blog_posts
    WHERE status = 'published'
      AND (published_at IS NULL OR published_at <= NOW())
    ORDER BY published_at DESC
");
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($staticPages as $page) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($page['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
    echo '    <changefreq>' . $page['changefreq'] . "</changefreq>\n";
    echo '    <priority>' . $page['priority'] . "</priority>\n";
    echo "  </url>\n";
}

foreach ($posts as $post) {
    $ts = strtotime($post['last_mod']);
    $lastmod = $ts ? date('Y-m-d', $ts) : date('Y-m-d');
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($baseUrl . '/blogs/' . $post['slug'], ENT_XML1, 'UTF-8') . "</loc>\n";
    echo '    <lastmod>' . $lastmod . "</lastmod>\n";
    echo "    <changefreq>monthly</changefreq>\n";
    echo "    <priority>0.7</priority>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";
