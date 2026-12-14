<?php
/**
 * Tenant-aware runtime sitemap for the reusable static storefront.
 * Course, blog and library records are read from the current institute API,
 * so publishing or deleting admin content never requires a React rebuild.
 */

function tenant_origin() {
    $host = isset($_SERVER['SERVER_NAME']) ? strtolower(trim((string) $_SERVER['SERVER_NAME'])) : '';
    if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)) return '';
    $forwarded = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) : '';
    $https = $forwarded === 'https' || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
    return ($https ? 'https://' : 'http://') . $host;
}

function storefront_base_url($origin) {
    $dir = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '/'));
    return rtrim($origin . ($dir === '/' ? '' : $dir), '/');
}

function tenant_fetch($url) {
    if ($url === '') return array();
    $context = stream_context_create(array('http' => array(
        'timeout' => 6,
        'ignore_errors' => true,
        'header' => "User-Agent: StorefrontSitemap/1.0\r\n",
    )));
    $raw = @file_get_contents($url, false, $context);
    $json = $raw !== false ? json_decode($raw, true) : null;
    return is_array($json) && !empty($json['ok']) && isset($json['data']) && is_array($json['data'])
        ? $json['data']
        : array();
}

function xml_value($value) {
    return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function add_url(&$rows, $url, $frequency, $priority, $lastmod = '') {
    if ($url === '') return;
    $rows[] = array('url' => $url, 'frequency' => $frequency, 'priority' => $priority, 'lastmod' => $lastmod);
}

$origin = tenant_origin();
$base = storefront_base_url($origin);
$rows = array();

foreach (array(
    '' => array('daily', '1.0'),
    '/courses/' => array('daily', '0.9'),
    '/free-books/' => array('weekly', '0.7'),
    '/blog/' => array('daily', '0.8'),
    '/about/' => array('monthly', '0.6'),
    '/contact/' => array('monthly', '0.6'),
    '/privacy/' => array('yearly', '0.3'),
    '/terms/' => array('yearly', '0.3'),
    '/shipping-policy/' => array('yearly', '0.3'),
    '/refund-policy/' => array('yearly', '0.3'),
) as $path => $meta) {
    add_url($rows, $base . $path, $meta[0], $meta[1]);
}

$courseData = tenant_fetch($origin . '/api/v1/catalog/courses?per_page=500&sort=newest');
$courses = isset($courseData['items']) && is_array($courseData['items']) ? $courseData['items'] : array();
foreach ($courses as $course) {
    if (!is_array($course) || empty($course['slug'])) continue;
    add_url($rows, $base . '/courses/' . rawurlencode((string) $course['slug']) . '/', 'weekly', '0.8');
}

$blogData = tenant_fetch($origin . '/api/v1/blog/posts?per_page=500');
$posts = isset($blogData['items']) && is_array($blogData['items']) ? $blogData['items'] : array();
foreach ($posts as $post) {
    if (!is_array($post) || empty($post['slug'])) continue;
    $lastmod = !empty($post['published_at']) ? substr((string) $post['published_at'], 0, 10) : '';
    add_url($rows, $base . '/blog/' . rawurlencode((string) $post['slug']) . '/', 'monthly', '0.7', $lastmod);
}

$libraryData = tenant_fetch($origin . '/api/v1/library/courses');
$libraries = isset($libraryData['items']) && is_array($libraryData['items']) ? $libraryData['items'] : array();
foreach ($libraries as $library) {
    if (!is_array($library) || empty($library['slug'])) continue;
    add_url($rows, $base . '/free-books/' . rawurlencode((string) $library['slug']) . '/', 'weekly', '0.6');
}

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=300, s-maxage=300');
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
foreach ($rows as $row) {
    echo "  <url>\n";
    echo '    <loc>' . xml_value($row['url']) . "</loc>\n";
    if ($row['lastmod'] !== '') echo '    <lastmod>' . xml_value($row['lastmod']) . "</lastmod>\n";
    echo '    <changefreq>' . xml_value($row['frequency']) . "</changefreq>\n";
    echo '    <priority>' . xml_value($row['priority']) . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";

