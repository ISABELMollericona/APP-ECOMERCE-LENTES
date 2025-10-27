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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    // sanitizar y normalizar
    $nombre = isset($_POST['nombre']) ? trim(strip_tags($_POST['nombre'])) : '';
    $slug = isset($_POST['slug']) ? trim($_POST['slug']) : '';
    $precio_raw = $_POST['precio'] ?? '0';
    $stock_raw = $_POST['stock'] ?? '0';
    $categoria_id_raw = $_POST['categoria_id'] ?? null;

    // CSRF
    if (empty($_POST['_csrf']) || !csrf_check($_POST['_csrf'])) {
        $errors[] = 'Token CSRF inválido.';
    }

    // nombre obligatorio
    if ($nombre === '') {
        $errors[] = 'El nombre del producto es obligatorio.';
    }

    // slug: generar si no viene
    function slugify($s){ $s = mb_strtolower($s,'UTF-8'); $s = preg_replace('/[^a-z0-9\-\s]/u','', $s); $s = preg_replace('/[\s]+/','-', $s); $s = trim($s,'-'); return substr($s,0,180); }
    if ($slug === '') $slug = slugify($nombre ?: time());
    $slug = slugify($slug);
    if (!preg_match('/^[a-z0-9\-]+$/', $slug)) {
        $errors[] = 'Slug inválido. Use solo letras, números y guiones.';
    }

    // precio
    if (!is_numeric($precio_raw)) {
        $errors[] = 'Precio inválido.';
    }
    $precio = number_format((float)$precio_raw, 2, '.', '');
    if ((float)$precio < 0) $errors[] = 'Precio no puede ser negativo.';

    // stock
    $stock = filter_var($stock_raw, FILTER_VALIDATE_INT, ['options'=>['default'=>0,'min_range'=>0]]);
    if ($stock === false) $errors[] = 'Stock inválido.';

    // categoria: si fue enviada, validar existencia en DB
    $categoria_id = null;
    if ($categoria_id_raw !== null && $categoria_id_raw !== '') {
        if (!is_numeric($categoria_id_raw) || (int)$categoria_id_raw <= 0) {
            $errors[] = 'Categoria inválida.';
        } else {
            $categoria_id = (int)$categoria_id_raw;
            // comprobar existencia
            $categoriaExists = false;
            if (file_exists(__DIR__ . '/MODELS/Categoria.php')) {
                require_once __DIR__ . '/MODELS/Categoria.php';
                try {
                    $catModel = new LENTESECOMERCE\MODELS\Categoria();
                    if (method_exists($catModel,'findById')) {
                        $c = $catModel->findById($categoria_id);
                        $categoriaExists = !empty($c);
                    }
                } catch (\Throwable $e) { /* ignore */ }
            }
            if (!$categoriaExists) {
                // fallback: consulta directa
                try {
                    $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
                    $st = $db->prepare('SELECT id FROM categorias WHERE id = ? LIMIT 1');
                    $st->execute([$categoria_id]);
                    $categoriaExists = (bool)$st->fetchColumn();
                } catch (\Throwable $e) { $categoriaExists = false; }
            }
            if (!$categoriaExists) $errors[] = 'La categoría seleccionada no existe.';
        }
    }

    // Comprobar unicidad de slug
    try {
        $found = $prod->findBySlug($slug);
        if (!empty($found)) $errors[] = 'El slug ya existe, elija otro.';
    } catch (\Throwable $e) { /* ignore uniqueness check error */ }

    // Si sin errores, insertar en transacción
    if (empty($errors)) {
        $db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();
            $data = ['nombre' => $nombre, 'slug' => $slug, 'precio' => $precio, 'stock' => $stock, 'categoria_id' => $categoria_id];
            $id = $prod->insert($data);
            if (!$id) throw new Exception('No se pudo insertar el producto.');

            // manejar upload de imagen (primer archivo)
            if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg','jpeg','png','webp'];
                $maxBytes = 2 * 1024 * 1024; // 2MB
                $tmp = $_FILES['image']['tmp_name'];
                $name = basename($_FILES['image']['name']);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $fsize = @filesize($tmp);
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp);
                finfo_close($finfo);
                $validMime = in_array($mime, ['image/jpeg','image/png','image/webp']);
                $validExt = in_array($ext, $allowed);
                if ($fsize <= $maxBytes && $validMime && $validExt && @getimagesize($tmp)) {
                    $filename = 'uploads/products/' . uniqid('pimg_') . '.' . $ext;
                    if (!@move_uploaded_file($tmp, __DIR__ . '/' . $filename)) {
                        throw new Exception('No se pudo mover la imagen subida.');
                    }
                    // guardar en producto_imagenes si existe el modelo
                    if (file_exists(__DIR__ . '/MODELS/ProductoImagen.php')) {
                        require_once __DIR__ . '/MODELS/ProductoImagen.php';
                        $imgModel = new LENTESECOMERCE\MODELS\ProductoImagen();
                        $imgModel->insert(['producto_id'=>$id,'url'=>'/' . $filename,'orden'=>0]);
                    }
                } else {
                    throw new Exception('Imagen inválida. Aceptadas: jpg, png, webp hasta 2MB.');
                }
            }

            $db->commit();
            header('Location: admin_products.php'); exit;
        } catch (\Throwable $e) {
            try { $db->rollBack(); } catch (\Throwable $_) {}
            $errors[] = 'Error al guardar el producto: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Crear producto</title>
    <!-- Tailwind is loaded in header partial -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>/* small helper to match inputs */</style>
</head>
<body class="bg-gray-50 text-gray-800">
    <?php include __DIR__ . '/views/partials/header.php'; ?>
    <main class="max-w-3xl mx-auto p-6">
        <div class="bg-white shadow rounded-lg p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-semibold">Crear producto</h3>
                <a href="admin_products.php" class="text-sm text-blue-600 hover:underline">Volver a listado</a>
            </div>

            <?php if (!empty($errors)) {
                echo '<div class="mb-4 p-4 bg-red-50 border border-red-200 rounded">';
                echo '<ul class="text-sm text-red-700">';
                foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>';
                echo '</ul></div>';
            } ?>

            <form method="post" enctype="multipart/form-data" class="space-y-4">
                <?php echo csrf_field(); ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Nombre</label>
                    <input name="nombre" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Slug</label>
                    <input name="slug" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Precio</label>
                        <input name="precio" value="0.00" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Stock</label>
                        <input name="stock" value="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Categoria ID</label>
                    <input name="categoria_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Imagen (opcional)</label>
                    <input id="inputImage" type="file" name="image" accept="image/*" class="mt-1 block w-full" />
                    <div id="imagePreview" class="mt-3">
                        <!-- preview will be injected here -->
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Aceptado: jpg, png, webp. Máx 2MB.</p>
                </div>

                <div class="pt-4 flex items-center justify-end">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-md">Crear</button>
                </div>
            </form>
        </div>
    </main>
</body>
<script>
// Client-side single image preview for product_create.php
;(function(){
    const inp = document.getElementById('inputImage');
    const preview = document.getElementById('imagePreview');
    if (!inp || !preview) return;
    inp.addEventListener('change', function(){
        preview.innerHTML = '';
        const f = this.files && this.files[0];
        if (!f) return;
        if (!f.type.startsWith('image/')) {
            preview.innerHTML = '<p class="text-sm text-red-600">Archivo no es una imagen.</p>';
            return;
        }
        const maxBytes = 2 * 1024 * 1024;
        if (f.size > maxBytes) {
            preview.innerHTML = '<p class="text-sm text-red-600">La imagen supera 2MB.</p>';
            return;
        }
        const img = document.createElement('img');
        img.className = 'w-32 h-32 object-cover rounded border';
        img.alt = 'Preview';
        preview.appendChild(img);
        const reader = new FileReader();
        reader.onload = function(e){ img.src = e.target.result; };
        reader.readAsDataURL(f);
    });
})();
</script>
</html>
