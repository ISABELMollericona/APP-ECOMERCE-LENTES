<?php
session_start();
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';

use LENTESECOMERCE\MODELS\Producto;

// Handle actions: update quantity or remove
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($action === 'update' && $id > 0) {
        $qty = max(0, (int)($_POST['qty'] ?? 0));
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['qty'] = $qty;
            }
        }
    }
    if ($action === 'remove' && $id > 0) {
        unset($_SESSION['cart'][$id]);
    }
    // If AJAX
    if ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json');
        $item_count = array_sum(array_column($_SESSION['cart'] ?? [], 'qty')) ?: 0;
        // compute totals
        $subtotal_ajax = 0.0;
        foreach ($_SESSION['cart'] as $ci) { $subtotal_ajax += (isset($ci['precio']) ? floatval($ci['precio']) : 0.0) * (isset($ci['qty']) ? intval($ci['qty']) : 0); }
        $shipping_ajax = ($subtotal_ajax > 0) ? 10.00 : 0.00;
        $total_ajax = $subtotal_ajax + $shipping_ajax;
        // mensajes en español para la UI
        $mensaje = 'Acción realizada';
        // determine message based on POST action
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'update') $mensaje = 'Cantidad actualizada';
            if ($_POST['action'] === 'remove') $mensaje = 'Artículo eliminado';
        }
        echo json_encode(['success'=>true,'mensaje'=>$mensaje,'item_count'=>$item_count,'cart'=>$_SESSION['cart'] ?? [], 'subtotal'=>$subtotal_ajax, 'shipping'=>$shipping_ajax, 'total'=>$total_ajax]);
        exit;
    }
    header('Location: carrito.php'); exit;
}

// Render cart
$cart = $_SESSION['cart'] ?? [];
$productIds = array_keys($cart);
$productModel = new Producto();
$products = $productModel->findByIds($productIds);
$productsById = [];
foreach ($products as $p) $productsById[$p['id']] = $p;

function money($v){ return number_format((float)$v,2); }
$subtotal = 0.0;
foreach ($cart as $item) {
    $subtotal += ($item['precio'] * $item['qty']);
}
$shipping = ($subtotal > 0) ? 10.00 : 0.00;
$total = $subtotal + $shipping;
?>
<?php include __DIR__ . '/views/partials/header.php'; ?>
<main class="max-w-5xl mx-auto p-6">
    <h2 class="text-2xl font-semibold mb-4">Carrito de compras</h2>
    <?php if (empty($cart)): ?>
        <p class="text-gray-600">Tu carrito está vacío.</p>
    <?php else: ?>
        <div class="overflow-x-auto bg-white rounded-lg shadow">
            <form method="post" id="cartForm">
            <table class="min-w-full divide-y">
                <thead class="bg-gray-50">
                    <tr class="text-left text-sm text-gray-600">
                        <th class="px-4 py-3">Producto</th>
                        <th class="px-4 py-3">Precio</th>
                        <th class="px-4 py-3">Cantidad</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y text-sm">
                <?php foreach ($cart as $id => $it): $prod = $productsById[$id] ?? null; if (!$prod) continue; ?>
                    <tr>
                        <td class="px-4 py-3 align-top">
                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($prod['nombre']); ?></div>
                        </td>
                        <td class="px-4 py-3 align-top"><?php echo money($it['precio']); ?> BOB</td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex items-center gap-2">
                                <button type="button" class="inline-flex items-center justify-center w-8 h-8 rounded bg-yellow-100 text-yellow-900 btn-decrease" data-id="<?php echo $id; ?>" aria-label="Disminuir">-</button>
                                <input type="number" name="qty" value="<?php echo $it['qty']; ?>" min="0" data-id="<?php echo $id; ?>" class="qty-input border rounded px-2 py-1 w-20 text-center" />
                                <button type="button" class="inline-flex items-center justify-center w-8 h-8 rounded bg-yellow-100 text-yellow-900 btn-increase" data-id="<?php echo $id; ?>" aria-label="Aumentar">+</button>
                            </div>
                        </td>
                        <td class="px-4 py-3 align-top"><?php echo money($it['precio'] * $it['qty']); ?> BOB</td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center px-3 py-1 bg-yellow-500 text-black rounded text-sm hover:bg-yellow-600 btn-update" data-id="<?php echo $id; ?>">Actualizar</button>
                                <button class="inline-flex items-center px-3 py-1 bg-yellow-500 text-black rounded text-sm hover:bg-yellow-600 btn-remove" data-id="<?php echo $id; ?>">Eliminar</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </form>
        </div>

        <div class="mt-6 flex flex-col md:flex-row md:justify-end md:items-end gap-4">
            <div class="bg-white p-4 rounded-lg shadow w-full md:w-80">
                <div class="text-sm text-gray-500">Subtotal</div>
                <div class="text-lg font-semibold"><?php echo money($subtotal); ?> BOB</div>
                <div class="text-sm text-gray-500 mt-2">Envío</div>
                <div class="text-lg font-semibold"><?php echo money($shipping); ?> BOB</div>
                <hr class="my-3">
                <div class="text-sm text-gray-500">Total</div>
                <div class="text-2xl font-bold"><?php echo money($total); ?> BOB</div>
                <a href="checkout.php" class="mt-4 block text-center px-4 py-2 bg-yellow-500 text-black rounded hover:bg-yellow-600">Proceder a pagar</a>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
// Attach handlers for update/remove
document.querySelectorAll('.btn-update').forEach(function(btn){
    btn.addEventListener('click', function(e){
        e.preventDefault();
        var id = this.getAttribute('data-id');
        var row = this.closest('tr');
        var qty = row.querySelector('.qty-input').value;
        var formData = new FormData();
        formData.append('action','update');
        formData.append('id', id);
        formData.append('qty', qty);
        fetch('carrito.php', { method:'POST', body: formData, headers:{ 'X-Requested-With':'XMLHttpRequest' } })
            .then(r=>r.json()).then(function(json){ if (json && json.success) {
                    try { localStorage.setItem('cart_summary', JSON.stringify({ subtotal: json.subtotal || 0, shipping: json.shipping || 0, total: json.total || 0, item_count: json.item_count || 0 })); } catch(e){}
                    window.location.reload(); }
             });
    });
});
document.querySelectorAll('.btn-remove').forEach(function(btn){
    btn.addEventListener('click', function(e){
        e.preventDefault();
        var id = this.getAttribute('data-id');
        var formData = new FormData();
        formData.append('action','remove');
        formData.append('id', id);
        fetch('carrito.php', { method:'POST', body: formData, headers:{ 'X-Requested-With':'XMLHttpRequest' } })
            .then(r=>r.json()).then(function(json){ if (json && json.success) {
                    try { localStorage.setItem('cart_summary', JSON.stringify({ subtotal: json.subtotal || 0, shipping: json.shipping || 0, total: json.total || 0, item_count: json.item_count || 0 })); } catch(e){}
                    window.location.reload(); }
             });
    });
});
// increase / decrease buttons
document.querySelectorAll('.btn-increase').forEach(function(btn){
    btn.addEventListener('click', function(e){
        var id = this.getAttribute('data-id');
        var row = this.closest('tr');
        var input = row.querySelector('.qty-input');
        var val = parseInt(input.value) || 0;
        input.value = val + 1;
        // send AJAX update
        var formData = new FormData();
        formData.append('action','update');
        formData.append('id', id);
        formData.append('qty', input.value);
        fetch('carrito.php', { method:'POST', body: formData, headers:{ 'X-Requested-With':'XMLHttpRequest' } })
            .then(r=>r.json()).then(function(json){ if (json && json.success) {
                    try { localStorage.setItem('cart_summary', JSON.stringify({ subtotal: json.subtotal || 0, shipping: json.shipping || 0, total: json.total || 0, item_count: json.item_count || 0 })); } catch(e){}
                    window.location.reload(); }
             });
    });
});
document.querySelectorAll('.btn-decrease').forEach(function(btn){
    btn.addEventListener('click', function(e){
        var id = this.getAttribute('data-id');
        var row = this.closest('tr');
        var input = row.querySelector('.qty-input');
        var val = parseInt(input.value) || 0;
        if (val <= 1) {
            // perform removal
            var formData = new FormData();
            formData.append('action','remove');
            formData.append('id', id);
            fetch('carrito.php', { method:'POST', body: formData, headers:{ 'X-Requested-With':'XMLHttpRequest' } })
                .then(r=>r.json()).then(function(json){ if (json.success) window.location.reload(); });
            return;
        }
        input.value = val - 1;
        var formData = new FormData();
        formData.append('action','update');
        formData.append('id', id);
        formData.append('qty', input.value);
        fetch('carrito.php', { method:'POST', body: formData, headers:{ 'X-Requested-With':'XMLHttpRequest' } })
            .then(r=>r.json()).then(function(json){ if (json && json.success) {
                    try { localStorage.setItem('cart_summary', JSON.stringify({ subtotal: json.subtotal || 0, shipping: json.shipping || 0, total: json.total || 0, item_count: json.item_count || 0 })); } catch(e){}
                    window.location.reload(); }
             });
    });
});
</script>
