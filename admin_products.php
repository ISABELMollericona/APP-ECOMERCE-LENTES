<?php
// admin_products.php - listado básico para administrar productos
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/auth_admin.php';
require_admin('index.php');
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';
use LENTESECOMERCE\MODELS\Producto;
$prod = new Producto();
$productos = $prod->findAll(200);
require_once __DIR__ . '/csrf.php';
?>
<?php
// helper to build image URLs respecting subdirectory installs
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); if ($basePath === '/') $basePath = '';
function build_img_url($img){
    global $basePath;
    if (!$img) return '';
    $img = (string)$img;
    if (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0) return $img;
    if ($basePath && strpos($img, $basePath) === 0) return $img;
    if (substr($img,0,1) === '/') return $basePath . $img;
    return $basePath . '/' . ltrim($img, '/');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Admin - Productos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body class="bg-gray-50 text-gray-800">
    <?php include __DIR__ . '/views/partials/header.php'; ?>
    <main class="max-w-6xl mx-auto p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-semibold">Administrar productos</h3>
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mr-4">Volver al sitio</a>
                <a href="product_create.php" class="inline-flex items-center px-3 py-1 bg-green-600 text-white rounded">Crear producto</a>
            </div>
        </div>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">ID</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Imagen</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Nombre</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Precio</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Stock</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-600">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
<?php foreach ($productos as $p): ?>
    <tr>
        <td class="px-4 py-3"><?php echo (int)$p['id']; ?></td>
        <td class="px-4 py-3">
            <?php
            // intentar cargar primera imagen si existe
            $imgUrl = null;
            try {
                if (file_exists(__DIR__ . '/MODELS/ProductoImagen.php')) {
                    require_once __DIR__ . '/MODELS/ProductoImagen.php';
                    $imgModel = new LENTESECOMERCE\MODELS\ProductoImagen();
                    $imgs = $imgModel->findByProducto($p['id']);
                    if (!empty($imgs)) $imgUrl = $imgs[0]['url'];
                }
            } catch (Exception $e) {}
            if ($imgUrl) {
                $imgUrl = build_img_url($imgUrl);
                $fallback = htmlspecialchars(build_img_url('components/img/product-1.jpg'));
                echo '<img src="' . htmlspecialchars($imgUrl) . '" onerror="this.onerror=null;this.src=\'' . $fallback . '\';" class="w-16 h-10 object-cover rounded">';
            } else echo '-';
            ?>
        </td>
        <td class="px-4 py-3"><?php echo htmlspecialchars($p['nombre']); ?></td>
        <td class="px-4 py-3"><?php echo number_format($p['precio'],2); ?></td>
        <td class="px-4 py-3"><?php echo (int)$p['stock']; ?></td>
        <td class="px-4 py-3">
            <a class="inline-flex items-center px-3 py-1 bg-blue-600 text-white rounded text-sm mr-2" href="product_edit.php?id=<?php echo (int)$p['id']; ?>">Editar</a>
            <a class="inline-flex items-center px-3 py-1 border rounded text-sm mr-2" href="product_view.php?id=<?php echo (int)$p['id']; ?>">Ver</a>
            <button class="inline-flex items-center px-3 py-1 bg-red-600 text-white rounded text-sm btn-delete" type="button" data-id="<?php echo (int)$p['id']; ?>" data-name="<?php echo htmlspecialchars($p['nombre']); ?>" data-csrf="<?php echo htmlspecialchars(csrf_token()); ?>">Eliminar</button>
        </td>
    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Modal (hidden) -->
    <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-40 hidden items-center justify-center">
        <div class="bg-white rounded-lg shadow p-6 max-w-md w-full">
            <h3 class="text-lg font-medium mb-4">Confirmar eliminación</h3>
            <p id="deleteModalBody" class="text-sm text-gray-700 mb-6">¿Eliminar producto?</p>
            <div class="flex justify-end gap-3">
                <button id="deleteCancelBtn" class="px-3 py-2 border rounded">Cancelar</button>
                <button id="deleteConfirmBtn" class="px-3 py-2 bg-red-600 text-white rounded">Eliminar</button>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/views/partials/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function(){
    var alertsContainer = document.createElement('div'); alertsContainer.id = 'adminAlerts'; alertsContainer.className = 'max-w-6xl mx-auto p-4'; document.body.insertBefore(alertsContainer, document.body.firstChild);
    var deleteId = null; var deleteCsrf = null;
    var modal = document.getElementById('deleteModal');
    var deleteConfirmBtn = document.getElementById('deleteConfirmBtn');
    var deleteCancelBtn = document.getElementById('deleteCancelBtn');

    document.querySelectorAll('.btn-delete').forEach(function(btn){
        btn.addEventListener('click', function(){
            deleteId = this.getAttribute('data-id');
            deleteCsrf = this.getAttribute('data-csrf');
            var name = this.getAttribute('data-name') || '';
            document.getElementById('deleteModalBody').innerText = '¿Eliminar producto "' + name + '" (ID ' + deleteId + ')?';
            modal.classList.remove('hidden'); modal.classList.add('flex');
        });
    });

    function closeModal(){ modal.classList.add('hidden'); modal.classList.remove('flex'); }
    deleteCancelBtn.addEventListener('click', closeModal);

    deleteConfirmBtn.addEventListener('click', function(){
        if (!deleteId) return; var btn = this; btn.disabled = true; var origText = btn.innerText; btn.innerText = 'Eliminando...';
        var form = new FormData(); form.append('id', deleteId); form.append('_csrf', deleteCsrf);
        fetch('product_delete.php', { method: 'POST', body: form, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r){ return r.json(); })
            .then(function(res){
                if (res && res.success) {
                    var row = document.querySelector('button.btn-delete[data-id="' + deleteId + '"]').closest('tr');
                    if (row) row.parentNode.removeChild(row);
                    closeModal();
                    var a = document.createElement('div'); a.className = 'mb-2 p-3 bg-green-50 border border-green-200 text-green-700 rounded'; a.innerText = 'Producto eliminado correctamente.'; alertsContainer.appendChild(a);
                    setTimeout(function(){ if (a && a.parentNode) a.parentNode.removeChild(a); }, 3500);
                } else {
                    var msg = (res && res.message) ? res.message : 'Error eliminando producto';
                    var a = document.createElement('div'); a.className = 'mb-2 p-3 bg-red-50 border border-red-200 text-red-700 rounded'; a.innerText = msg; alertsContainer.appendChild(a);
                    setTimeout(function(){ if (a && a.parentNode) a.parentNode.removeChild(a); }, 5000);
                }
            }).catch(function(err){ console.error(err); var a = document.createElement('div'); a.className = 'mb-2 p-3 bg-red-50 border border-red-200 text-red-700 rounded'; a.innerText = 'Error eliminando producto'; alertsContainer.appendChild(a); setTimeout(function(){ if (a && a.parentNode) a.parentNode.removeChild(a); }, 5000); })
            .finally(function(){ btn.disabled = false; btn.innerText = origText; });
    });
});
</script>
</body>
</html>
