<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';
require_once __DIR__ . '/MODELS/ProductoImagen.php';

use LENTESECOMERCE\MODELS\Producto;
use LENTESECOMERCE\MODELS\ProductoImagen;

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header('HTTP/1.1 404 Not Found');
    echo 'Producto no encontrado.'; exit;
}

$producto = null;
$imagenes = [];

try {
    if (class_exists('LENTESECOMERCE\\MODELS\\Producto')) {
        $pModel = new Producto();
        $producto = $pModel->findById($id);
    }
    if (!$producto) {
        // fallback query
        $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT * FROM productos WHERE id = ?');
        $stmt->execute([$id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$producto) {
        header('HTTP/1.1 404 Not Found');
        echo 'Producto no encontrado.'; exit;
    }

    if (class_exists('LENTESECOMERCE\\MODELS\\ProductoImagen')) {
        $imgModel = new ProductoImagen();
        $imagenes = $imgModel->findByProducto($id);
    } else {
        $stmt = $db->prepare('SELECT * FROM producto_imagenes WHERE producto_id = ?');
        $stmt->execute([$id]);
        $imagenes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Error interno: ' . htmlspecialchars($e->getMessage()); exit;
}

// normalize image urls
foreach ($imagenes as &$im) {
    if (!empty($im['ruta'])) {
        $im['url'] = $im['ruta'];
    } elseif (!empty($im['url'])) {
        // keep
    } else {
        $im['url'] = 'components/img/no-image.png';
    }
}

// render view
require __DIR__ . '/views/product_detail.php';

?>
