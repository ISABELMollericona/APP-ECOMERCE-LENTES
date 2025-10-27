<?php
// Shim: reusar la librería phpqrcode que está en online-shop-website-template/phpqrcode
$real = __DIR__ . '/../../online-shop-website-template/phpqrcode/qrlib.php';
if (file_exists($real)) {
    require_once $real;
} else {
    // fallback: intentar ruta relativa alternativa
    $real2 = __DIR__ . '/../phpqrcode/qrlib.php';
    if (file_exists($real2)) require_once $real2;
    else trigger_error('phpqrcode no encontrado (shim)', E_USER_WARNING);
}
