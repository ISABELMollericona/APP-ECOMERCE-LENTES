<?php
/**
 * Variables esperadas:
 * - $producto: producto
 * - $imagenes: array de imagenes
 */
// base path for building correct URLs when app is not at domain root
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($basePath === '/') $basePath = '';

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
<!doctype html>
<html>
<head>
    <link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#2563eb">

    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($producto['nombre']); ?></title>
</head>
<body class="bg-gray-50 text-gray-800">
    <?php include __DIR__ . '/partials/header.php'; ?>
    <main class="max-w-4xl mx-auto p-6">
        <div class="bg-white shadow rounded-lg p-6">
            <h1 class="text-2xl font-semibold mb-4"><?php echo htmlspecialchars($producto['nombre']); ?></h1>
            <p class="text-gray-700 mb-4"><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>
            <p class="text-lg font-medium mb-4">Precio: <span class="text-indigo-600"><?php echo number_format($producto['precio'],2); ?> BOB</span></p>

            <?php if (!empty($imagenes)): ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-4">
                    <?php foreach ($imagenes as $img): ?>
                        <div class="border rounded overflow-hidden bg-gray-50">
                            <?php $fallback = htmlspecialchars(build_img_url('components/img/product-1.jpg')); ?>
                            <img src="<?php echo htmlspecialchars(build_img_url($img['url'] ?? '')); ?>" alt="<?php echo htmlspecialchars($img['alt_text'] ?? ''); ?>" onerror="this.onerror=null;this.src='<?php echo $fallback; ?>';" class="w-full h-40 object-cover" />
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="mt-4">
                <a href="index.php" class="inline-flex items-center px-4 py-2 bg-white border rounded text-sm text-gray-700 hover:bg-gray-100">← Volver al listado</a>
            </div>
        </div>
    </main>

    <!-- Modal de error -->
    <div id="errorModal" style="display:none;position:fixed;z-index:9999;left:0;top:0;width:100vw;height:100vh;background:rgba(0,0,0,0.4);align-items:center;justify-content:center;">
      <div style="background:#fff;padding:2rem;border-radius:8px;max-width:400px;margin:auto;box-shadow:0 2px 16px rgba(0,0,0,0.2);text-align:center;">
        <h2 style="color:#c00;font-size:1.25rem;margin-bottom:1rem;">Error</h2>
        <div id="errorMessage" style="margin-bottom:1rem;"></div>
        <button onclick="document.getElementById('errorModal').style.display='none'" style="background:#c00;color:#fff;padding:0.5rem 1.5rem;border:none;border-radius:4px;cursor:pointer;">Cerrar</button>
      </div>
    </div>

    <script>
    // Función para mostrar el modal de error
    function showError(message) {
      document.getElementById('errorMessage').innerText = message;
      document.getElementById('errorModal').style.display = 'flex';
    }

    // Ejemplo: mostrar error si no se inició sesión
    <?php if (empty($_SESSION['user_id'])): ?>
      window.addEventListener('DOMContentLoaded', function() {
        showError('Debes iniciar sesión para ver detalles completos del producto.');
      });
    <?php endif; ?>

    // Puedes usar showError('Mensaje de error') en cualquier validación JS/AJAX
    </script>
</body>
</html>

<?php include __DIR__ . '/partials/footer.php'; ?>
