<?php
/**
 * Router for PHP's built-in web server (local testing only):
 *   php -S localhost:8000 server.php
 * On Apache / cPanel hosting the .htaccess file does this job instead.
 */
$root = __DIR__;
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (preg_match('#^/(includes|data)(/|$)#', $uri) || $uri === '/config.php') {
    http_response_code(403);
    exit('Forbidden');
}
if ($uri !== '/' && is_file($root . $uri) && !str_ends_with($uri, '.php')) {
    return false; // static file
}

$redirects = ['/Ourcenters' => '/centers', '/Whyus' => '/why-us', '/Programs' => '/programs', '/enroll' => '/admission', '/blogs' => '/blog'];
if (isset($redirects[rtrim($uri, '/')])) {
    header('Location: ' . $redirects[rtrim($uri, '/')], true, 301);
    exit;
}

$script = null;
if ($uri === '/' || $uri === '') {
    $script = '/index.php';
} elseif (preg_match('#^/centers/([A-Za-z0-9-]+)/?$#', $uri, $m)) {
    $_GET['slug'] = $m[1];
    $script = '/center.php';
} elseif (preg_match('#^/blog/([A-Za-z0-9-]+)/?$#', $uri, $m)) {
    $_GET['slug'] = $m[1];
    $script = '/post.php';
} elseif ($uri === '/sitemap.xml') {
    $script = '/sitemap.php';
} elseif (str_ends_with($uri, '.php') && is_file($root . $uri)) {
    $script = $uri;
} elseif (is_file($root . rtrim($uri, '/') . '.php')) {
    $script = rtrim($uri, '/') . '.php';
} elseif (is_dir($root . $uri) && is_file($root . rtrim($uri, '/') . '/index.php')) {
    $script = rtrim($uri, '/') . '/index.php';
} else {
    $script = '/404.php';
}

$_SERVER['SCRIPT_NAME'] = $script;
$_SERVER['PHP_SELF'] = $script;
$_SERVER['SCRIPT_FILENAME'] = $root . $script;
chdir(dirname($root . $script));
require $root . $script;
