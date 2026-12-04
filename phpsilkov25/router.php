<?php
declare(strict_types=1);
$root = realpath(__DIR__ . '/public');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = is_string($path) ? realpath($root . '/' . rawurldecode($path)) : false;
if ($file !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
    && is_file($file) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['css', 'js', 'png', 'jpg', 'jpeg', 'ico', 'svg'], true)) {
    return false;
}
require __DIR__ . '/public/index.php';
