<?php
/**
 * SEO Proxy for Next.js Static Export Blog Posts
 * Intercepts /blog/post?slug=... to inject SEO tags before Next.js hydrates.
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
function tenant_fetch_json($url) {
    if ($url === '') return null;
    $context = stream_context_create(array('http' => array('timeout' => 5, 'ignore_errors' => true, 'header' => "User-Agent: StorefrontSeoProxy/1.0\r\n")));
    $raw = @file_get_contents($url, false, $context);
    return $raw !== false ? json_decode($raw, true) : null;
}

$slug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
if ($slug === '') {
    // Fallback to the generic layout if no slug provided
    readfile(__DIR__ . '/blog/view/index.html');
    exit;
}

// Fetch data from the LMS API
$origin = tenant_origin();
$storefront_base = storefront_base_url($origin);
$data = tenant_fetch_json($origin . "/api/v1/blog/posts/" . rawurlencode($slug));

$title = "Blog article";
$description = "Read our latest blog post.";
$image = "";
$url = $storefront_base . "/blog/" . rawurlencode($slug) . "/";

if (is_array($data)) {
    if (isset($data['ok']) && $data['ok'] && isset($data['data'])) {
        $post = $data['data'];
        
        // Prefer SEO title, fallback to post title
        $title = !empty($post['seo']['title']) ? $post['seo']['title'] : $post['title'];
        
        // Prefer SEO description, fallback to excerpt
        $description = !empty($post['seo']['description']) ? $post['seo']['description'] : $post['excerpt'];
        
        if (!empty($post['cover_image'])) {
            $image = $post['cover_image'];
        }
    }
}

// Read the generic statically exported Next.js HTML
$html_path = __DIR__ . '/blog/view/index.html';
if (!file_exists($html_path)) {
    // If the build hasn't run yet or file is missing, fallback to 404 or raw output
    http_response_code(404);
    echo "Blog post not found.";
    exit;
}

$html = file_get_contents($html_path);

// Inject SEO tags
// Replace <title>
$html = preg_replace('/<title>.*?<\/title>/is', '<title>' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</title>', $html);

// Replace meta description
$html = preg_replace('/<meta\s+name=["\']description["\']\s+content=["\'].*?["\']\s*\/?>/is', '<meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />', $html);

// Remove any existing OpenGraph and Twitter meta tags to prevent duplicates
$html = preg_replace('/<meta\s+property=["\']og:[^"\']+["\']\s+content=["\'].*?["\']\s*\/?>/is', '', $html);
$html = preg_replace('/<meta\s+name=["\']twitter:[^"\']+["\']\s+content=["\'].*?["\']\s*\/?>/is', '', $html);

// Add OpenGraph & Twitter tags right before </head>
$og_tags = '
<meta property="og:title" content="' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />
<meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />
<meta property="og:url" content="' . htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />
<meta property="og:type" content="article" />
';
if ($image !== '') {
    $og_tags .= '<meta property="og:image" content="' . htmlspecialchars($image, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />' . "\n";
    $og_tags .= '<meta name="twitter:image" content="' . htmlspecialchars($image, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />' . "\n";
}
$og_tags .= '
<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . '" />
<meta name="twitter:title" content="' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />
<meta name="twitter:description" content="' . htmlspecialchars($description, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />
';

$html = str_replace('</head>', $og_tags . '</head>', $html);

echo $html;
