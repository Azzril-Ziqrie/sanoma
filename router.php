<?php
// Only for local testing with: php -S localhost:8000 router.php
// (Apache uses the .htaccess files instead.)
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/+(data|inc)(/|$)|/\.#i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}
return false;
