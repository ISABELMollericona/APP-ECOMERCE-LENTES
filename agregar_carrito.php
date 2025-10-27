<?php
session_start();
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';

use LENTESECOMERCE\MODELS\Producto;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    if ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json'); echo json_encode(['success'=>false,'error'=>'invalid_id']); exit;
    }
    header('Location: index.php'); exit;
}

$productModel = new Producto();
$product = $productModel->findById($id);
if (!$product) {
    if ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json'); echo json_encode(['success'=>false,'error'=>'not_found']); exit;
    }
    header('Location: index.php'); exit;
}

$cart = &$_SESSION['cart'];
if (!is_array($cart)) $cart = [];
if (isset($cart[$id])) {
    $cart[$id]['qty'] += 1;
} else {
    $cart[$id] = ['id' => $id, 'qty' => 1, 'nombre' => $product['nombre'], 'precio' => $product['precio']];
}

$item_count = array_sum(array_column($cart, 'qty'));

if ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
    header('Content-Type: application/json');
    echo json_encode(['success'=>true,'item_count'=>$item_count,'cart'=>$cart]);
    exit;
}

header('Location: carrito.php');
exit;
