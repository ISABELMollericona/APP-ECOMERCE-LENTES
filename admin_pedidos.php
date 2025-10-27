<?php
// admin_pedidos.php - listado básico de pedidos para administradores
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/auth_admin.php';
require_admin('index.php');
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Pedido.php';
use LENTESECOMERCE\MODELS\Pedido;
$pedidoModel = new Pedido();
// filtros: estado and q
$estado = $_GET['estado'] ?? '';
$q = $_GET['q'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = max(10, intval($_GET['per_page'] ?? 20));
$offset = ($page - 1) * $perPage;
$pedidos = [];
// Si tenemos conexión directa, usar consulta paginada
try {
    $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
    $where = [];
    $params = [];
    if ($estado) { $where[] = 'estado = :estado'; $params[':estado'] = $estado; }
    if ($q) { $where[] = '(LOWER(codigo_pedido) LIKE :q OR id = :qid)'; $params[':q'] = '%' . strtolower($q) . '%'; $params[':qid'] = intval($q); }
    $sql = 'SELECT * FROM pedidos' . (count($where) ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY creado DESC LIMIT :lim OFFSET :off';
    $stmt = $db->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':lim', (int)$perPage, PDO::PARAM_INT);
    $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // fallback a modelo
    $pedidos = $pedidoModel->findAll(1000);
    if ($estado) {
        $pedidos = array_filter($pedidos, function($a) use($estado){ return isset($a['estado']) && $a['estado'] === $estado; });
    }
    if ($q) {
        $q = strtolower($q);
        $pedidos = array_filter($pedidos, function($a) use($q){
            if (!empty($a['codigo_pedido']) && strpos(strtolower($a['codigo_pedido']), $q) !== false) return true;
            if (!empty($a['id']) && strpos((string)$a['id'], $q) !== false) return true;
            return false;
        });
    }
    // simple slice for pagination
    $pedidos = array_slice($pedidos, $offset, $perPage);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Admin - Pedidos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#2563eb">

</head>
<body class="bg-gray-50 text-gray-800">
    <?php include __DIR__ . '/views/partials/header.php'; ?>
    <main class="max-w-6xl mx-auto p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-semibold">Gestionar pedidos</h3>
            <a href="index.php" class="text-sm text-blue-600 hover:underline">Volver al sitio</a>
        </div>

        <form method="get" class="mb-4 flex gap-3 items-center">
            <label class="text-sm">Estado</label>
            <select name="estado" class="rounded border-gray-300">
                <option value="">Todos</option>
                <option value="pendiente" <?php if ($estado==='pendiente') echo 'selected'; ?>>pendiente</option>
                <option value="pagado" <?php if ($estado==='pagado') echo 'selected'; ?>>pagado</option>
                <option value="enviado" <?php if ($estado==='enviado') echo 'selected'; ?>>enviado</option>
                <option value="cancelado" <?php if ($estado==='cancelado') echo 'selected'; ?>>cancelado</option>
            </select>
            <input name="q" class="rounded border-gray-300 px-2 py-1" placeholder="Buscar código o id" value="<?php echo htmlspecialchars($q); ?>">
            <button class="px-3 py-1 bg-blue-600 text-white rounded" type="submit">Filtrar</button>
        </form>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">ID</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Código</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Usuario</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Total</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Estado</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Creado</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
<?php foreach ($pedidos as $p): ?>
    <tr>
        <td class="px-4 py-3"><?php echo (int)$p['id']; ?></td>
        <td class="px-4 py-3"><?php echo htmlspecialchars($p['codigo_pedido']); ?></td>
        <td class="px-4 py-3"><?php echo (int)$p['usuario_id']; ?></td>
        <td class="px-4 py-3"><?php echo number_format($p['total'],2); ?></td>
    <?php require_once __DIR__ . '/helpers/translate.php'; ?>
    <td class="px-4 py-3"><?php echo htmlspecialchars(translate_estado($p['estado'])); ?></td>
        <td class="px-4 py-3"><?php echo htmlspecialchars($p['creado'] ?? $p['created_at'] ?? ''); ?></td>
        <td class="px-4 py-3"><a class="inline-flex items-center px-3 py-1 bg-blue-600 text-white rounded text-sm" href="admin_pedido_view.php?id=<?php echo (int)$p['id']; ?>">Ver</a></td>
    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
<?php
// Pagination controls (basic)
$baseUrl = strtok($_SERVER['REQUEST_URI'], '?');
$query = $_GET; unset($query['page']);
$nextPage = $page + 1; $prevPage = max(1, $page - 1);
echo '<div class="container"><nav aria-label="Paginacion"><ul class="pagination">';
$query['page'] = $prevPage; echo '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?' . http_build_query($query) . '">Anterior</a></li>';
$query['page'] = $nextPage; echo '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?' . http_build_query($query) . '">Siguiente</a></li>';
echo '</ul></nav></div>';
?>
