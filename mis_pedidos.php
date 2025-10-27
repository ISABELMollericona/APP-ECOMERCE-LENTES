<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
// Cargar todos los modelos necesarios en orden de dependencia
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Pedido.php';
require_once __DIR__ . '/MODELS/PedidoItem.php';
require_once __DIR__ . '/MODELS/Categoria.php';
require_once __DIR__ . '/MODELS/Color.php';

// helper de traducciones/etiquetas (función translate_estado)
require_once __DIR__ . '/helpers/translate.php';

use LENTESECOMERCE\MODELS\Pedido;
use LENTESECOMERCE\MODELS\PedidoItem;
use LENTESECOMERCE\MODELS\Categoria;
use LENTESECOMERCE\MODELS\Color;

$pedidoModel = new Pedido();
$itemsModel = new PedidoItem();
// Si se pasó un pedido para ver detalle, cargamos solo ese pedido
$pedidos = [];
$viewPedido = null;
if (!empty($_GET['pedido_id']) || !empty($_GET['codigo'])) {
    $pid = !empty($_GET['pedido_id']) ? intval($_GET['pedido_id']) : null;
    $codigo = !empty($_GET['codigo']) ? trim($_GET['codigo']) : null;
    if ($pid) {
        $viewPedido = $pedidoModel->findById($pid);
    } elseif ($codigo) {
        $viewPedido = $pedidoModel->findByCodigo($codigo);
    }
} else {
    $pedidos = $pedidoModel->findByUsuario($_SESSION['user_id']);
}
?>
<?php include __DIR__ . '/views/partials/header.php'; ?>
<div class="max-w-6xl mx-auto px-4 py-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Mis pedidos</h1>
        <a href="index.php" class="text-blue-600 hover:text-blue-800">← Volver a la tienda</a>
    </div>
    <?php if ($viewPedido): ?>
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="p-4 md:p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg md:text-xl font-semibold">Pedido #<?php echo htmlspecialchars($viewPedido['codigo_pedido']); ?></h2>
                    <?php 
                        $estadoClass = match(strtolower($viewPedido['estado'])) {
                            'pagado', 'completado' => 'bg-green-100 text-green-800',
                            'pendiente' => 'bg-yellow-100 text-yellow-800',
                            'cancelado' => 'bg-red-100 text-red-800',
                            default => 'bg-gray-100 text-gray-800'
                        };
                    ?>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $estadoClass; ?>">
                        <?php echo htmlspecialchars(translate_estado($viewPedido['estado'])); ?>
                    </span>
                </div>
                <?php require_once __DIR__ . '/helpers/translate.php'; ?>
                <div class="space-y-4 md:grid md:grid-cols-2 md:gap-4 md:space-y-0 mb-6">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="text-sm text-gray-600">Total del pedido</div>
                        <div class="text-lg font-medium mt-1"><?php echo number_format($viewPedido['total'],2); ?> <?php echo htmlspecialchars($viewPedido['currency'] ?? 'BOB'); ?></div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="text-sm text-gray-600">Fecha del pedido</div>
                        <div class="text-lg font-medium mt-1"><?php echo htmlspecialchars($viewPedido['creado']); ?></div>
                    </div>
                </div>
                <?php 
                    $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
                    $itemsStmt = $db->prepare('SELECT pi.*, p.nombre as producto_nombre FROM pedido_items pi LEFT JOIN productos p ON p.id = pi.producto_id WHERE pi.pedido_id = :pid');
                    $itemsStmt->execute([':pid' => $viewPedido['id']]);
                    $rows = $itemsStmt->fetchAll();
                ?>
                <div class="mb-6">
                    <h3 class="text-lg font-medium mb-3">Productos</h3>
                    <?php if (!empty($rows)): ?>
                        <div class="divide-y divide-gray-200">
                        <?php foreach ($rows as $it): ?>
                            <div class="py-4 flex justify-between items-center">
                                <div>
                                    <div class="font-medium"><?php echo htmlspecialchars($it['producto_nombre'] ?? $it['producto_id']); ?></div>
                                    <div class="text-sm text-gray-600">Cantidad: <?php echo htmlspecialchars($it['cantidad']); ?> × <?php echo number_format($it['precio_unitario'], 2); ?> BOB</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-medium"><?php echo number_format($it['total_item'], 2); ?> BOB</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-gray-500 italic">No hay items registrados para este pedido.</div>
                    <?php endif; ?>
                <?php if (!empty($viewPedido['direccion_id'])):
                    $addrStmt = $db->prepare('SELECT * FROM direcciones WHERE id = :id'); $addrStmt->execute([':id'=>$viewPedido['direccion_id']]); $addr = $addrStmt->fetch();
                ?>
                    <?php if ($addr): ?>
                        <div class="bg-gray-50 rounded-lg p-4 mb-6">
                            <h3 class="text-lg font-medium mb-3">Dirección de envío</h3>
                            <div class="text-gray-700">
                                <div class="font-medium"><?php echo htmlspecialchars($addr['alias'] ?: $addr['destinatario']); ?></div>
                                <div class="mt-1"><?php echo htmlspecialchars($addr['direccion']); ?></div>
                                <div><?php echo htmlspecialchars($addr['ciudad'] . ($addr['departamento'] ? ', ' . $addr['departamento'] : '') . ', ' . $addr['pais']); ?></div>
                                <div class="mt-2 text-sm text-gray-600">Tel: <?php echo htmlspecialchars($addr['telefono'] ?? '-'); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="flex justify-end mt-6">
                    <a href="mis_pedidos.php" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-800 transition-colors">Volver a la lista</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php if (empty($pedidos)): ?>
            <div class="bg-white rounded-lg shadow-lg p-6 text-center">
                <div class="text-gray-500 mb-4">No tienes pedidos aún.</div>
                <a href="index.php" class="inline-block px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">Ir a la tienda</a>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <!-- Vista móvil -->
                <div class="block md:hidden">
                    <div class="divide-y divide-gray-200">
                    <?php foreach ($pedidos as $p): ?>
                        <div class="p-4">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex items-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <div>
                                        <div class="font-medium text-gray-900">Pedido #<?php echo htmlspecialchars($p['codigo_pedido']); ?></div>
                                        <div class="text-sm text-gray-600">Monto: <?php echo number_format($p['total'], 2); ?> <?php echo htmlspecialchars($p['currency'] ?? 'BOB'); ?></div>
                                    </div>
                                </div>
                                <?php 
                                    $estadoClass = match(strtolower($p['estado'])) {
                                        'pagado', 'completado' => 'bg-green-100 text-green-800',
                                        'pendiente' => 'bg-yellow-100 text-yellow-800',
                                        'cancelado' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-800'
                                    };
                                ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $estadoClass; ?>">
                                    <?php echo htmlspecialchars(translate_estado($p['estado'])); ?>
                                </span>
                            </div>
                            <div class="text-sm text-gray-500 mb-2"><?php echo htmlspecialchars($p['creado']); ?></div>
                            <div class="flex justify-between items-center">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo number_format($p['total'],2); ?> <?php echo htmlspecialchars($p['currency'] ?? 'BOB'); ?>
                                </div>
                                <a href="mis_pedidos.php?pedido_id=<?php echo urlencode($p['id']); ?>" 
                                   class="inline-flex items-center px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    Ver todos los detalles</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
                <!-- Vista desktop -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Código</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                        <?php foreach ($pedidos as $p): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900"><?php echo htmlspecialchars($p['codigo_pedido']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php 
                                        $estadoClass = match(strtolower($p['estado'])) {
                                            'pagado', 'completado' => 'bg-green-100 text-green-800',
                                            'pendiente' => 'bg-yellow-100 text-yellow-800',
                                            'cancelado' => 'bg-red-100 text-red-800',
                                            default => 'bg-gray-100 text-gray-800'
                                        };
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $estadoClass; ?>">
                                        <?php echo htmlspecialchars(translate_estado($p['estado'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($p['creado']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="text-sm font-medium text-gray-900"><?php echo number_format($p['total'],2); ?> <?php echo htmlspecialchars($p['currency'] ?? 'BOB'); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="mis_pedidos.php?pedido_id=<?php echo urlencode($p['id']); ?>" 
                                       class="inline-flex items-center px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Ver todos los detalles</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
