<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/auth_admin.php';
require_admin('index.php');
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';
require_once __DIR__ . '/csrf.php';
// only accept POST to delete
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id) {
    $token = $_POST['_csrf'] ?? null;
    if (empty($token) || !csrf_check($token)) {
        if ($isAjax) { echo json_encode(['success'=>false,'message'=>'Token CSRF inválido']); exit; }
        header('Location: admin_products.php'); exit;
    }
    $prod = new LENTESECOMERCE\MODELS\Producto();
    $p = $prod->findById($id);
    if ($p) {
        // borrar imágenes asociadas (intentar)
        try {
            if (file_exists(__DIR__ . '/MODELS/ProductoImagen.php')) {
                require_once __DIR__ . '/MODELS/ProductoImagen.php';
                $imgModel = new LENTESECOMERCE\MODELS\ProductoImagen();
                $imgs = $imgModel->findByProducto($id);
                foreach ($imgs as $im) {
                    if (!empty($im['url']) && file_exists(__DIR__ . '/' . ltrim($im['url'], '/'))) @unlink(__DIR__ . '/' . ltrim($im['url'], '/'));
                }
            }
        } catch (Exception $e) {}
    $prod->delete($id);
    if ($isAjax) { echo json_encode(['success'=>true]); exit; }
    }
}
if ($isAjax) { echo json_encode(['success'=>false,'message'=>'Producto no encontrado']); exit; }
header('Location: admin_products.php'); exit;
