<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/auth_admin.php';
require_admin('index.php');
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';
require_once __DIR__ . '/csrf.php';
use LENTESECOMERCE\MODELS\Producto;
$prod = new Producto();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header('Location: admin_products.php'); exit; }
$product = $prod->findById($id);
if (!$product) { header('Location: admin_products.php'); exit; }

// load existing images (if model available) after $id is known
$imagenes = [];
if (file_exists(__DIR__ . '/MODELS/ProductoImagen.php')) {
    require_once __DIR__ . '/MODELS/ProductoImagen.php';
    $imgModel = new LENTESECOMERCE\MODELS\ProductoImagen();
    $imagenes = $imgModel->findByProducto($id);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $nombre = $_POST['nombre'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $stock = $_POST['stock'] ?? 0;
    $categoria_id = $_POST['categoria_id'] ?? null;
    if (empty($_POST['_csrf']) || !csrf_check($_POST['_csrf'])) {
        $errors[] = 'Token CSRF inválido.';
    }
    $data = ['nombre'=>$nombre,'slug'=>$slug,'precio'=>number_format((float)$precio,2,'.',''),'stock'=>intval($stock),'categoria_id'=>$categoria_id];
    if (empty($errors)) {
        $prod->update($id,$data);

        // handle deletions of existing images
        if (!empty($_POST['delete_image_ids']) && is_array($_POST['delete_image_ids'])) {
            $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
            $sel = $db->prepare('SELECT * FROM producto_imagenes WHERE id = ? AND producto_id = ?');
            $del = $db->prepare('DELETE FROM producto_imagenes WHERE id = ?');
            foreach ($_POST['delete_image_ids'] as $iid) {
                $iid = intval($iid);
                $sel->execute([$iid, $id]);
                $row = $sel->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $url = $row['url'] ?? $row['ruta'] ?? '';
                    $fpath = ltrim($url, '/');
                    $abs = __DIR__ . '/' . $fpath;
                    if (file_exists($abs)) @unlink($abs);
                    $del->execute([$iid]);
                }
            }
        }

    // prepare uploads array (support multiple files input 'images[]' or legacy single 'image')
        $uploads = [];
        if (!empty($_FILES['images']) && is_array($_FILES['images']['tmp_name'])) {
            foreach ($_FILES['images']['tmp_name'] as $k => $tmpname) {
                $uploads[] = [
                    'tmp_name' => $tmpname,
                    'name' => $_FILES['images']['name'][$k],
                    'error' => $_FILES['images']['error'][$k],
                    'size' => $_FILES['images']['size'][$k]
                ];
            }
        } elseif (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploads[] = $_FILES['image'];
        }

        // also handle image URLs submitted via form (image_urls[])
        $imageUrls = [];
        if (!empty($_POST['image_urls']) && is_array($_POST['image_urls'])) {
            foreach ($_POST['image_urls'] as $iu) {
                $u = trim($iu);
                if ($u !== '') $imageUrls[] = $u;
            }
        }

        if (!empty($uploads)) {
            $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
            $stmtOrd = $db->prepare('SELECT COALESCE(MAX(orden), -1) as mx FROM producto_imagenes WHERE producto_id = ?');
            $stmtOrd->execute([$id]);
            $rowOrd = $stmtOrd->fetch(PDO::FETCH_ASSOC);
            $orden = isset($rowOrd['mx']) ? intval($rowOrd['mx']) + 1 : 0;
            $allowed = ['jpg','jpeg','png','webp'];
            $maxBytes = 2 * 1024 * 1024; // 2MB
            foreach ($uploads as $up) {
                if (!isset($up['tmp_name']) || $up['error'] !== UPLOAD_ERR_OK) continue;
                $tmp = $up['tmp_name'];
                $name = basename($up['name']);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $fsize = filesize($tmp);
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp);
                finfo_close($finfo);
                $validMime = in_array($mime, ['image/jpeg','image/png','image/webp']);
                $validExt = in_array($ext, $allowed);
                if ($fsize <= $maxBytes && $validMime && $validExt && @getimagesize($tmp)) {
                    $filename = 'uploads/products/' . uniqid('pimg_') . '.' . $ext;
                    if (@move_uploaded_file($tmp, __DIR__ . '/' . $filename)) {
                        $ins = $db->prepare('INSERT INTO producto_imagenes (producto_id, url, orden) VALUES (?, ?, ?)');
                        $ins->execute([$id, '/' . $filename, $orden]);
                        $orden++;
                    }
                } else {
                    $errors[] = 'Una de las imágenes es inválida. Aceptadas: jpg, png, webp hasta 2MB.';
                }
            }
            // insert image URLs after file uploads
            if (!empty($imageUrls)) {
                $insUrl = $db->prepare('INSERT INTO producto_imagenes (producto_id, url, orden) VALUES (?, ?, ?)');
                foreach ($imageUrls as $u) {
                    // basic validation: allow absolute http(s) or root-relative paths
                    if (filter_var($u, FILTER_VALIDATE_URL) || substr($u,0,1) === '/') {
                        $insUrl->execute([$id, $u, $orden]);
                        $orden++;
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        header('Location: product_edit.php?id=' . $id . '&updated=1'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Editar producto</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Tailwind CDN (dev) -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
<div class="max-w-3xl mx-auto p-6">
    <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-semibold">Editar producto #<?php echo $id; ?></h3>
            <a href="admin_products.php" class="text-sm text-blue-600 hover:underline">Volver a productos</a>
        </div>

        <?php if (!empty($errors)) {
            echo '<div class="mb-4 p-4 bg-red-50 border border-red-200 rounded">';
            echo '<ul class="text-sm text-red-700">';
            foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>';
            echo '</ul></div>';
        } ?>

        <?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
            <div class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded">Producto actualizado correctamente.</div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrf_field(); ?>

            <div>
                <label class="block text-sm font-medium text-gray-700">Nombre</label>
                <input name="nombre" value="<?php echo htmlspecialchars($product['nombre']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Slug</label>
                    <input name="slug" value="<?php echo htmlspecialchars($product['slug']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Precio</label>
                    <input name="precio" value="<?php echo htmlspecialchars($product['precio']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Stock</label>
                    <input name="stock" value="<?php echo (int)$product['stock']; ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Categoria ID</label>
                    <input name="categoria_id" value="<?php echo htmlspecialchars($product['categoria_id']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500" />
                </div>
            </div>

            <?php if (!empty($imagenes)): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Imágenes actuales</label>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            <?php foreach ($imagenes as $im): ?>
                                <div class="border rounded overflow-hidden bg-gray-50">
                                    <div class="w-full h-40 bg-gray-200 overflow-hidden">
                                        <img src="<?php echo htmlspecialchars(ltrim($im['url'],'/')); ?>" alt="" class="w-full h-full object-cover" />
                                    </div>
                                    <div class="p-2 flex items-center justify-between">
                                        <label class="inline-flex items-center text-sm">
                                            <input type="checkbox" name="delete_image_ids[]" value="<?php echo (int)$im['id']; ?>" class="form-checkbox h-4 w-4 text-red-600" />
                                            <span class="ml-2 text-gray-700">Eliminar</span>
                                        </label>
                                        <span class="text-xs text-gray-500">ID <?php echo (int)$im['id']; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <div>
                <label class="block text-sm font-medium text-gray-700">Subir nuevas imágenes</label>
                <input id="inputImages" type="file" name="images[]" accept="image/*" multiple class="mt-1 block w-full text-sm text-gray-600" />
                <div id="imagesPreview" class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-3"></div>
                <p class="text-xs text-gray-500 mt-1">Aceptado: jpg, png, webp. Máx 2MB por imagen.</p>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700">Agregar imágenes por URL</label>
                <div class="flex gap-2 mt-2">
                    <input id="imageUrlInput" type="text" placeholder="https://.../imagen.jpg" class="flex-1 rounded border-gray-300 px-3 py-2" />
                    <button type="button" id="addImageUrlBtn" class="px-3 py-2 bg-yellow-500 text-white rounded">Agregar</button>
                </div>
                <div id="urlImagesPreview" class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-3"></div>
                <!-- container for image_urls submitted -->
                <div id="imageUrlsContainer"></div>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <a href="admin_products.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700 bg-white hover:bg-gray-50">Cancelar</a>
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
</body>
<script>
// Client-side multiple image preview for product_edit.php
;(function(){
    const input = document.getElementById('inputImages');
    const preview = document.getElementById('imagesPreview');
    if (!input || !preview) return;
    const maxBytes = 2 * 1024 * 1024;
    function clearPreview(){ preview.innerHTML = ''; }
    input.addEventListener('change', function(){
        clearPreview();
        const files = Array.from(this.files || []);
        files.forEach(f => {
            const wrap = document.createElement('div');
            wrap.className = 'border rounded p-1 bg-white';
            if (!f.type.startsWith('image/')) {
                const p = document.createElement('p'); p.className='text-sm text-red-600'; p.textContent='No es imagen'; wrap.appendChild(p); preview.appendChild(wrap); return;
            }
            if (f.size > maxBytes) {
                const p = document.createElement('p'); p.className='text-sm text-red-600'; p.textContent='>2MB'; wrap.appendChild(p); preview.appendChild(wrap); return;
            }
            const img = document.createElement('img'); img.className='w-full h-28 object-cover rounded'; img.alt='Preview';
            wrap.appendChild(img);
            const reader = new FileReader();
            reader.onload = function(e){ img.src = e.target.result; };
            reader.readAsDataURL(f);
            preview.appendChild(wrap);
        });
    });
})();
(function(){
// Image URL add/preview with removal of hidden input and modal confirmation
(function(){
    const inUrl = document.getElementById('imageUrlInput');
    const btn = document.getElementById('addImageUrlBtn');
    const preview = document.getElementById('urlImagesPreview');
    const container = document.getElementById('imageUrlsContainer');
    if (!inUrl || !btn || !preview || !container) return;

    function createPreviewBlock(url, hidId){
        const wrap = document.createElement('div'); wrap.className='border rounded p-1 bg-white flex flex-col';
        const img = document.createElement('img'); img.className='w-full h-28 object-cover rounded'; img.alt='Preview'; img.src = url;
        const row = document.createElement('div'); row.className='mt-2 flex items-center justify-between';
        const info = document.createElement('span'); info.className='text-xs text-gray-600 truncate'; info.style.maxWidth='70%'; info.textContent = url;
        const rem = document.createElement('button'); rem.type='button'; rem.className='text-xs text-red-600 px-2 py-1 rounded'; rem.textContent='Eliminar';
        row.appendChild(info); row.appendChild(rem);
        wrap.appendChild(img); wrap.appendChild(row);
        // when remove clicked, remove preview and hidden input
        rem.addEventListener('click', function(){
            if (hidId){ const hid = document.getElementById(hidId); if (hid && hid.parentNode) hid.parentNode.removeChild(hid); }
            if (wrap && wrap.parentNode) wrap.parentNode.removeChild(wrap);
        });
        preview.appendChild(wrap);
    }

    function showSimpleModal(msg){
        var m = document.getElementById('simpleModal'); if (!m) return; var txt = m.querySelector('.modal-body-text'); if (txt) txt.innerText = msg; m.classList.remove('hidden'); setTimeout(function(){ m.classList.add('hidden'); }, 1400);
    }

    btn.addEventListener('click', function(){
        var v = (inUrl.value || '').trim(); if (!v) return;
        try { new URL(v); } catch(e) { alert('URL inválida'); return; }
        var hid = document.createElement('input'); hid.type='hidden'; hid.name='image_urls[]'; hid.value = v; var hidId = 'imgurl_' + Math.random().toString(36).substr(2,9); hid.id = hidId;
        container.appendChild(hid);
        createPreviewBlock(v, hidId);
        inUrl.value = '';
        showSimpleModal('Imagen agregada correctamente');
    });
})();
})();
</script>

<!-- Simple modal for confirmations -->
<div id="simpleModal" class="hidden fixed inset-0 flex items-end sm:items-center justify-center p-4 pointer-events-none">
    <div class="max-w-sm w-full bg-white border rounded shadow-lg p-4 pointer-events-auto">
        <div class="modal-body-text text-sm text-gray-800">Ok</div>
    </div>
</div>
</html>
