<?php
require __DIR__ . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Cargar modelos necesarios en orden de dependencia
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';
require_once __DIR__ . '/MODELS/ProductoImagen.php';
require_once __DIR__ . '/MODELS/Categoria.php';
require_once __DIR__ . '/MODELS/Color.php';

use LENTESECOMERCE\MODELS\Producto;
use LENTESECOMERCE\MODELS\ProductoImagen;
use LENTESECOMERCE\MODELS\Categoria;
use LENTESECOMERCE\MODELS\Color;

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $prod = new Producto();
    $filters = [];
    foreach (['q','categoria_id','color_id','precio_min','precio_max'] as $f) {
        if (isset($_GET[$f]) && $_GET[$f] !== '') $filters[$f] = $_GET[$f];
    }
    if (!empty($filters)) {
        $productos = $prod->filter($filters, 50);
    } else {
        $productos = $prod->findAll(50);
    }
    require __DIR__ . '/views/products_list.php';
    exit;
}

if ($action === 'view' || isset($_GET['slug'])) {
    $slug = $_GET['slug'] ?? null;
    if (!$slug) {
        header('Location: index.php');
        exit;
    }
    $prod = new Producto();
    $producto = $prod->findBySlug($slug);
    if (!$producto) {
        echo "Producto no encontrado";
        exit;
    }
    $imgModel = new ProductoImagen();
    $imagenes = $imgModel->findByProducto($producto['id']);
    require __DIR__ . '/views/product_detail.php';
    exit;
}

// default
header('Location: index.php?action=list');

?>
<script>
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('/service-worker.js')
  .then(reg => console.log('Service Worker registrado:', reg))
  .catch(err => console.log('Error al registrar el Service Worker:', err));
}
</script>
