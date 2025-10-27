<?php
// checkout.php - página de checkout con soporte para pago por QR simulado y COD
// Mantener lógica server-side: creación de orden, servir QR, poll y confirm_payment

// Cargar dependencias y DB
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Cargar modelos en orden de dependencia
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Categoria.php';
require_once __DIR__ . '/MODELS/Color.php';

// Obtener conexión usando el Singleton de Database
require_once __DIR__ . '/MODELS/Database.php';
$conexion = \LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();

if (session_status() === PHP_SESSION_NONE) session_start();

// Requerir usuario logueado
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Helper JSON
function json_out($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// Inicializar almacenamiento en sesión
if (!isset($_SESSION['orders'])) $_SESSION['orders'] = [];
if (!isset($_SESSION['payments'])) $_SESSION['payments'] = [];

// Cargar direcciones del usuario
$user_id = (int)$_SESSION['user_id'];
$direcciones = [];
try {
    $stmtDir = $conexion->prepare('SELECT id, alias, destinatario, direccion, ciudad, departamento, pais, telefono FROM direcciones WHERE usuario_id = :uid ORDER BY id DESC');
    $stmtDir->execute([':uid' => $user_id]);
    $direcciones = $stmtDir->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // continuar sin direcciones
}

// Crear orden (AJAX POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_order') {
    $method = isset($_POST['method']) ? $_POST['method'] : 'qr';
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0.0;
    $direccion_id = isset($_POST['direccion_id']) ? intval($_POST['direccion_id']) : 0;
    $detalles = isset($_POST['detalles']) ? trim($_POST['detalles']) : '';
    $color_puerta = isset($_POST['color_puerta']) ? trim($_POST['color_puerta']) : '';
    $order_id = uniqid('ord_');
    $order = ['id' => $order_id, 'amount' => $amount, 'method' => $method, 'status' => 'pending', 'created_at' => time(), 'direccion_id' => $direccion_id, 'detalles' => $detalles, 'color_puerta' => $color_puerta, 'user_id' => $user_id];
    $_SESSION['orders'][$order_id] = $order;

    // Si el usuario proporcionó una dirección nueva (direccion_id == 0), intentar persistirla
    // y guardar una representación legible en la sesión para mostrar en el modal.
    try {
        if ($direccion_id <= 0) {
            $address_manual = isset($_POST['address_manual']) ? trim($_POST['address_manual']) : '';
            $lat = isset($_POST['direccion_lat']) ? trim($_POST['direccion_lat']) : '';
            $lng = isset($_POST['direccion_lng']) ? trim($_POST['direccion_lng']) : '';
            if (!empty($address_manual) && isset($conexion)) {
                $stmtIns = $conexion->prepare('INSERT INTO direcciones (usuario_id, alias, destinatario, direccion, ciudad, departamento, pais, telefono, lat, lng) VALUES (:uid, :alias, :dest, :dir, :city, :dept, :pais, :tel, :lat, :lng)');
                $stmtIns->execute([
                    ':uid' => $user_id, 
                    ':alias' => 'Dirección de entrega', 
                    ':dest' => isset($_SESSION['user_name']) ? $_SESSION['user_name'] : null,
                    ':dir' => $address_manual,
                    ':city' => 'La Paz',
                    ':dept' => 'La Paz',
                    ':pais' => 'Bolivia',
                    ':tel' => null,
                    ':lat' => $lat ?: null,
                    ':lng' => $lng ?: null
                ]);
                $newDirId = $conexion->lastInsertId();
                if ($newDirId) {
                    $direccion_id = (int)$newDirId;
                    $_SESSION['orders'][$order_id]['direccion_id'] = $direccion_id;
                    $_SESSION['orders'][$order_id]['direccion'] = [
                        'id' => $direccion_id,
                        'alias' => 'Dirección de entrega',
                        'destinatario' => isset($_SESSION['user_name']) ? $_SESSION['user_name'] : null,
                        'direccion' => $address_manual,
                        'ciudad' => 'La Paz',
                        'departamento' => 'La Paz',
                        'pais' => 'Bolivia',
                        'telefono' => null,
                        'lat' => $lat,
                        'lng' => $lng
                    ];
                }
            } elseif ((!empty($lat) || !empty($lng))) {
                // No textual address provided but we have coordinates: store minimal direccion in session
                $_SESSION['orders'][$order_id]['direccion'] = ['direccion' => 'Coordenadas: ' . ($lat ?: '') . ' ' . ($lng ?: ''), 'lat' => $lat, 'lng' => $lng];
            }
        } else {
            // si seleccionó una dirección existente, cargarla para mostrar en el modal
            if (isset($conexion) && $direccion_id > 0) {
                $stmtD = $conexion->prepare('SELECT id, alias, destinatario, direccion, ciudad, departamento, pais, telefono FROM direcciones WHERE id = :id LIMIT 1');
                $stmtD->execute([':id' => $direccion_id]);
                $dirRow = $stmtD->fetch(PDO::FETCH_ASSOC);
                if ($dirRow) {
                    $_SESSION['orders'][$order_id]['direccion'] = $dirRow;
                }
            }
        }
    } catch (Exception $e) {
        // no interrumpir si falla la inserción de dirección
        error_log('checkout: no se pudo guardar/cargar dirección: ' . $e->getMessage());
    }

    // Recalculate totals on server-side from session cart to avoid client manipulation
    $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
    $serverSubtotal = 0.0;
    foreach ($cart as $it) { $serverSubtotal += (isset($it['precio']) ? floatval($it['precio']) : 0.0) * (isset($it['qty']) ? intval($it['qty']) : 0); }
    $serverShipping = ($serverSubtotal > 0) ? 10.00 : 0.00;
    $serverTotal = $serverSubtotal + $serverShipping;
    // if cart empty or server couldn't compute, fallback to client-provided amount
    if ($serverSubtotal <= 0) { $serverSubtotal = $amount; $serverShipping = 0.0; $serverTotal = $amount; }
    // persist server totals into session order
    $_SESSION['orders'][$order_id]['subtotal'] = number_format($serverSubtotal,2,'.','');
    $_SESSION['orders'][$order_id]['shipping'] = number_format($serverShipping,2,'.','');
    $_SESSION['orders'][$order_id]['amount'] = number_format($serverTotal,2,'.','');

    // Intento de persistir el pedido en la base de datos (si los modelos están disponibles).
    $dbSaved = false; $dbOrderId = null; $codigoPedido = null;
    try {
        // Cargar modelos mínimos (no fallar si no existen)
        if (file_exists(__DIR__ . '/MODELS/Model.php')) {
            require_once __DIR__ . '/MODELS/Model.php';
        }
        if (file_exists(__DIR__ . '/MODELS/Database.php')) {
            require_once __DIR__ . '/MODELS/Database.php';
        }
        if (file_exists(__DIR__ . '/MODELS/Pedido.php')) {
            require_once __DIR__ . '/MODELS/Pedido.php';
        }
        if (file_exists(__DIR__ . '/MODELS/PedidoItem.php')) {
            require_once __DIR__ . '/MODELS/PedidoItem.php';
        }

        if (class_exists('LENTESECOMERCE\\MODELS\\Pedido') && class_exists('LENTESECOMERCE\\MODELS\\PedidoItem')) {
            // Calcular subtotal y envío desde el carrito en sesión
            $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
            $subtotal = 0.0;
            foreach ($cart as $it) { $subtotal += (isset($it['precio']) ? floatval($it['precio']) : 0.0) * (isset($it['qty']) ? intval($it['qty']) : 0); }
            $shipping = ($subtotal > 0) ? 10.00 : 0.00;
            $totalCalc = $subtotal + $shipping;
            if ($subtotal <= 0) { // fallback a lo enviado por cliente
                $subtotal = $amount; $totalCalc = $amount; $shipping = 0.0;
            }

            $codigoPedido = 'P'.date('YmdHis').substr(bin2hex(random_bytes(3)),0,6);

            $pedidoModel = new \LENTESECOMERCE\MODELS\Pedido();
            $pedidoData = [
                'usuario_id' => $user_id,
                'codigo_pedido' => $codigoPedido,
                'direccion_id' => $direccion_id > 0 ? $direccion_id : null,
                'subtotal' => number_format($subtotal,2,'.',''),
                'shipping' => number_format($shipping,2,'.',''),
                'currency' => 'BOB',
                'total' => number_format($totalCalc,2,'.',''),
                'estado' => ($method === 'qr') ? 'pendiente' : 'pendiente',
                'metodo_pago' => $method,
                'payment_token' => null,
                'payment_status' => ($method === 'qr') ? 'pending' : 'pending'
            ];

            // Si es QR y ya generamos token más abajo, lo añadiremos después mediante update.
            $dbOrderId = $pedidoModel->insert($pedidoData);
                    if ($dbOrderId) {
                $dbSaved = true;
                // Insertar items
                $itemModel = new \LENTESECOMERCE\MODELS\PedidoItem();
                foreach ($cart as $pid => $it) {
                    $pId = intval($pid);
                    $qty = isset($it['qty']) ? intval($it['qty']) : 1;
                    $price = isset($it['precio']) ? floatval($it['precio']) : 0.0;
                    $itemData = [
                        'pedido_id' => $dbOrderId,
                        'producto_id' => $pId,
                        'cantidad' => $qty,
                        'precio_unitario' => number_format($price,2,'.',''),
                        'total_item' => number_format($price * $qty,2,'.','')
                    ];
                    $itemModel->insert($itemData);
                }

                // Guardar referencias en sesión para uso del frontend
                $_SESSION['orders'][$order_id]['db_id'] = $dbOrderId;
                $_SESSION['orders'][$order_id]['codigo_pedido'] = $codigoPedido;
            }
        }
    } catch (\Throwable $e) {
        error_log('checkout: error guardando pedido en BD: ' . $e->getMessage());
        // no interrumpir el flujo; el pedido queda en sesión
    }

    if ($method === 'qr') {
        $token = bin2hex(random_bytes(8));
        $base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
        // Use server-calculated total to avoid mismatch
        $confirmUrl = $base . '/checkout.php?action=confirm_payment&token=' . $token . '&amount=' . rawurlencode(number_format($serverTotal,2,'.',''));
        $qrImageUrl = $base . '/checkout.php?action=qr&token=' . $token;
        
        // Guardar token en BD y sesión
        try {
            $stmtToken = $conexion->prepare('INSERT INTO payment_tokens (token, order_id, amount, status, confirm_url) VALUES (:token, :order_id, :amount, :status, :confirm_url)');
            $stmtToken->execute([
                ':token' => $token,
                ':order_id' => $dbOrderId,
                ':amount' => floatval($_SESSION['orders'][$order_id]['amount']),
                ':status' => 'pending',
                ':confirm_url' => $confirmUrl
            ]);
        } catch (\Throwable $e) {
            error_log('checkout: error guardando token en BD: ' . $e->getMessage());
        }
        
    // Guardar token en BD
    try {
        $stmtToken = $conexion->prepare('INSERT INTO payment_tokens (token, pedido_id, amount, status, confirm_url) VALUES (:token, :pedido_id, :amount, :status, :confirm_url)');
        $stmtToken->execute([
            ':token' => $token,
            ':pedido_id' => $dbOrderId,
            ':amount' => floatval($_SESSION['orders'][$order_id]['amount']),
            ':status' => 'pending',
            ':confirm_url' => $confirmUrl
        ]);
    } catch (\PDOException $e) {
        error_log('checkout: error guardando token en BD: ' . $e->getMessage());
    }
    
    // También guardar en sesión como respaldo
    $_SESSION['payments'][$token] = [
        'order_id' => $order_id,
        'amount' => floatval($_SESSION['orders'][$order_id]['amount']),
        'status' => 'pending',
        'created_at' => time(),
        'confirm_url' => $confirmUrl
    ];
    $resp = ['success' => true, 'order_id' => $order_id, 'token' => $token, 'payment_url' => $qrImageUrl, 'confirm_url' => $confirmUrl,
             'server_subtotal' => $_SESSION['orders'][$order_id]['subtotal'], 'server_shipping' => $_SESSION['orders'][$order_id]['shipping'], 'server_total' => $_SESSION['orders'][$order_id]['amount']];
    if (!empty($_SESSION['orders'][$order_id]['direccion'])) { $resp['direccion'] = $_SESSION['orders'][$order_id]['direccion']; }
    // Debug: indicate whether servidor saved direccion in session
    $resp['server_debug'] = ['has_direccion' => !empty($_SESSION['orders'][$order_id]['direccion']), 'direccion' => (!empty($_SESSION['orders'][$order_id]['direccion']) ? $_SESSION['orders'][$order_id]['direccion'] : null)];
    if (!empty($dbSaved)) { $resp['db_saved'] = true; $resp['db_order_id'] = $dbOrderId; $resp['codigo_pedido'] = $codigoPedido; }
    json_out($resp);
    } else {
    $_SESSION['orders'][$order_id]['status'] = 'cod_pending';
    $resp = ['success' => true, 'order_id' => $order_id, 'message' => 'Orden creada para pago contra entrega.'];
    if (!empty($_SESSION['orders'][$order_id]['direccion'])) { $resp['direccion'] = $_SESSION['orders'][$order_id]['direccion']; }
    $resp['server_debug'] = ['has_direccion' => !empty($_SESSION['orders'][$order_id]['direccion']), 'direccion' => (!empty($_SESSION['orders'][$order_id]['direccion']) ? $_SESSION['orders'][$order_id]['direccion'] : null)];
    if (!empty($dbSaved)) { $resp['db_saved'] = true; $resp['db_order_id'] = $dbOrderId; $resp['codigo_pedido'] = $codigoPedido; }
    json_out($resp);
    }
}

// Servir imagen QR (action=qr)
if (isset($_GET['action']) && $_GET['action'] === 'qr' && isset($_GET['token'])) {
    $token = $_GET['token'];
    $confirmUrl = null;
    
    // Buscar primero en la BD
    try {
        $stmtToken = $conexion->prepare('SELECT confirm_url FROM payment_tokens WHERE token = :token LIMIT 1');
        $stmtToken->execute([':token' => $token]);
        if ($row = $stmtToken->fetch(PDO::FETCH_ASSOC)) {
            $confirmUrl = $row['confirm_url'];
        }
    } catch (\PDOException $e) {
        error_log('Error buscando token para QR: ' . $e->getMessage());
    }
    
    // Si no está en BD, buscar en sesión
    if (!$confirmUrl && isset($_SESSION['payments'][$token])) {
        $confirmUrl = $_SESSION['payments'][$token]['confirm_url'];
    }
    
    if (!$confirmUrl) {
        header('HTTP/1.1 404 Not Found'); 
        echo 'Token no encontrado'; 
        exit;
    }

    // Intentar endroid via composer
    $vendorAutoload = __DIR__ . '/vendor/autoload.php';
    if (file_exists($vendorAutoload)) {
        try {
            require_once $vendorAutoload;
            $writer = new \Endroid\QrCode\Writer\PngWriter();
            $qr = \Endroid\QrCode\QrCode::create($confirmUrl)->setSize(300)->setMargin(10);
            $result = $writer->write($qr);
            header('Content-Type: '.$result->getMimeType());
            header('Cache-Control: private, max-age=300');
            echo $result->getString();
            exit;
        } catch (\Throwable $e) {
            error_log('Endroid QR generation failed: '.$e->getMessage());
        }
    }

    // Fallback phpqrcode
    $candidates = [__DIR__ . '/phpqrcode/qrlib.php', __DIR__ . '/../phpqrcode/qrlib.php'];
    $qrlib = null; foreach ($candidates as $c) if (file_exists($c)) { $qrlib = $c; break; }
    if ($qrlib === null) { header('HTTP/1.1 500 Internal Server Error'); echo 'Librería phpqrcode no encontrada'; exit; }
    if (!extension_loaded('gd') && !function_exists('imagepng')) { header('HTTP/1.1 500 Internal Server Error'); echo 'Extensión GD no disponible'; exit; }
    ob_start(); $incOk = @include_once $qrlib; $libOutput = ob_get_clean(); if ($incOk === false) { header('HTTP/1.1 500 Internal Server Error'); echo 'Error cargando phpqrcode: ' . htmlspecialchars($libOutput); exit; }
    ob_start(); try { QRcode::png($confirmUrl, false, QR_ECLEVEL_L, 6, 2); $imageData = ob_get_clean(); } catch (Exception $e) { ob_end_clean(); header('HTTP/1.1 500 Internal Server Error'); echo 'Error generando QR: ' . htmlspecialchars($e->getMessage()); exit; }
    if ($imageData === '' || strpos($imageData, '<') === 0) { header('HTTP/1.1 500 Internal Server Error'); echo 'Error: la generación del QR produjo salida inesperada.'; exit; }
    header('Content-Type: image/png'); header('Cache-Control: private, max-age=300'); echo $imageData; exit;
}

// Endpoint ipgeo
if (isset($_GET['action']) && $_GET['action'] === 'ipgeo') {
    header('Content-Type: application/json; charset=utf-8');
    $apiUrl = 'http://ip-api.com/json/'; $data = null;
    if (ini_get('allow_url_fopen')) { $raw = @file_get_contents($apiUrl); if ($raw !== false) $data = json_decode($raw, true); }
    if ($data === null && function_exists('curl_version')) { $ch = curl_init($apiUrl); curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); curl_setopt($ch, CURLOPT_TIMEOUT, 5); $raw = curl_exec($ch); curl_close($ch); if ($raw !== false) $data = json_decode($raw, true); }
    if (!$data || !isset($data['lat']) || !isset($data['lon'])) { echo json_encode(['success' => false, 'message' => 'No se pudo obtener ubicación por IP']); exit; }
    echo json_encode(['success' => true, 'lat' => $data['lat'], 'lng' => $data['lon'], 'city'=>($data['city']?:''), 'region'=>($data['regionName']?:'')]); exit;
}

// Poll de estado de pago
if (isset($_GET['action']) && $_GET['action'] === 'poll' && isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Buscar primero en la BD
    try {
        $stmtToken = $conexion->prepare('SELECT pt.*, p.codigo_pedido FROM payment_tokens pt LEFT JOIN pedidos p ON p.id = pt.pedido_id WHERE pt.token = :token LIMIT 1');
        $stmtToken->execute([':token' => $token]);
        if ($row = $stmtToken->fetch(PDO::FETCH_ASSOC)) {
            json_out([
                'success' => true,
                'status' => $row['status'],
                'order_id' => $row['pedido_id'],
                'codigo_pedido' => $row['codigo_pedido']
            ]);
        }
    } catch (\PDOException $e) {
        error_log('Error en poll de token: ' . $e->getMessage());
    }
    
    // Si no está en BD, buscar en sesión como fallback
    if (isset($_SESSION['payments'][$token])) {
        $p = $_SESSION['payments'][$token];
        json_out(['success' => true, 'status' => $p['status'], 'order_id' => $p['order_id']]);
    }
    
    json_out(['success' => false, 'message' => 'Token no encontrado']);
}

// Obtener detalles de una orden (sesión y desde BD si está persistida)
if (isset($_GET['action']) && $_GET['action'] === 'get_order' && (isset($_GET['order_id']) || isset($_GET['codigo']))) {
    $order = null; $order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null; $codigo = isset($_GET['codigo']) ? $_GET['codigo'] : null;
    if ($order_id && isset($_SESSION['orders'][$order_id])) {
        $order = $_SESSION['orders'][$order_id];
    } elseif ($codigo) {
        // buscar por codigo en sesión
        foreach ($_SESSION['orders'] as $o) { if (!empty($o['codigo_pedido']) && $o['codigo_pedido'] === $codigo) { $order = $o; break; } }
    }
    $resp = ['success' => false, 'message' => 'Orden no encontrada'];
    if ($order) {
        $resp = ['success' => true, 'order' => $order];
        // Si hay referencia a BD, intentar recuperar items y dirección desde la BD
        if (!empty($order['db_id']) || !empty($order['codigo_pedido'])) {
            try {
                $pid = !empty($order['db_id']) ? intval($order['db_id']) : null;
                $codigoP = !empty($order['codigo_pedido']) ? $order['codigo_pedido'] : null;
                // Preferir consulta directa con la conexión principal si existe
                if (isset($conexion) && ($pid || $codigoP)) {
                    if ($pid) {
                        $stmt = $conexion->prepare('SELECT * FROM pedidos WHERE id = :id LIMIT 1');
                        $stmt->execute([':id' => $pid]);
                        $pedidoRow = $stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        $stmt = $conexion->prepare('SELECT * FROM pedidos WHERE codigo_pedido = :c LIMIT 1');
                        $stmt->execute([':c' => $codigoP]);
                        $pedidoRow = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    if ($pedidoRow) {
                        $resp['db'] = ['pedido' => $pedidoRow];
                        // items
                        $stmt2 = $conexion->prepare('SELECT pi.*, p.nombre as producto_nombre FROM pedido_items pi LEFT JOIN productos p ON p.id = pi.producto_id WHERE pi.pedido_id = :pid');
                        $stmt2->execute([':pid' => $pedidoRow['id']]);
                        $items = $stmt2->fetchAll(PDO::FETCH_ASSOC);
                        $resp['db']['items'] = $items;
                        // dirección
                        if (!empty($pedidoRow['direccion_id'])) {
                            $stmt3 = $conexion->prepare('SELECT id, alias, destinatario, direccion, ciudad, departamento, pais, telefono FROM direcciones WHERE id = :id LIMIT 1');
                            $stmt3->execute([':id' => $pedidoRow['direccion_id']]);
                            $dir = $stmt3->fetch(PDO::FETCH_ASSOC);
                            $resp['db']['direccion'] = $dir;
                        }
                    }
                }
            } catch (Exception $e) {
                // no interrumpir
            }
        }
    }
    json_out($resp);
}

// Confirmación (simula escaneo del QR)
if (isset($_GET['action']) && $_GET['action'] === 'confirm_payment' && isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Buscar el token en la BD primero
    $stored = null;
    try {
        $stmtToken = $conexion->prepare('SELECT * FROM payment_tokens WHERE token = :token LIMIT 1');
        $stmtToken->execute([':token' => $token]);
        $tokenRow = $stmtToken->fetch(PDO::FETCH_ASSOC);
        if ($tokenRow) {
            $stored = $tokenRow;
        }
    } catch (\Throwable $e) {
        error_log('checkout: error buscando token en BD: ' . $e->getMessage());
    }
    
    // Fallback a sesión si no está en BD
    if (!$stored && isset($_SESSION['payments'][$token])) {
        $stored = $_SESSION['payments'][$token];
    }
    
    if ($stored) {
        // Verificar monto si se proporciona
        if (isset($_GET['amount'])) {
            $amtParam = floatval($_GET['amount']); 
            $storedAmt = isset($stored['amount']) ? floatval($stored['amount']) : 0.0;
            if (abs($amtParam - $storedAmt) > 0.01) { 
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
                    json_out(['success' => false, 'message' => 'Monto no coincide']); 
                echo 'Monto no coincide'; 
                exit; 
            }
        }
        // Actualizar estado en BD primero
        try {
            $stmtUpdateToken = $conexion->prepare('UPDATE payment_tokens SET status = :status WHERE token = :token');
            $stmtUpdateToken->execute([':status' => 'paid', ':token' => $token]);
            
            // Si el token viene de BD, obtener el pedido_id de ahí
            if (isset($stored['pedido_id'])) {
                $stmtPedido = $conexion->prepare('SELECT codigo_pedido FROM pedidos WHERE id = :id');
                $stmtPedido->execute([':id' => $stored['pedido_id']]);
                $pedidoRow = $stmtPedido->fetch(PDO::FETCH_ASSOC);
                $codigoPedido = $pedidoRow ? $pedidoRow['codigo_pedido'] : null;
                
                // Actualizar estado del pedido
                $stmtUpdate = $conexion->prepare('UPDATE pedidos SET estado = :estado, payment_status = :payment_status, payment_token = :token WHERE id = :id');
                $stmtUpdate->execute([
                    ':estado' => 'pagado',
                    ':payment_status' => 'paid',
                    ':token' => $token,
                    ':id' => $stored['pedido_id']
                ]);
            }
        } catch (\PDOException $e) {
            error_log('Error actualizando estado de pago: ' . $e->getMessage());
        }

        // Si tenemos la orden en sesión, actualizar también ahí
        $order_id = isset($_SESSION['payments'][$token]['order_id']) ? $_SESSION['payments'][$token]['order_id'] : null;
        if ($order_id && isset($_SESSION['orders'][$order_id])) {
            $_SESSION['orders'][$order_id]['status'] = 'paid';
            // Si la orden fue persistida en BD, actualizar su estado a 'paid' y registrar token de pago
            try {
                $ord = &$_SESSION['orders'][$order_id];
                $dbId = !empty($ord['db_id']) ? intval($ord['db_id']) : null;
                $codigoP = !empty($ord['codigo_pedido']) ? $ord['codigo_pedido'] : null;
                if ((isset($conexion) && ($dbId || $codigoP))) {
                    if ($dbId) {
                        $stmtu = $conexion->prepare('UPDATE pedidos SET estado = :e, payment_status = :ps, payment_token = :pt WHERE id = :id');
                        $stmtu->execute([':e' => 'pagado', ':ps' => 'paid', ':pt' => $token, ':id' => $dbId]);
                    } else {
                        $stmtu = $conexion->prepare('UPDATE pedidos SET estado = :e, payment_status = :ps, payment_token = :pt WHERE codigo_pedido = :c');
                        $stmtu->execute([':e' => 'pagado', ':ps' => 'paid', ':pt' => $token, ':c' => $codigoP]);
                    }
                    // marcar también en sesión que la BD refleja el pago
                    $_SESSION['orders'][$order_id]['db_status'] = 'pagado';
                }
            } catch (\Throwable $e) {
                error_log('checkout: no se pudo actualizar estado del pedido en BD: ' . $e->getMessage());
            }
        }
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') { 
            json_out(['success' => true, 'message' => 'Pago confirmado', 'order_id' => $order_id, 'codigo_pedido' => $codigoPedido]); 
        }
        // Render simple page for non-AJAX
        ?><!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Pago confirmado</title><link href="css/style.css" rel="stylesheet"></head><body><div class="container">
            <h2>Pago recibido</h2><p>Gracias, el pago para el pedido <strong><?php echo htmlspecialchars($codigoPedido ?: 'No disponible'); ?></strong> ha sido recibido correctamente.</p></div></body>
        </html><?php
        exit;
    }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') json_out(['success' => false, 'message' => 'Token no válido']);
    echo 'Token no válido'; exit;
}

// Si llegamos aquí, renderizamos la página de checkout
?>
<?php
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($basePath === '' || $basePath === '.') $basePath = '';
function asset($path) {
    global $basePath;
    return $basePath . '/' . ltrim($path, '/');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#2563eb">

    <meta charset="utf-8">
    <title>Nova Vision - Checkout</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="<?= asset('img/favicon.ico') ?>" rel="icon">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('components/css/bootstrap.min.css') ?>">
    <link href="<?= asset('components/lib/animate/animate.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('components/lib/owlcarousel/assets/owl.carousel.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('components/css/style.css') ?>" rel="stylesheet">
    <style>#qrModal .modal-dialog{max-width:420px}.qr-canvas{width:300px;height:300px;margin:0 auto}</style>
</head>
<body class="bg-gray-50">
<?php include __DIR__ . '/views/partials/header.php'; ?>

    <div class="container-fluid pb-4">
        <div class="row px-xl-5"><div class="col-12"><nav aria-label="breadcrumb" class="bg-light px-3 py-2 mb-4 rounded"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="index.php">Inicio</a></li><li class="breadcrumb-item"><a href="shop.php">Tienda</a></li><li class="breadcrumb-item active" aria-current="page">Checkout</li></ol></nav></div></div>

    <div class="container pb-5">
        <div class="row">
            <div class="col-lg-8 mb-4">
                <h4 class="mb-4">Dirección de envío</h4>
                <form id="checkout-form">
                    <h4 class="mb-3">Método de pago</h4>
                    <div class="form-group">
                        <select class="form-control" id="payment-method" name="method">
                            <option value="" selected disabled>Selecciona un método de pago</option>
                            <option value="qr">Pago por QR</option>
                            <option value="cod">Contra entrega (COD)</option>
                        </select>
                        <div id="payment-status" class="mt-2 d-none">
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> Pago completado exitosamente
                            </div>
                        </div>
                    </div>
                        <div>
                        <p>Usa el mapa para seleccionar la dirección o escribe manualmente.</p>
                        <div class="form-group">
                            <button type="button" id="use-my-location" class="btn btn-outline-primary">Usar mi ubicación</button>
                            <small id="loc-status" class="form-text text-muted" style="display:inline-block;margin-left:10px"></small>
                        </div>
                        <div class="form-group"><input class="form-control" id="address-input" name="address_manual" placeholder="Dirección completa"></div>
                        <div class="form-group"><div id="map" style="width:100%;height:300px;background:#eee;">Cargando mapa...</div>
                        <input type="hidden" id="direccion_lat" name="direccion_lat" value="">
                        <input type="hidden" id="direccion_lng" name="direccion_lng" value="">
                        <small class="form-text text-muted">Arrastra el pin para ajustar la ubicación.</small></div>
                    </div>
                    <div class="form-group"><label for="detalles">Detalles (ej: horario de entrega)</label><textarea id="detalles" class="form-control" placeholder="Dejar intercomunicador, horario, etc."></textarea></div>
                    <div class="form-group"><label for="color_puerta">Color de puerta (opcional)</label><input id="color_puerta" class="form-control" type="text" placeholder="Ej: blanco, #FFFFFF"></div>
                </form>
            </div>
            <div class="col-lg-4">
                <div class="card border-secondary mb-3"><div class="card-body"><h5 class="mb-3">Resumen del pedido</h5>
                        <?php
                            // Calcular totales desde el carrito en sesión (fuente de verdad)
                            $cart_for_summary = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
                            $subtotal = 0.0;
                            foreach ($cart_for_summary as $citem) {
                                $precio = isset($citem['precio']) ? floatval($citem['precio']) : 0.0;
                                $qty = isset($citem['qty']) ? intval($citem['qty']) : 0;
                                $subtotal += $precio * $qty;
                            }
                            $shipping = ($subtotal > 0) ? 10.00 : 0.00;
                            $total = $subtotal + $shipping;
                        ?>
                        <div class="d-flex justify-content-between mb-2"><h6>Subtotal</h6><h6 id="checkout-subtotal"><?= number_format($subtotal,2) ?> Bs</h6></div>
                        <div class="d-flex justify-content-between mb-2"><h6>Envío</h6><h6 id="checkout-shipping"><?= number_format($shipping,2) ?> Bs</h6></div>
                        <div class="d-flex justify-content-between mb-3"><h6>Total</h6><h6 id="checkout-total"><?= number_format($total,2) ?> Bs</h6></div>
                        <button id="place-order" class="btn btn-primary btn-block">Realizar pedido</button>
                    </div></div>
                    <!-- Debug panel visible en la UI para ayudar sin consola -->
                    <div id="checkout-debug" style="margin-top:8px;font-size:13px;color:#333"></div>
            </div>
        </div>
    </div>

    <!-- Modal QR -->
    <div class="modal fade" id="qrModal" tabindex="-1" role="dialog"><div class="modal-dialog" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Escanea para pagar</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div><div class="modal-body text-center"><div id="qrContainer" class="qr-canvas"><canvas id="qrCanvas" style="display:none;width:300px;height:300px;"></canvas></div><p class="mt-3" id="qr-instructions">Escanea este código con tu app bancaria para completar el pago.</p><p id="qr-amount" class="font-weight-bold mt-2"></p><p id="qr-status" class="text-success d-none">Pago recibido. Procesando...</p><div id="qr-debug" style="margin-top:10px;display:none;"><button id="simulate-pay" class="btn btn-sm btn-success">Simular pago</button><small class="text-muted d-block mt-1">(Solo para pruebas)</small></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button></div></div></div></div>

        <!-- Modal Pedido Guardado (solo lectura, detallado) -->
        <div class="modal fade" id="orderSavedModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detalles del pedido</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body" id="order-saved-body">
                        <div id="order-summary">
                            <p><strong>Pedido ID:</strong> <span id="saved-order-id">-</span></p>
                            <p><strong>Código:</strong> <span id="saved-codigo-display">-</span></p>
                            <p><strong>Estado:</strong> <span id="saved-order-status">-</span></p>
                            <p><strong>Método:</strong> <span id="saved-order-method">-</span></p>
                            <p><strong>Total:</strong> <span id="saved-order-total">-</span></p>
                        </div>
                        <hr>
                        <div id="order-address">
                            <h6>Dirección de envío</h6>
                            <div id="saved-dir-content"><em>No disponible</em></div>
                        </div>
                        <hr>
                        <div id="order-items">
                            <h6>Items</h6>
                            <div id="saved-items-list"><em>No hay items guardados</em></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                        <a id="view-order-link" href="mis_pedidos.php" class="btn btn-primary">Ver más</a>
                    </div>
                </div>
            </div>
        </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="<?= asset('components/lib/easing/easing.min.js') ?>"></script>
    <script src="<?= asset('components/lib/owlcarousel/owl.carousel.min.js') ?>"></script>
    <script src="<?= asset('components/mail/jqBootstrapValidation.min.js') ?>"></script>
    <script src="<?= asset('components/mail/contact.js') ?>"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDfWcGxl9CqPWxHIuoBI-8FE9sJDF9mE60&libraries=places"></script>

    <script>
    (function(){
        var placeBtn = document.getElementById('place-order');
        var qrModal = $('#qrModal');
        var qrCanvas = document.getElementById('qrCanvas');
        var qr = null, pollInterval = null;
        var currentToken = null, currentOrderId = null, orderPaid = false;

                // Inicializar mapa y centrar en ubicación actual
        try {
            if (typeof initCheckoutMap === 'function') initCheckoutMap();
        } catch(e) { console.error('initCheckoutMap error', e); }
        // Intentar geolocalización para centrar
        var status = document.getElementById('loc-status'); 
        if (status) status.innerText = 'Obteniendo ubicación...';
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos){
                var lat = pos.coords.latitude, lng = pos.coords.longitude;
                if (window.checkoutMap && window.checkoutMarker) {
                    var latlng = {lat: lat, lng: lng};
                    window.checkoutMap.setCenter(latlng); 
                    window.checkoutMap.setZoom(16);
                    window.checkoutMarker.setPosition(latlng);
                    var latIn = document.getElementById('direccion_lat'); if (latIn) latIn.value = lat;
                    var lngIn = document.getElementById('direccion_lng'); if (lngIn) lngIn.value = lng;
                }
                if (status) status.innerText = 'Ubicación establecida.';
            }, function(err){
                // fallback a ipgeo
                fetch(window.location.pathname + '?action=ipgeo', { credentials: 'same-origin' }).then(r=>r.json()).then(function(data){ if (data && data.success) {
                    var lat = parseFloat(data.lat), lng = parseFloat(data.lng);
                    if (window.checkoutMap && window.checkoutMarker) {
                        var latlng = {lat: lat, lng: lng};
                        window.checkoutMap.setCenter(latlng); window.checkoutMap.setZoom(12);
                        window.checkoutMarker.setPosition(latlng);
                        var latIn = document.getElementById('direccion_lat'); if (latIn) latIn.value = lat;
                        var lngIn = document.getElementById('direccion_lng'); if (lngIn) lngIn.value = lng;
                    }
                    if (status) status.innerText = 'Ubicación aproximada establecida.';
                } else { if (status) status.innerText = 'No se pudo obtener ubicación'; } }).catch(function(){ if (status) status.innerText = 'Error al obtener ubicación'; });
            });
        } else {
            // fallback ipgeo si geolocation no disponible
            fetch(window.location.pathname + '?action=ipgeo', { credentials: 'same-origin' }).then(r=>r.json()).then(function(data){ if (data && data.success) {
                var lat = parseFloat(data.lat), lng = parseFloat(data.lng);
                if (window.checkoutMap && window.checkoutMarker) {
                    var latlng = {lat: lat, lng: lng};
                    window.checkoutMap.setCenter(latlng); window.checkoutMap.setZoom(12);
                    window.checkoutMarker.setPosition(latlng);
                    var latIn = document.getElementById('direccion_lat'); if (latIn) latIn.value = lat;
                    var lngIn = document.getElementById('direccion_lng'); if (lngIn) lngIn.value = lng;
                }
                if (status) status.innerText = 'Ubicación aproximada establecida.';
            } else { if (status) status.innerText = 'No se pudo obtener ubicación'; } }).catch(function(){ if (status) status.innerText = 'Error al obtener ubicación'; });
        }

        // Inicializar mapa de checkout cuando se muestra la sección de nueva dirección
        function initCheckoutMap(){
            try {
                if (typeof google === 'undefined' || !document.getElementById('map')) return;
                var mapEl = document.getElementById('map');
                var defaultPos = { lat: -16.5, lng: -68.15 };
                // Crear mapa si no existe
                if (!window.checkoutMap) {
                    window.checkoutMap = new google.maps.Map(mapEl, { center: defaultPos, zoom: 12 });
                    window.checkoutMarker = new google.maps.Marker({ position: defaultPos, map: window.checkoutMap, draggable: true });
                    // Al arrastrar, actualizar hidden inputs
                    google.maps.event.addListener(window.checkoutMarker, 'dragend', function(){
                        var pos = window.checkoutMarker.getPosition();
                        if (pos) {
                            var lat = pos.lat(); var lng = pos.lng();
                            var latIn = document.getElementById('direccion_lat');
                            var lngIn = document.getElementById('direccion_lng');
                            if (latIn) latIn.value = lat;
                            if (lngIn) lngIn.value = lng;
                        }
                    });
                }
            } catch (e) {
                console.error('initCheckoutMap error', e);
            }
        }

        // Botón "Usar mi ubicación"
        var useMyLocBtn = document.getElementById('use-my-location');
        if (useMyLocBtn) {
            useMyLocBtn.addEventListener('click', function(){
                var status = document.getElementById('loc-status'); if (status) status.innerText = 'Obteniendo ubicación...';
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function(pos){
                        var lat = pos.coords.latitude, lng = pos.coords.longitude;
                        initCheckoutMap();
                        if (window.checkoutMap && window.checkoutMarker) {
                            var latlng = {lat: lat, lng: lng};
                            window.checkoutMap.setCenter(latlng); window.checkoutMap.setZoom(16);
                            window.checkoutMarker.setPosition(latlng);
                            var latIn = document.getElementById('direccion_lat'); if (latIn) latIn.value = lat;
                            var lngIn = document.getElementById('direccion_lng'); if (lngIn) lngIn.value = lng;
                        }
                        if (status) status.innerText = 'Ubicación establecida.';
                    }, function(err){
                        // Fallback a IP geolocation
                        fetch(window.location.pathname + '?action=ipgeo', { credentials: 'same-origin' })
                        .then(function(r){ return r.json(); })
                        .then(function(data){ if (data && data.success) {
                            initCheckoutMap();
                            var lat = parseFloat(data.lat), lng = parseFloat(data.lng);
                            if (window.checkoutMap && window.checkoutMarker) {
                                var latlng = {lat: lat, lng: lng};
                                window.checkoutMap.setCenter(latlng); window.checkoutMap.setZoom(12);
                                window.checkoutMarker.setPosition(latlng);
                                var latIn = document.getElementById('direccion_lat'); if (latIn) latIn.value = lat;
                                var lngIn = document.getElementById('direccion_lng'); if (lngIn) lngIn.value = lng;
                            }
                            if (status) status.innerText = 'Ubicación aproximada establecida.';
                        } else { if (status) status.innerText = 'No se pudo obtener ubicación por IP'; } }).catch(function(){ if (status) status.innerText = 'Error al obtener ubicación'; });
                    });
                } else {
                    // sin geolocalización, intentar ipgeo
                    fetch(window.location.pathname + '?action=ipgeo', { credentials: 'same-origin' })
                    .then(function(r){ return r.json(); })
                    .then(function(data){ if (data && data.success) {
                        initCheckoutMap();
                        var lat = parseFloat(data.lat), lng = parseFloat(data.lng);
                        if (window.checkoutMap && window.checkoutMarker) {
                            var latlng = {lat: lat, lng: lng};
                            window.checkoutMap.setCenter(latlng); window.checkoutMap.setZoom(12);
                            window.checkoutMarker.setPosition(latlng);
                            var latIn = document.getElementById('direccion_lat'); if (latIn) latIn.value = lat;
                            var lngIn = document.getElementById('direccion_lng'); if (lngIn) lngIn.value = lng;
                        }
                        if (status) status.innerText = 'Ubicación aproximada establecida.';
                    } else { if (status) status.innerText = 'No se pudo obtener ubicación por IP'; } }).catch(function(){ if (status) status.innerText = 'Error al obtener ubicación'; });
                }
            });
        }

        var paymentMethod = document.getElementById('payment-method');
        if (paymentMethod) {
            paymentMethod.addEventListener('change', function(){ if (!this.value) return; if (this.value === 'qr') { placeBtn.click(); } });
        }


        // small helper to escape HTML for safe insertion
    function escapeHtml(str){ if (str === null || str === undefined) return ''; return String(str).replace(/[&<>"'`]/g, function(s){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','`':'&#96;'}[s]; }); }

        // Debug helper: append messages to #checkout-debug
        function debugLog(msg){
            try {
                var d = document.getElementById('checkout-debug'); if (!d) return;
                var p = document.createElement('div'); p.style.marginTop='6px'; p.innerText = (new Date()).toLocaleTimeString() + ' - ' + msg; d.appendChild(p);
            } catch(e){}
        }

        // Translate internal status codes to Spanish labels (available to all handlers)
        function translateStatus(code){
            if (!code) return '-';
            var c = String(code).toLowerCase();
            switch(c){
                case 'paid':
                case 'pagado':
                    return 'Pagado';
                case 'pendiente':
                case 'pending':
                    return 'Pendiente';
                case 'enviado':
                    return 'Enviado';
                case 'entregado':
                    return 'Entregado';
                case 'cancelado':
                    return 'Cancelado';
                default:
                    return c.charAt(0).toUpperCase() + c.slice(1);
            }
        }
        function formatDireccion(d){
            if (!d) return '<em>No disponible</em>';
            if (typeof d === 'string') return '<div>' + escapeHtml(d) + '</div>';
            var out = '<div>' + (d.alias?('<strong>'+escapeHtml(d.alias)+'</strong><br>'):'') + escapeHtml(d.destinatario || '') + (d.destinatario?'<br>':'') + escapeHtml(d.direccion || '') + (d.direccion?'<br>':'') + escapeHtml(d.ciudad || '') + (d.ciudad?' ':'') + escapeHtml(d.departamento || '') + (d.ciudad || d.departamento?'<br>':'') + escapeHtml(d.pais || '') + (d.pais?'<br>':'') + (d.telefono?('Tel: '+escapeHtml(d.telefono)):'') + '</div>';
            return out;
        }

        // Mostrar detalles completos de una orden pagada: solicita endpoint get_order y renderiza modal
        function showPaidOrderDetails(orderIdOrCodigo){
            try {
                var params = [];
                if (orderIdOrCodigo && orderIdOrCodigo.indexOf('P') === 0) params.push('codigo=' + encodeURIComponent(orderIdOrCodigo));
                else if (orderIdOrCodigo) params.push('order_id=' + encodeURIComponent(orderIdOrCodigo));
                else if (window.currentDbOrderId) params.push('order_id=' + encodeURIComponent(window.currentDbOrderId));
                else if (window.currentCodigoPedido) params.push('codigo=' + encodeURIComponent(window.currentCodigoPedido));
                var url = window.location.pathname + '?action=get_order' + (params.length ? '&' + params.join('&') : '');
                fetch(url, { credentials: 'same-origin' }).then(function(r){ return r.json(); }).then(function(j){
                    if (!j || !j.success) { console.warn('Orden no encontrada via get_order'); return; }
                    // Reuse the rendering code path by simulating a click that triggers the existing handler
                    // Directly populate DOM similarly to the other handler
                    var ord = j.order || {};
                    document.getElementById('saved-order-id').innerText = ord.id || (j.db && j.db.pedido && j.db.pedido.id) || '-';
                    document.getElementById('saved-codigo-display').innerText = ord.codigo_pedido || (j.db && j.db.pedido && j.db.pedido.codigo_pedido) || '-';
                    var rawStatus = ord.status || (j.db && j.db.pedido && j.db.pedido.estado) || '-';
                    document.getElementById('saved-order-status').innerText = translateStatus(rawStatus);
                    document.getElementById('saved-order-method').innerText = ord.method || (j.db && j.db.pedido && j.db.pedido.metodo_pago) || '-';
                    document.getElementById('saved-order-total').innerText = (ord.amount ? (ord.amount + ' Bs') : (j.db && j.db.pedido && j.db.pedido.total ? (j.db.pedido.total + ' Bs') : (document.getElementById('checkout-total') ? document.getElementById('checkout-total').innerText : '-')));
                    var dirHtml = '<em>No disponible</em>';
                    // Preferir la representación en sesión (ord.direccion) si existe
                    if (ord && ord.direccion) {
                        var d = ord.direccion;
                        if (typeof d === 'string') {
                            dirHtml = '<div>' + escapeHtml(d) + '</div>';
                        } else {
                            dirHtml = '<div>' + (d.alias?('<strong>'+escapeHtml(d.alias)+'</strong><br>'):'') + escapeHtml(d.destinatario || '') + '<br>' + escapeHtml(d.direccion || '') + '<br>' + escapeHtml(d.ciudad || '') + ' ' + escapeHtml(d.departamento || '') + '<br>' + escapeHtml(d.pais || '') + '<br>Tel: ' + escapeHtml(d.telefono || '') + '</div>';
                        }
                    } else if (j.db && j.db.direccion) {
                        var d = j.db.direccion;
                        dirHtml = '<div>' + (d.alias?('<strong>'+escapeHtml(d.alias)+'</strong><br>'):'') + escapeHtml(d.destinatario || '') + '<br>' + escapeHtml(d.direccion || '') + '<br>' + escapeHtml(d.ciudad || '') + ' ' + escapeHtml(d.departamento || '') + '<br>' + escapeHtml(d.pais || '') + '<br>Tel: ' + escapeHtml(d.telefono || '') + '</div>';
                    } else if (ord && ord.direccion_id) {
                        dirHtml = '<div>ID dirección: ' + escapeHtml(''+ord.direccion_id) + '</div>';
                    }
                    document.getElementById('saved-dir-content').innerHTML = dirHtml;
                    var itemsHtml = '<em>No hay items guardados</em>';
                    if (j.db && Array.isArray(j.db.items) && j.db.items.length) {
                        itemsHtml = '<table class="table table-sm"><thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Total</th></tr></thead><tbody>';
                        j.db.items.forEach(function(it){ itemsHtml += '<tr><td>'+escapeHtml(it.producto_nombre || it.producto_id) +'</td><td>'+escapeHtml(it.cantidad)+'</td><td>'+escapeHtml(it.precio_unitario)+' Bs</td><td>'+escapeHtml(it.total_item)+' Bs</td></tr>'; });
                        itemsHtml += '</tbody></table>';
                    } else if (Array.isArray(ord.items) && ord.items.length) {
                        itemsHtml = '<ul>'; ord.items.forEach(function(it){ itemsHtml += '<li>'+escapeHtml(it.nombre || it.producto_id) + ' x' + escapeHtml(it.qty || it.cantidad || 1) + ' - ' + escapeHtml(it.precio || it.precio_unitario || '') + '</li>'; }); itemsHtml += '</ul>';
                    }
                    document.getElementById('saved-items-list').innerHTML = itemsHtml;
                    var viewLink = document.getElementById('view-order-link');
                    if (viewLink) {
                        if (j.db && j.db.pedido && j.db.pedido.id) viewLink.href = 'mis_pedidos.php?pedido_id=' + encodeURIComponent(j.db.pedido.id);
                        else if (ord.codigo_pedido) viewLink.href = 'mis_pedidos.php?codigo=' + encodeURIComponent(ord.codigo_pedido);
                        else viewLink.href = 'mis_pedidos.php';
                    }
                    $('#orderSavedModal').modal('show');
                }).catch(function(err){ console.error('get_order error', err); });
            } catch (e) { console.error('showPaidOrderDetails error', e); }
        }

        function startPoll(token){
            if (pollInterval) clearInterval(pollInterval);
            pollInterval = setInterval(function(){
                fetch(window.location.pathname + '?action=poll&token=' + encodeURIComponent(token), { credentials: 'same-origin' })
                .then(function(r){ return r.json(); })
            .then(function(p){ if (p && p.success && p.status === 'paid') { clearInterval(pollInterval); pollInterval = null; orderPaid = true; var status = document.getElementById('qr-status'); if (status) status.classList.remove('d-none'); if (status) status.innerText = 'Pagado'; var instr = document.getElementById('qr-instructions'); if (instr) instr.classList.add('d-none'); placeBtn.disabled = false; placeBtn.innerText = 'Realizar pedido';
                    // Mostrar check de pago completado
                    document.getElementById('payment-status').classList.remove('d-none');
                    document.getElementById('payment-method').disabled = true;
                    // Cerrar modal y dejar la página en su estado actual (sin redirigir)
                    setTimeout(function(){ $('#qrModal').modal('hide'); }, 900);
                    } }).catch(function(e){ console.error('poll error', e); });
            }, 2000);
        }

        placeBtn.addEventListener('click', function(e){
            e.preventDefault();
            var method = (document.getElementById('payment-method') && document.getElementById('payment-method').value) || '';
            // Si ya tenemos token y la orden está pagada y el método es QR, no redirigir automáticamente
                if (method === 'qr' && currentToken && orderPaid) {
                    // Si ya está pagada, pedir detalles completos y mostrarlos en el modal
                    try {
                        var params = [];
                        if (currentOrderId) params.push('order_id=' + encodeURIComponent(currentOrderId));
                        else if (window.currentDbOrderId) params.push('order_id=' + encodeURIComponent(window.currentDbOrderId));
                        else if (window.currentCodigoPedido) params.push('codigo=' + encodeURIComponent(window.currentCodigoPedido));
                        var url = window.location.pathname + '?action=get_order' + (params.length ? '&' + params.join('&') : '');
                        fetch(url, { credentials: 'same-origin' }).then(function(r){ return r.json(); }).then(function(j){
                            if (!j || !j.success) {
                                // Fallback: mostrar modal simple
                                document.getElementById('saved-order-id').innerText = currentOrderId || '-';
                                document.getElementById('saved-codigo-display').innerText = window.currentCodigoPedido || '-';
                                document.getElementById('saved-order-total').innerText = (document.getElementById('checkout-total') ? document.getElementById('checkout-total').innerText : '-');
                                var viewLink = document.getElementById('view-order-link'); if (viewLink) viewLink.href = 'mis_pedidos.php';
                                $('#orderSavedModal').modal('show');
                                return;
                            }
                            var ord = j.order || {};
                            // resumen
                            document.getElementById('saved-order-id').innerText = ord.id || (j.db && j.db.pedido && j.db.pedido.id) || '-';
                            document.getElementById('saved-codigo-display').innerText = ord.codigo_pedido || (j.db && j.db.pedido && j.db.pedido.codigo_pedido) || '-';
                            var rawStatus = ord.status || (j.db && j.db.pedido && j.db.pedido.estado) || '-';
                            document.getElementById('saved-order-status').innerText = translateStatus(rawStatus);
                            document.getElementById('saved-order-method').innerText = ord.method || (j.db && j.db.pedido && j.db.pedido.metodo_pago) || '-';
                            document.getElementById('saved-order-total').innerText = (ord.amount ? (ord.amount + ' Bs') : (j.db && j.db.pedido && j.db.pedido.total ? (j.db.pedido.total + ' Bs') : (document.getElementById('checkout-total') ? document.getElementById('checkout-total').innerText : '-')));

                            // dirección
                            var dirHtml = '<em>No disponible</em>';
                            if (j.db && j.db.direccion) {
                                var d = j.db.direccion;
                                dirHtml = '<div>' + (d.alias?('<strong>'+escapeHtml(d.alias)+'</strong><br>'):'') + escapeHtml(d.destinatario || '') + '<br>' + escapeHtml(d.direccion || '') + '<br>' + escapeHtml(d.ciudad || '') + ' ' + escapeHtml(d.departamento || '') + '<br>' + escapeHtml(d.pais || '') + '<br>Tel: ' + escapeHtml(d.telefono || '') + '</div>';
                            } else if (ord.direccion_id) {
                                dirHtml = '<div>ID dirección: ' + escapeHtml(''+ord.direccion_id) + '</div>';
                            }
                            document.getElementById('saved-dir-content').innerHTML = dirHtml;

                            // items
                            var itemsHtml = '<em>No hay items guardados</em>';
                            if (j.db && Array.isArray(j.db.items) && j.db.items.length) {
                                itemsHtml = '<table class="table table-sm"><thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Total</th></tr></thead><tbody>';
                                j.db.items.forEach(function(it){ itemsHtml += '<tr><td>'+escapeHtml(it.producto_nombre || it.producto_id) +'</td><td>'+escapeHtml(it.cantidad)+'</td><td>'+escapeHtml(it.precio_unitario)+' Bs</td><td>'+escapeHtml(it.total_item)+' Bs</td></tr>'; });
                                itemsHtml += '</tbody></table>';
                            } else if (Array.isArray(ord.items) && ord.items.length) {
                                itemsHtml = '<ul>'; ord.items.forEach(function(it){ itemsHtml += '<li>'+escapeHtml(it.nombre || it.producto_id) + ' x' + escapeHtml(it.qty || it.cantidad || 1) + ' - ' + escapeHtml(it.precio || it.precio_unitario || '') + '</li>'; }); itemsHtml += '</ul>';
                            }
                            document.getElementById('saved-items-list').innerHTML = itemsHtml;

                            // Enlace ver más
                            var viewLink = document.getElementById('view-order-link');
                            if (viewLink) {
                                if (j.db && j.db.pedido && j.db.pedido.id) viewLink.href = 'mis_pedidos.php?pedido_id=' + encodeURIComponent(j.db.pedido.id);
                                else if (ord.codigo_pedido) viewLink.href = 'mis_pedidos.php?codigo=' + encodeURIComponent(ord.codigo_pedido);
                                else viewLink.href = 'mis_pedidos.php';
                            }

                            $('#orderSavedModal').modal('show');
                        }).catch(function(err){ console.error('get_order fetch error', err); });
                    } catch(e) { console.error('Mostrar pedido guardado error', e); }
                    return;
                }

            if (!method) { alert('Seleccione un método de pago'); return; }

            var totalText = document.getElementById('checkout-total') ? document.getElementById('checkout-total').innerText : '';
            var amount = parseFloat((totalText || '').replace(/[^\d\.\-,]/g, '').replace(',', '.')) || 0;
            var detalles = document.getElementById('detalles') ? document.getElementById('detalles').value : '';
            var color_puerta = document.getElementById('color_puerta') ? document.getElementById('color_puerta').value : '';

            var formData = new FormData();
            formData.append('action','create_order'); 
            formData.append('method', method); 
            formData.append('amount', amount); 
            formData.append('direccion_id', 0); // Siempre nueva dirección
            formData.append('detalles', detalles); 
            formData.append('color_puerta', color_puerta);
            // incluir campos de la dirección nueva si están presentes
            var addressManualEl = document.getElementById('address-input'); if (addressManualEl && addressManualEl.value) formData.append('address_manual', addressManualEl.value);
            var latEl = document.getElementById('direccion_lat'); if (latEl && latEl.value) formData.append('direccion_lat', latEl.value);
            var lngEl = document.getElementById('direccion_lng'); if (lngEl && lngEl.value) formData.append('direccion_lng', lngEl.value);

            // debug: mostrar payload
            try { var fdDebug = {}; formData.forEach(function(v,k){ fdDebug[k]=v; }); debugLog('Enviando create_order payload: ' + JSON.stringify(fdDebug)); } catch(e){}
            fetch(window.location.pathname, { method: 'POST', body: formData, credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(json){ debugLog('Respuesta recibida: ' + JSON.stringify(json));
                try { if (json && json.server_debug) debugLog('server_debug: ' + JSON.stringify(json.server_debug)); } catch(e){}
                if (!json || !json.success) { debugLog('Respuesta indica fallo'); alert((json && json.message) ? json.message : 'Error creando orden'); return; }
                    if (method === 'qr') {
                    var confirmUrl = json.confirm_url || null;
                    var paymentUrl = confirmUrl || json.payment_url || (window.location.pathname + '?action=qr&token=' + encodeURIComponent(json.token));
                    var token = json.token; currentToken = token; currentOrderId = json.order_id || null; orderPaid = false;
                    // Propagar info de BD si el servidor la retornó
                    window.currentDbOrderId = json.db_order_id || null;
                    window.currentCodigoPedido = json.codigo_pedido || null;
                    // Si el servidor devolvió direccion, mostrar toast y actualizar el modal-ready content
                    if (json.direccion) {
                        showToast('Dirección guardada');
                        try { document.getElementById('saved-dir-content').innerHTML = formatDireccion(json.direccion); } catch(e){}
                    }
                    placeBtn.disabled = true; placeBtn.innerText = 'Esperando pago...';
                    try {
                        if (!qr && typeof QRious !== 'undefined') {
                            qr = new QRious({ element: qrCanvas, size: 300 });
                        }
                        if (qr && typeof qr.set === 'function') {
                            qr.set({ value: paymentUrl, size: 300 });
                            qrCanvas.style.display = 'block';
                            // limpiar contenedor previo
                            var container = document.getElementById('qrContainer'); if (container) { container.innerHTML=''; container.appendChild(qrCanvas); }
                        } else {
                            throw new Error('QRious no disponible o no soportado');
                        }
                    } catch(err){
                        console.warn('QRious falló, mostrando imagen fallback:', err);
                        var img = document.createElement('img');
                        // Forzar URL absoluto
                        var url = paymentUrl;
                        img.src = url;
                        img.width = 300; img.height = 300; img.alt = 'QR Payment';
                        img.style.display = 'block';
                        var container = document.getElementById('qrContainer'); if (container) { container.innerHTML=''; container.appendChild(img); }
                    }
                    // Asegurar que el modal y el contenedor estén visibles
                    var modal = document.getElementById('qrModal');
                    var container = document.getElementById('qrContainer'); if (container) container.style.display = 'block';
                    var amtEl = document.getElementById('qr-amount');
                    var displayTotal = null;
                    if (json.server_total) displayTotal = parseFloat(json.server_total);
                    else displayTotal = (typeof amount === 'number' ? amount : parseFloat(amount) || 0);
                    if (amtEl) amtEl.innerText = 'Total: ' + (displayTotal !== null ? Number(displayTotal).toFixed(2) : '0.00') + ' Bs';
                    $('#qrModal').modal('show'); var debugDiv = document.getElementById('qr-debug'); if (debugDiv) debugDiv.style.display = 'block';
                    // (re)attach simulate handler
                    var simBtn = document.getElementById('simulate-pay'); if (simBtn) {
                        simBtn.replaceWith(simBtn.cloneNode(true));
                        simBtn = document.getElementById('simulate-pay');
                        simBtn.addEventListener('click', function(){
                            if (!confirmUrl) { alert('confirm_url no disponible'); return; }
                            fetch(confirmUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(function(r){ return r.json(); })
                            .then(function(resp){
                                if (resp && resp.success) {
                                    orderPaid = true;
                                    if (pollInterval){ clearInterval(pollInterval); pollInterval = null; }
                                    var statusEl = document.getElementById('qr-status'); if (statusEl) { statusEl.classList.remove('d-none'); statusEl.innerText = 'Pagado'; }
                                    var instr = document.getElementById('qr-instructions'); if (instr) instr.classList.add('d-none');
                                    placeBtn.disabled = false; placeBtn.innerText = 'Realizar pedido';
                                    // Mostrar check de pago completado
                                    document.getElementById('payment-status').classList.remove('d-none');
                                    document.getElementById('payment-method').disabled = true;
                                    // Cerrar modal y dejar estado pagado visible (sin redirigir)
                                    setTimeout(function(){ $('#qrModal').modal('hide'); }, 800);
                                } else { alert((resp && resp.message) ? resp.message : 'No se pudo confirmar el pago'); }
                            }).catch(function(err){ console.error('simulate error', err); alert('Error simulando pago'); });
                        });
                    }
                    startPoll(token);
                } else {
                    // Orden creada para pago contra entrega. No redirigir automáticamente.
                    alert('Orden creada. El pago será contra entrega. La orden aparecerá en Mis pedidos.');
                }
            }).catch(function(err){ console.error(err); alert('Error en la petición. Revisa la consola.'); });
        });

        // Small toast area for feedback (direccion guardada)
        (function createToastContainer(){
            var container = document.createElement('div');
            container.id = 'toast-container';
            container.style.position = 'fixed';
            container.style.right = '20px';
            container.style.bottom = '20px';
            container.style.zIndex = 20000;
            document.body.appendChild(container);
        })();

        function showToast(message){
            try {
                var c = document.getElementById('toast-container');
                if (!c) return;
                var el = document.createElement('div');
                el.className = 'alert alert-success';
                el.style.minWidth = '200px';
                el.style.marginTop = '8px';
                el.innerText = message;
                c.appendChild(el);
                setTimeout(function(){ el.classList.add('fade'); el.style.transition='opacity 0.4s'; el.style.opacity='0'; setTimeout(function(){ try{ c.removeChild(el); }catch(e){} },400); }, 3000);
            } catch(e){ console.error('showToast error', e); }
        }

        // Listen for cart updates from other pages (localStorage) and update summary
        window.addEventListener('storage', function(e){
            if (!e.key || e.key !== 'cart_summary') return;
            try {
                var data = JSON.parse(e.newValue || '{}');
                var subEl = document.getElementById('checkout-subtotal');
                var shipEl = document.getElementById('checkout-shipping');
                var totEl = document.getElementById('checkout-total');
                if (subEl && typeof data.subtotal !== 'undefined') subEl.innerText = Number(data.subtotal).toFixed(2) + ' Bs';
                if (shipEl && typeof data.shipping !== 'undefined') shipEl.innerText = Number(data.shipping).toFixed(2) + ' Bs';
                if (totEl && typeof data.total !== 'undefined') totEl.innerText = Number(data.total).toFixed(2) + ' Bs';
            } catch (err) { /* noop */ }
        });

    })();
    </script>
    <?php include __DIR__ . '/views/partials/footer.php'; ?>
    </body>
    </html>