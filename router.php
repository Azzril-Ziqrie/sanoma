<?php
// Only for local testing with: php -S localhost:8000 router.php
// (Apache uses the .htaccess files instead.)
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/+(data|inc)(/|$)|/\.#i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}
// Same clean addresses as .htaccess: /menu serves menu.php.
$file = __DIR__ . rtrim($path, '/') . '.php';
if (!is_dir(__DIR__ . $path) && is_file($file)) {
    $_SERVER['SCRIPT_NAME'] = rtrim($path, '/') . '.php';
    $_SERVER['SCRIPT_FILENAME'] = $file;
    require $file;
    return true;
}
return false;
