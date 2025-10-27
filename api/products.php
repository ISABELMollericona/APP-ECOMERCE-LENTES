<?php
// API simple de productos -> devuelve JSON
// Intento de endurecer la salida: limpiar buffers previos y forzar header JSON
@ob_end_clean();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../MODELS/Database.php';
require_once __DIR__ . '/../MODELS/Model.php';
require_once __DIR__ . '/../MODELS/Producto.php';
// opcionales: para enriquecer la salida
if (file_exists(__DIR__ . '/../MODELS/ProductoImagen.php')) require_once __DIR__ . '/../MODELS/ProductoImagen.php';
if (file_exists(__DIR__ . '/../MODELS/Categoria.php')) require_once __DIR__ . '/../MODELS/Categoria.php';

use LENTESECOMERCE\MODELS\Producto;

try {
    $productModel = new Producto();
    $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
    $imgModel = null;
    $catModel = null;
    if (class_exists('LENTESECOMERCE\\MODELS\\ProductoImagen')) $imgModel = new LENTESECOMERCE\MODELS\ProductoImagen();
    if (class_exists('LENTESECOMERCE\\MODELS\\Categoria')) $catModel = new LENTESECOMERCE\MODELS\Categoria();

    // Obtener por id
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $p = $productModel->findById((int)$_GET['id']);
        if (!$p) {
            echo json_encode(['success' => false, 'error' => 'not_found']);
            exit;
        }
        // añadir imagen principal y nombre de categoria si es posible
        if ($imgModel) {
            $imgs = $imgModel->findByProducto($p['id']);
            $p['image'] = $imgs[0]['url'] ?? null;
        }
        if ($catModel) {
            $c = $catModel->findById($p['categoria_id'] ?? 0);
            $p['categoria_nombre'] = $c['nombre'] ?? null;
        } else {
            // intento básico: consultar tabla categorias si existe
            try {
                if (!empty($p['categoria_id'])) {
                    $st = $db->prepare('SELECT nombre FROM categorias WHERE id = ? LIMIT 1');
                    $st->execute([(int)$p['categoria_id']]);
                    $r = $st->fetch();
                    $p['categoria_nombre'] = $r['nombre'] ?? null;
                }
                } catch (\Throwable $e) { /* ignore */ }
        }
        echo json_encode(['success' => true, 'product' => $p]);
        exit;
    }

    // Obtener por slug
    if (isset($_GET['slug']) && $_GET['slug'] !== '') {
        $p = $productModel->findBySlug($_GET['slug']);
        if (!$p) {
            echo json_encode(['success' => false, 'error' => 'not_found']);
            exit;
        }
        // enriquecer con imagen y nombre de categoria si es posible
        try {
            if ($imgModel) {
                $imgs = $imgModel->findByProducto($p['id']);
                $p['image'] = $imgs[0]['url'] ?? null;
            }
            if ($catModel) {
                $c = $catModel->findById($p['categoria_id'] ?? 0);
                $p['categoria_nombre'] = $c['nombre'] ?? null;
            } else {
                if (!empty($p['categoria_id'])) {
                    $st = $db->prepare('SELECT nombre FROM categorias WHERE id = ? LIMIT 1');
                    $st->execute([(int)$p['categoria_id']]);
                    $r = $st->fetch();
                    $p['categoria_nombre'] = $r['nombre'] ?? null;
                }
            }
        } catch (\Throwable $e) { /* ignore */ }

        echo json_encode(['success' => true, 'product' => $p]);
        exit;
    }

    // Listado (posibles filtros)
    $limit = isset($_GET['limit']) && is_numeric($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) && is_numeric($_GET['offset']) ? (int)$_GET['offset'] : 0;

    $filters = [];
    foreach (['q','categoria_id','color_id','precio_min','precio_max'] as $f) {
        if (isset($_GET[$f]) && $_GET[$f] !== '') $filters[$f] = $_GET[$f];
    }

    if (!empty($filters)) {
        $items = $productModel->filter($filters, $limit, $offset);
        // intentar obtener total si el modelo provee método count/filterCount
        if (method_exists($productModel, 'count')) {
            $total = (int)$productModel->count($filters);
        } elseif (method_exists($productModel, 'filterCount')) {
            $total = (int)$productModel->filterCount($filters);
        } else {
            // fallback: hacer COUNT básico sobre tabla productos aplicando filtros mínimos
            try {
                $sql = 'SELECT COUNT(*) as c FROM productos WHERE 1=1';
                $params = [];
                if (!empty($filters['q'])) { $sql .= ' AND (nombre LIKE ? OR descripcion LIKE ?)'; $qv = '%' . $filters['q'] . '%'; $params[] = $qv; $params[] = $qv; }
                if (!empty($filters['categoria_id'])) { $sql .= ' AND categoria_id = ?'; $params[] = (int)$filters['categoria_id']; }
                if (!empty($filters['color_id'])) { $sql .= ' AND color_id = ?'; $params[] = (int)$filters['color_id']; }
                if (!empty($filters['precio_min'])) { $sql .= ' AND precio >= ?'; $params[] = (float)$filters['precio_min']; }
                if (!empty($filters['precio_max'])) { $sql .= ' AND precio <= ?'; $params[] = (float)$filters['precio_max']; }
                $stc = $db->prepare($sql);
                $stc->execute($params);
                $total = (int)($stc->fetchColumn() ?: 0);
            } catch (\Throwable $e) {
                $total = count($items);
            }
        }
    } else {
        $items = $productModel->findAll($limit, $offset);
        // total simple
        try {
            $stc = $db->query('SELECT COUNT(*) FROM productos');
            $total = (int)$stc->fetchColumn();
        } catch (\Throwable $e) {
            $total = count($items);
        }
    }

    // enriquecer cada producto con imagen principal y nombre de categoria
    foreach ($items as &$it) {
        try {
            if ($imgModel) {
                $imgs = $imgModel->findByProducto($it['id']);
                $it['image'] = $imgs[0]['url'] ?? null;
            }
            if ($catModel) {
                $c = $catModel->findById($it['categoria_id'] ?? 0);
                $it['categoria_nombre'] = $c['nombre'] ?? null;
            } else {
                if (!empty($it['categoria_id'])) {
                    $st = $db->prepare('SELECT nombre FROM categorias WHERE id = ? LIMIT 1');
                    $st->execute([(int)$it['categoria_id']]);
                    $r = $st->fetch();
                    $it['categoria_nombre'] = $r['nombre'] ?? null;
                }
            }
        } catch (\Throwable $e) {
            // ignore enrichment errors
        }
    }

    $response = ['success' => true, 'products' => $items, 'meta' => ['total' => $total ?? count($items), 'limit' => $limit, 'offset' => $offset]];
    echo json_encode($response);
    exit;

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'server_error', 'message' => $e->getMessage()]);
    exit;
}

?>
