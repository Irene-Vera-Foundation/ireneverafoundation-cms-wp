<?php
// Router for PHP built-in server (Bedrock/WordPress)
$root = $_SERVER['DOCUMENT_ROOT'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path !== '/' && file_exists($root . $path) && !is_dir($root . $path)) {
    return false; // serve static files directly
}

require_once $root . '/index.php';
