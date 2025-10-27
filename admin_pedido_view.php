<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/auth_admin.php';
require_admin('index.php');
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Pedido.php';
require_once __DIR__ . '/MODELS/PedidoItem.php';
require_once __DIR__ . '/MODELS/Direccion.php';
require_once __DIR__ . '/csrf.php';
use LENTESECOMERCE\MODELS\Pedido;
use LENTESECOMERCE\MODELS\PedidoItem;
use LENTESECOMERCE\MODELS\Direccion;

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header('Location: admin_pedidos.php'); exit; }
$pedidoModel = new Pedido();
$pedido = $pedidoModel->findById($id);
if (!$pedido) { header('Location: admin_pedidos.php'); exit; }

// handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = $_POST['estado'] ?? '';
    $token = $_POST['_csrf'] ?? null;
    $allowed = ['pendiente','pagado','enviado','entregado','cancelado'];
    if (empty($token) || !csrf_check($token)) {
        // token inválido
        header('Location: admin_pedido_view.php?id=' . $id . '&error=csrf'); exit;
    }
    if (in_array($new, $allowed)) {
        $pedidoModel->update($id, ['estado'=>$new]);
        header('Location: admin_pedido_view.php?id=' . $id . '&updated=1'); exit;
    }
}

$items = [];
if (class_exists('LENTESECOMERCE\\MODELS\\PedidoItem')) {
    $itemModel = new PedidoItem();
    $items = $itemModel->findByPedido($id);
} else {
    // fallback: query DB
    $db = LENTESECOMERCE\MODELS\Database::getInstance();
    $stmt = $db->getConnection()->prepare('SELECT * FROM pedido_items WHERE pedido_id = ?');
    $stmt->execute([$id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$direccion = null;
if (!empty($pedido['direccion_id']) && class_exists('LENTESECOMERCE\\MODELS\\Direccion')) {
    $dModel = new Direccion();
    $direccion = $dModel->findById($pedido['direccion_id']);
}

?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#2563eb">

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedido #<?php echo htmlspecialchars($pedido['codigo_pedido'] ?? ''); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4a90e2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --gradient-start: #6a11cb;
            --gradient-end: #2575fc;
        }
        
        body {
            background: linear-gradient(135deg, #f6f8fd 0%, #f1f4f9 100%);
            font-family: 'Poppins', sans-serif;
        }
        
        .card {
            border: none;
            box-shadow: 0 0.5rem 2rem rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            background: white;
            backdrop-filter: blur(10px);
            border-radius: 16px;
        }
        
        .card:hover {
            transform: translateY(-8px) scale(1.01);
            box-shadow: 0 1.5rem 3rem rgba(0, 0, 0, 0.12);
        }
        
        .gradient-text {
            background: linear-gradient(120deg, var(--gradient-start), var(--gradient-end));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }
        
        .status-badge {
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .status-badge:hover {
            transform: scale(1.08);
            filter: brightness(1.1);
        }
        
        .status-badge.pendiente { 
            background: linear-gradient(135deg, #ffd86f, #ffa41b);
            color: #704304;
            border: none;
            box-shadow: 0 4px 15px rgba(255, 164, 27, 0.2);
        }
        
        .status-badge.pagado { 
            background: linear-gradient(135deg, #84fab0, #8fd3f4);
            color: #05513c;
            border: none;
            box-shadow: 0 4px 15px rgba(132, 250, 176, 0.2);
        }
        
        .status-badge.enviado { 
            background: linear-gradient(135deg, #6a11cb, #2575fc);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(37, 117, 252, 0.2);
        }
        
        .status-badge.entregado { 
            background: linear-gradient(135deg, #00b09b, #96c93d);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 176, 155, 0.2);
        }
        
        .status-badge.cancelado { 
            background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.2);
        }

        .table {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.05);
            background: white;
        }

        .table th {
            background: linear-gradient(135deg, #f8f9fa, #f1f4f9);
            border-bottom: 2px solid #e9ecef;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 1px;
            font-weight: 600;
            color: #4a5568;
            padding: 1rem;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.01);
        }

        .btn {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 12px;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 0.8rem 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .btn::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 50%);
            opacity: 0;
            transition: all 0.6s ease;
        }

        .btn:hover::after {
            opacity: 1;
            transform: scale(1.5);
        }

        .btn:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
        }

        .form-select {
            border-radius: 12px;
            transition: all 0.3s ease;
            border: 2px solid #e9ecef;
            padding: 0.8rem 1.2rem;
            font-weight: 500;
        }

        .form-select:focus {
            box-shadow: 0 0 0 3px rgba(106, 17, 203, 0.1);
            border-color: var(--gradient-end);
        }

        .info-box {
            padding: 2rem;
            border-radius: 16px;
            background: white;
            box-shadow: 0 0.5rem 2rem rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .info-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(106, 17, 203, 0.05), rgba(37, 117, 252, 0.05));
            opacity: 0;
            transition: all 0.4s ease;
        }

        .info-box:hover::before {
            opacity: 1;
        }

        .info-box:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.12);
        }

        .badge {
            padding: 0.6em 1.2em;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        .animate-fade-in {
            animation: fadeIn 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes fadeIn {
            from { 
                opacity: 0; 
                transform: translateY(30px); 
                filter: blur(5px);
            }
            to { 
                opacity: 1; 
                transform: translateY(0);
                filter: blur(0);
            }
        }

        .rounded-circle {
            border-radius: 50%;
            padding: 1rem;
            width: 3.5rem;
            height: 3.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .bg-primary.bg-opacity-10 {
            background: linear-gradient(135deg, rgba(106, 17, 203, 0.1), rgba(37, 117, 252, 0.1)) !important;
        }

        .bg-success.bg-opacity-10 {
            background: linear-gradient(135deg, rgba(0, 176, 155, 0.1), rgba(150, 201, 61, 0.1)) !important;
        }

        .bg-info.bg-opacity-10 {
            background: linear-gradient(135deg, rgba(37, 117, 252, 0.1), rgba(106, 17, 203, 0.1)) !important;
        }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-in">
        <div>
            <h3 class="mb-0 d-flex align-items-center">
                <i class="bi bi-box-seam me-2 text-primary"></i>
                <span class="gradient-text">Pedido #<?php echo htmlspecialchars($pedido['codigo_pedido'] ?? ''); ?></span>
            </h3>
            <p class="text-muted mt-2 mb-0">
                <i class="bi bi-clock-history"></i>
                Creado el <?php echo date('d/m/Y H:i', strtotime($pedido['creado'])); ?>
            </p>
        </div>
        <div>
            <a href="admin_pedidos.php" class="btn btn-outline-primary btn-lg">
                <i class="bi bi-arrow-left"></i> Volver a Pedidos
            </a>
        </div>
    </div>
<?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
    <div class="alert alert-success">Estado actualizado correctamente.</div>
<?php endif; ?>
<?php if (isset($_GET['error']) && $_GET['error'] === 'csrf'): ?>
    <div class="alert alert-danger">Token CSRF inválido. La acción no fue realizada.</div>
<?php endif; ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Detalles del Pedido</h5>
            <div class="status-badge <?php echo strtolower($pedido['estado']); ?>">
                <i class="bi bi-circle-fill"></i>
                <?php echo htmlspecialchars(translate_estado($pedido['estado'])); ?>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="info-box bg-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                            <i class="bi bi-person-circle text-primary fs-4"></i>
                        </div>
                        <h6 class="mb-0">Información del Cliente</h6>
                    </div>
                    <div class="ps-2">
                        <p class="mb-2">
                            <strong class="text-muted">ID Usuario:</strong><br>
                            <span class="fs-5">#<?php echo (int)$pedido['usuario_id']; ?></span>
                        </p>
                        <p class="mb-0">
                            <strong class="text-muted">Cliente desde:</strong><br>
                            <span class="fs-5"><?php echo date('d/m/Y', strtotime($pedido['creado'])); ?></span>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                            <i class="bi bi-cash-stack text-success fs-4"></i>
                        </div>
                        <h6 class="mb-0">Información de Pago</h6>
                    </div>
                    <div class="ps-2">
                        <p class="mb-2">
                            <strong class="text-muted">Total del Pedido:</strong><br>
                            <span class="fs-4 fw-bold text-success"><?php echo number_format($pedido['total'], 2); ?> BOB</span>
                        </p>
                        <p class="mb-0">
                            <strong class="text-muted">Método de Pago:</strong><br>
                            <span class="fs-5"><?php echo htmlspecialchars($pedido['metodo_pago'] ?? 'No especificado'); ?></span>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3">
                            <i class="bi bi-truck text-info fs-4"></i>
                        </div>
                        <h6 class="mb-0">Estado del Envío</h6>
                    </div>
                    <div class="ps-2">
                        <p class="mb-2">
                            <strong class="text-muted">Estado Actual:</strong><br>
                            <span class="status-badge <?php echo strtolower($pedido['estado']); ?> mt-2">
                                <i class="bi bi-circle-fill"></i>
                                <?php echo htmlspecialchars(translate_estado($pedido['estado'])); ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    <?php if ($direccion): ?>
        <h5>Dirección</h5>
        <p><?php echo htmlspecialchars(implode(' ', array_filter([$direccion['calle'] ?? '', $direccion['numero'] ?? '', $direccion['ciudad'] ?? '']))); ?></p>
    <?php endif; ?>
</div></div>

<h5 class="mb-3"><i class="bi bi-cart3"></i> Productos del Pedido</h5>
<div class="table-responsive">
    <table class="table table-hover">
        <thead class="table-light">
            <tr>
                <th>Producto</th>
                <th class="text-end">Precio Unitario</th>
                <th class="text-center">Cantidad</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <i class="bi bi-box me-2"></i>
                        <div>
                            <div class="fw-bold"><?php echo htmlspecialchars($it['nombre'] ?? $it['producto_nombre'] ?? ''); ?></div>
                            <small class="text-muted">SKU: <?php echo htmlspecialchars($it['producto_id'] ?? 'N/A'); ?></small>
                        </div>
                    </div>
                </td>
                <td class="text-end"><?php echo number_format($it['precio'], 2); ?> BOB</td>
                <td class="text-center">
                    <span class="badge bg-secondary"><?php echo (int)$it['cantidad']; ?></span>
                </td>
                <td class="text-end fw-bold"><?php echo number_format(($it['precio'] * $it['cantidad']), 2); ?> BOB</td>
            </tr>
        <?php endforeach; ?>
</tbody></table>

<div class="card shadow-sm mt-4">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-gear"></i> Gestión del Pedido</h5>
    </div>
    <div class="card-body">
        <form method="post" class="d-flex gap-2 align-items-center">
            <?php echo csrf_field(); ?>
            <select name="estado" class="form-select form-select-lg w-auto">
                <option value="pendiente" <?php if ($pedido['estado']==='pendiente') echo 'selected'; ?>>
                    🕒 Pendiente
                </option>
                <option value="pagado" <?php if ($pedido['estado']==='pagado') echo 'selected'; ?>>
                    💰 Pagado
                </option>
                <option value="enviado" <?php if ($pedido['estado']==='enviado') echo 'selected'; ?>>
                    📦 Enviado
                </option>
                <option value="entregado" <?php if ($pedido['estado']==='entregado') echo 'selected'; ?>>
                    ✅ Entregado
                </option>
                <option value="cancelado" <?php if ($pedido['estado']==='cancelado') echo 'selected'; ?>>
                    ❌ Cancelado
                </option>
            </select>
            <button class="btn btn-primary btn-lg" type="submit">
                <i class="bi bi-check-lg"></i> Actualizar Estado
            </button>
        </form>
    </div>
</div>

</div></body></html>
