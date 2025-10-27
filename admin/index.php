<?php
// admin/index.php - simple admin panel (Tailwind)
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../auth_admin.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../MODELS/Database.php';
require_once __DIR__ . '/../MODELS/Producto.php';
require_once __DIR__ . '/../MODELS/Pedido.php';
use LENTESECOMERCE\MODELS\Database;
use LENTESECOMERCE\MODELS\Producto;
use LENTESECOMERCE\MODELS\Pedido;
// prepare DB connection and basic stats
$db = Database::getInstance()->getConnection();

// total sales (sum of pedidos where estado = 'pagado')
$totalSales = 0.0;
try {
    $stmt = $db->prepare("SELECT COALESCE(SUM(total),0) as total FROM pedidos WHERE estado = 'pagado'");
    $stmt->execute();
    $row = $stmt->fetch();
    $totalSales = $row['total'] ?? 0.0;
} catch (\Exception $e) { $totalSales = 0.0; }

// recent orders (last 5)
$recentOrders = [];
try {
    $stmt = $db->prepare("SELECT id, usuario_id, total, estado, created_at FROM pedidos ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $recentOrders = $stmt->fetchAll();
} catch (\Exception $e) { $recentOrders = []; }

// products with low stock (threshold = 5)
$lowStock = [];
try {
    $stmt = $db->prepare("SELECT id, nombre, stock FROM productos WHERE stock <= 5 ORDER BY stock ASC LIMIT 10");
    $stmt->execute();
    $lowStock = $stmt->fetchAll();
} catch (\Exception $e) { $lowStock = []; }

// products without sales (productos.id not in pedido_items)
$noSales = [];
try {
    $stmt = $db->prepare("SELECT p.id, p.nombre, p.stock FROM productos p WHERE NOT EXISTS (SELECT 1 FROM pedido_items pi WHERE pi.producto_id = p.id) LIMIT 10");
    $stmt->execute();
    $noSales = $stmt->fetchAll();
} catch (\Exception $e) { $noSales = []; }

// top selling products (by quantity)
$topProducts = [];
try {
    $stmt = $db->prepare("SELECT p.id, p.nombre, COALESCE(SUM(pi.cantidad),0) as qty_sold FROM productos p LEFT JOIN pedido_items pi ON pi.producto_id = p.id GROUP BY p.id ORDER BY qty_sold DESC LIMIT 10");
    $stmt->execute();
    $topProducts = $stmt->fetchAll();
} catch (\Exception $e) { $topProducts = []; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#2563eb">

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Panel Admin</title>
    <!-- Tailwind loaded in header partial; keep head minimal -->
    <style>body{padding:12px}</style>
</head>
<body class="bg-gray-50 text-gray-800">
    <?php include __DIR__ . '/../views/partials/header.php'; ?>
    <main class="max-w-6xl mx-auto p-6">
        <?php if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'): ?>
            <!-- show inline login for admins -->
            <div class="max-w-md mx-auto bg-white p-6 rounded-lg shadow">
                <h2 class="text-xl font-semibold mb-4">Acceso administrador</h2>
                <form method="post" action="../auth.php?action=login">
                    <input type="hidden" name="redirect" value="admin/index.php" />
                    <div class="mb-3"><label class="block text-sm">Email</label><input name="email" type="email" class="mt-1 block w-full rounded border-gray-300" required></div>
                    <div class="mb-3"><label class="block text-sm">Contraseña</label><input name="password" type="password" class="mt-1 block w-full rounded border-gray-300" required></div>
                    <div class="flex justify-end"><button class="px-4 py-2 bg-blue-600 text-white rounded">Ingresar</button></div>
                </form>
            </div>
        <?php else: ?>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-semibold">Panel de administración</h1>
            <div class="flex items-center gap-3">
                <a href="../admin_products.php" class="text-sm text-blue-600 hover:underline">Productos</a>
                <a href="../admin_pedidos.php" class="text-sm text-blue-600 hover:underline">Pedidos</a>
                <a href="../admin_users.php" class="text-sm text-blue-600 hover:underline">Usuarios</a>
                <a href="../index.php" class="text-sm text-gray-600 hover:underline">Volver al sitio</a>
            </div>
        </div>

        <!-- stats cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-sm text-gray-500">Ventas totales</div>
                <div class="mt-2 text-2xl font-semibold"><?php echo number_format($totalSales,2); ?> BOB</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-sm text-gray-500">Pedidos recientes</div>
                <div class="mt-2 text-lg font-medium"><?php echo count($recentOrders); ?></div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-sm text-gray-500">Productos con bajo stock</div>
                <div class="mt-2 text-lg font-medium"><?php echo count($lowStock); ?></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white p-4 rounded-lg shadow">
                <h2 class="text-lg font-medium mb-3">Pedidos recientes</h2>
                <?php if (empty($recentOrders)): ?>
                    <p class="text-sm text-gray-600">No hay pedidos recientes.</p>
                <?php else: ?>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-600">
                                <th class="pb-2">ID</th>
                                <th class="pb-2">Usuario</th>
                                <th class="pb-2">Total</th>
                                <th class="pb-2">Estado</th>
                                <th class="pb-2">Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $ro): ?>
                                <tr class="border-t">
                                    <td class="py-2"><?php echo $ro['id']; ?></td>
                                    <td class="py-2"><?php echo $ro['usuario_id']; ?></td>
                                    <td class="py-2"><?php echo number_format($ro['total'],2); ?> BOB</td>
                                    <?php require_once __DIR__ . '/../helpers/translate.php'; ?>
                                    <td class="py-2"><?php echo htmlspecialchars(translate_estado($ro['estado'])); ?></td>
                                    <td class="py-2"><?php echo $ro['created_at']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="bg-white p-4 rounded-lg shadow">
                <h2 class="text-lg font-medium mb-3">Productos con bajo stock</h2>
                <?php if (empty($lowStock)): ?>
                    <p class="text-sm text-gray-600">No hay productos con bajo stock.</p>
                <?php else: ?>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-600"><th class="pb-2">ID</th><th class="pb-2">Nombre</th><th class="pb-2">Stock</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStock as $ls): ?>
                                <tr class="border-t"><td class="py-2"><?php echo $ls['id']; ?></td><td class="py-2"><?php echo htmlspecialchars($ls['nombre']); ?></td><td class="py-2"><?php echo (int)$ls['stock']; ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
            <section class="bg-white p-4 rounded-lg shadow">
                <h2 class="text-lg font-medium mb-3">Productos sin ventas</h2>
                <?php if (empty($noSales)): ?>
                    <p class="text-sm text-gray-600">No se han encontrado productos sin ventas.</p>
                <?php else: ?>
                    <table class="w-full text-sm">
                        <thead><tr class="text-left text-gray-600"><th class="pb-2">ID</th><th class="pb-2">Nombre</th><th class="pb-2">Stock</th></tr></thead>
                        <tbody>
                            <?php foreach ($noSales as $ns): ?>
                                <tr class="border-t"><td class="py-2"><?php echo $ns['id']; ?></td><td class="py-2"><?php echo htmlspecialchars($ns['nombre']); ?></td><td class="py-2"><?php echo (int)$ns['stock']; ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="bg-white p-4 rounded-lg shadow">
                <h2 class="text-lg font-medium mb-3">Top productos por cantidad vendida</h2>
                <?php if (empty($topProducts)): ?>
                    <p class="text-sm text-gray-600">No hay ventas registradas.</p>
                <?php else: ?>
                    <table class="w-full text-sm">
                        <thead><tr class="text-left text-gray-600"><th class="pb-2">ID</th><th class="pb-2">Nombre</th><th class="pb-2">Cantidad vendida</th></tr></thead>
                        <tbody>
                            <?php foreach ($topProducts as $tp): ?>
                                <tr class="border-t"><td class="py-2"><?php echo $tp['id']; ?></td><td class="py-2"><?php echo htmlspecialchars($tp['nombre']); ?></td><td class="py-2"><?php echo (int)$tp['qty_sold']; ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
