<?php
// Small helper to debug which file and URI Apache is serving
if (php_sapi_name() === 'cli') {
    echo "Run this script from the browser to see server path info.\n";
    exit;
}
header('Content-Type: text/plain; charset=utf-8');
echo "__DIR__: " . __DIR__ . "\n";
echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? '(none)') . "\n";
echo "SCRIPT_FILENAME: " . ($_SERVER['SCRIPT_FILENAME'] ?? '(none)') . "\n";
?>