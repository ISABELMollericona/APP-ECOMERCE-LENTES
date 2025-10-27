<?php
/**
 * Variables esperadas:
 * - $productos: array de productos
 */
require_once __DIR__ . '/../MODELS/ProductoImagen.php';
require_once __DIR__ . '/../MODELS/Color.php';
use LENTESECOMERCE\MODELS\ProductoImagen;
use LENTESECOMERCE\MODELS\Color;
if (session_status() === PHP_SESSION_NONE) session_start();
$imgModel = new ProductoImagen();
$colorModel = new Color();
$favorites = $_SESSION['favorites'] ?? [];

// base path for building correct URLs when app is not at domain root
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($basePath === '/') $basePath = '';

function build_img_url($img){
    global $basePath;
    if (!$img) return '';
    $img = (string)$img;
    // absolute http(s)
    if (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0) return $img;
    // already a full path starting with basePath
    if ($basePath && strpos($img, $basePath) === 0) return $img;
    // starts with slash: append to basePath
    if (substr($img,0,1) === '/') return $basePath . $img;
    // relative path: prefix with basePath
    return $basePath . '/' . ltrim($img, '/');
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Productos</title>
    <link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#2563eb">

</head>
<body class="bg-gray-50 text-gray-800">
    <?php include __DIR__ . '/partials/header.php'; ?>
    <main class="w-full p-0">
    <!-- Hero / category carousel -->
    <section class="relative mb-8">
        <?php
        $heroImages = [
            'https://www.dioptik.com.bo/cdn/shop/files/oficial_masculino_1728x.jpg?v=1633188137',
            'https://www.dioptik.com.bo/cdn/shop/files/femenino_original_1728x.jpg?v=1633188095',
            'https://media.sunglasshut.com/cms/resource/blob/1453904/706aec7d8169036da6e1d1bdbdf7fcb8/sgh-desktop-hp-z1bis-l-data.jpg'
        ];
        // prepare category links (same logic as before)
        $catLinks = [];
        try {
            if (file_exists(__DIR__ . '/../MODELS/Categoria.php')){
                require_once __DIR__ . '/../MODELS/Categoria.php';
                $catModel = new LENTESECOMERCE\MODELS\Categoria();
                if (method_exists($catModel, 'findAll')) {
                    $dbcats = $catModel->findAll(50);
                } else {
                    $dbcats = $catModel->all ?? [];
                }
                if (!empty($dbcats) && is_array($dbcats)){
                    $count = 0;
                    foreach ($dbcats as $c){
                        if ($count++ > 7) break;
                        $slug = $c['slug'] ?? ($c['nombre'] ?? '');
                        $label = $c['nombre'] ?? $slug;
                        $id = isset($c['id']) ? (int)$c['id'] : 0;
                        // prefer linking by category id for reliable filtering handled by index.php
                        if ($id) {
                            $url = 'index.php?categoria_id=' . $id;
                        } else {
                            $url = ($slug === 'todos' || $slug === '') ? 'index.php' : 'index.php?category=' . urlencode($slug);
                        }
                        $catLinks[] = ['url' => $url, 'label' => $label, 'id' => $id, 'slug' => $slug];
                    }
                }
            }
        } catch (\Throwable $e) {}
        if (empty($catLinks)) {
            $catLinks = [
                ['url'=>'index.php','label'=>'Todos'],
                ['url'=>'index.php?category=femenino','label'=>'Femenino'],
                ['url'=>'index.php?category=masculino','label'=>'Masculino'],
                ['url'=>'index.php?category=infantil','label'=>'Infantil'],
                ['url'=>'index.php?category=deportivos','label'=>'Deportivos'],
                ['url'=>'index.php?category=conocenos','label'=>'Conócenos'],
            ];
        }
        ?>
        <div class="relative rounded-lg overflow-hidden">
            <?php foreach ($heroImages as $i => $himg): ?>
                <div class="hero-slide <?php echo $i===0? '':'hidden'; ?> bg-cover bg-center" style="background-image: url('<?php echo htmlspecialchars($himg); ?>'); height:80vh; min-height:360px;">
                    <div class="bg-black bg-opacity-20 w-full h-full p-8 flex flex-col justify-center">
                        <div class="max-w-4xl mx-auto text-center text-white drop-shadow-lg">
                            <h2 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-2">ENCUENTRA TU ESTILO</h2>
                            <p class="text-xl md:text-2xl mb-6">Monturas y Gafas - Elige por categoría</p>
                            <div class="inline-flex bg-black bg-opacity-30 rounded-full px-4 py-2 gap-3 backdrop-blur-md">
                                <?php foreach ($catLinks as $cl){ echo '<a href="'.htmlspecialchars($cl['url']).'" class="text-white px-4 py-2 bg-black bg-opacity-40 hover:bg-opacity-50 rounded-full font-medium">'.htmlspecialchars($cl['label']).'</a>'; } ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <button id="heroPrev" class="absolute left-4 top-1/2 -translate-y-1/2 bg-white bg-opacity-70 rounded-full p-2">&#10094;</button>
            <button id="heroNext" class="absolute right-4 top-1/2 -translate-y-1/2 bg-white bg-opacity-70 rounded-full p-2">&#10095;</button>
        </div>
        <script>
            (function(){
                var slides = document.querySelectorAll('.hero-slide');
                var idx = 0; var timer = null;
                function show(i){ slides.forEach(function(s){ s.classList.add('hidden'); }); if (slides[i]) slides[i].classList.remove('hidden'); }
                function next(){ idx = (idx+1) % slides.length; show(idx); }
                function prev(){ idx = (idx-1+slides.length) % slides.length; show(idx); }
                document.getElementById('heroNext').addEventListener('click', function(e){ e.preventDefault(); next(); reset(); });
                document.getElementById('heroPrev').addEventListener('click', function(e){ e.preventDefault(); prev(); reset(); });
                function reset(){ if (timer) clearInterval(timer); timer = setInterval(next, 5000); }
                if (slides.length>0) timer = setInterval(next, 5000);
            })();
        </script>
    </section>

    <?php
    // Determine if a category filter is active and get its display name
    $categoriaName = '';
    try {
        if (isset($_GET['categoria_id']) && is_numeric($_GET['categoria_id'])){
            $cid = (int)$_GET['categoria_id'];
            if (file_exists(__DIR__ . '/../MODELS/Categoria.php')){
                require_once __DIR__ . '/../MODELS/Categoria.php';
                $catModel = new LENTESECOMERCE\MODELS\Categoria();
                if (method_exists($catModel,'findById')){
                    $c = $catModel->findById($cid);
                } else {
                    $all = $catModel->findAll(200) ?? ($catModel->all ?? []);
                    $c = null;
                    if (!empty($all)) foreach($all as $cc) if ((int)($cc['id']??0) === $cid) { $c = $cc; break; }
                }
                if (!empty($c)) $categoriaName = $c['nombre'] ?? '';
            }
        } elseif (isset($_GET['category']) && $_GET['category'] !== ''){
            $slugParam = $_GET['category'];
            if (file_exists(__DIR__ . '/../MODELS/Categoria.php')){
                require_once __DIR__ . '/../MODELS/Categoria.php';
                $catModel = new LENTESECOMERCE\MODELS\Categoria();
                $found = null;
                if (method_exists($catModel,'findBySlug')){
                    $found = $catModel->findBySlug($slugParam);
                } else {
                    $all = $catModel->findAll(200) ?? ($catModel->all ?? []);
                    if (!empty($all)) foreach($all as $cc) if (($cc['slug'] ?? '') === $slugParam) { $found = $cc; break; }
                }
                if (!empty($found)){
                    $categoriaName = $found['nombre'] ?? $found['slug'] ?? urldecode($slugParam);
                } else {
                    // fallback to showing the slug text
                    $categoriaName = urldecode($slugParam);
                }
            } else {
                $categoriaName = urldecode($_GET['category']);
            }
        }
    } catch (\Throwable $e) { /* ignore errors retrieving category name */ }
    ?>

    <div class="max-w-6xl mx-auto px-6 py-6">
    <div class="flex items-center gap-4">
        <h1 class="text-3xl font-semibold mb-6"><?php echo $categoriaName ? 'Categoria: '.htmlspecialchars($categoriaName) : 'Productos'; ?></h1>
        <button id="loadByApiBtn" class="ml-2 px-3 py-1 text-sm bg-yellow-400 text-gray-900 rounded">Cargar con AJAX</button>
        <button id="showTableBtn" class="ml-2 px-3 py-1 text-sm bg-blue-400 text-white rounded">Mostrar como tabla</button>
    </div>
    <?php if (empty($productos)): ?>
        <p class="text-gray-600">No hay productos.</p>
    <?php else: ?>

    <div id="productsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($productos as $p): ?>
            <?php
                $images = $imgModel->findByProducto($p['id']);
                $img = $images[0]['url'] ?? 'components/img/product-1.jpg';
                $img = build_img_url($img);
                $colorName = '';
                if (!empty($p['color_id'])){
                    $c = $colorModel->findById($p['color_id']);
                    if ($c) $colorName = $c['nombre'];
                }
                $isFav = in_array($p['id'], $favorites);
            ?>
            <article class="bg-white rounded-lg shadow overflow-hidden flex flex-col">
                    <div class="relative product-carousel" data-id="<?php echo (int)$p['id']; ?>">
                        <?php $fallback = htmlspecialchars(build_img_url('components/img/product-1.jpg'));
                            $imgs = $images ? array_column($images,'url') : [$img];
                            foreach ($imgs as $i => $u) {
                                $u2 = htmlspecialchars(build_img_url($u));
                                $show = $i === 0 ? '' : 'hidden';
                                echo '<img src="'.$u2.'" alt="'.htmlspecialchars($p['nombre']).'" onerror="this.onerror=null;this.src=\''.$fallback.'\';" class="w-full h-48 object-cover '. $show .' carousel-slide" data-index="'.$i.'">';
                            }
                        ?>
                        <button class="absolute left-2 top-1/2 -translate-y-1/2 bg-white bg-opacity-70 rounded-full p-1 prev-btn" aria-label="Anterior">&#10094;</button>
                        <button class="absolute right-2 top-1/2 -translate-y-1/2 bg-white bg-opacity-70 rounded-full p-1 next-btn" aria-label="Siguiente">&#10095;</button>
                    </div>
                <div class="p-4 flex-1 flex flex-col">
                    <h3 class="text-lg font-medium mb-1"><a href="index.php?action=view&slug=<?php echo urlencode($p['slug']); ?>" class="hover:underline text-gray-900"><?php echo htmlspecialchars($p['nombre']); ?></a></h3>
                    <p class="text-sm text-gray-600 mb-2">Precio: <span class="font-semibold text-gray-800"><?php echo number_format($p['precio'],2); ?> BOB</span></p>
                    <?php if ($colorName): ?>
                        <p class="text-sm text-gray-600 mb-2">Color: <span class="ml-1 text-gray-800"><?php echo htmlspecialchars($colorName); ?></span></p>
                    <?php endif; ?>
                    <div class="mt-auto flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                        <a href="agregar_carrito.php?id=<?php echo $p['id']; ?>" class="inline-flex items-center justify-center px-3 py-1 border rounded text-sm text-gray-700 hover:bg-gray-100 add-to-cart" data-id="<?php echo $p['id']; ?>" aria-label="Agregar al carrito">
                                                                                                <!-- cart icon (alternate) -->
                                                                                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                                                                    <path d="M7 6h13l-1.2 6.4A2 2 0 0 1 16.86 14H9.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                                                                                    <path d="M7 6L6 3H3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                                                                                    <circle cx="10" cy="19" r="1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></circle>
                                                                                                    <circle cx="18" cy="19" r="1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></circle>
                                                                                                </svg>
                                                        </a>
                                                        <button class="inline-flex items-center justify-center px-3 py-1 border rounded text-sm text-red-600 btn-fav" data-id="<?php echo $p['id']; ?>" aria-pressed="<?php echo $isFav? 'true':'false'; ?>" aria-label="Favorito">
                                                                <!-- heart icon, toggled via data-favorited attribute -->
                                                                <svg class="w-5 h-5 icon-heart" viewBox="0 0 24 24" fill="<?php echo $isFav? 'currentColor':'none'; ?>" stroke="currentColor" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 1 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"></path>
                                                                </svg>
                                                        </button>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                        <a href="index.php?action=view&slug=<?php echo urlencode($p['slug']); ?>" class="inline-flex items-center px-3 py-1 bg-blue-600 text-white rounded text-sm" aria-label="Ver producto">
                                                                <!-- eye icon -->
                                                                <svg class="w-5 h-5 mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                                    <path d="M2 12s4-8 10-8 10 8 10 8-4 8-10 8S2 12 2 12z" stroke-linecap="round" stroke-linejoin="round"></path>
                                                                    <circle cx="12" cy="12" r="3" stroke-linecap="round" stroke-linejoin="round"></circle>
                                                                </svg>
                                                                Ver
                                                        </a>
                                                        <button class="inline-flex items-center px-3 py-1 border rounded text-sm" data-quickview="<?php echo $p['id']; ?>" aria-label="Vista rápida">
                                                                <!-- magnifier icon -->
                                                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                                    <circle cx="11" cy="11" r="6" stroke-linecap="round" stroke-linejoin="round"></circle>
                                                                    <path d="M21 21l-4.35-4.35" stroke-linecap="round" stroke-linejoin="round"></path>
                                                                </svg>
                                                        </button>
                                                </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>
    </main>

    <!-- Modal de error global -->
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
        showError('Debes iniciar sesión para ver todos los detalles y funcionalidades.');
      });
    <?php endif; ?>
    // Puedes usar showError('Mensaje de error') en cualquier validación JS/AJAX
    </script>

    <script>
    // Favorite toggle (simple GET) - update heart SVG fill on success
    document.querySelectorAll('.btn-fav').forEach(function(btn){
        btn.addEventListener('click', function(){
            var id = this.getAttribute('data-id');
            var that = this;
            fetch('favorite_action.php?action=toggle&id='+encodeURIComponent(id))
                .then(function(r){ return r.json(); })
                .then(function(json){
                    if (json && json.success){
                        that.setAttribute('aria-pressed', json.favorited ? 'true' : 'false');
                        var svg = that.querySelector('.icon-heart');
                        if (svg){
                            if (json.favorited){
                                svg.setAttribute('fill','currentColor');
                                that.classList.add('text-red-600');
                            } else {
                                svg.setAttribute('fill','none');
                                that.classList.remove('text-red-600');
                            }
                        }
                    }
                }).catch(function(){ /* noop */ });
        });
    });
    </script>
    <script>
    // Simple product image carousel logic
    document.querySelectorAll('.product-carousel').forEach(function(car){
        var slides = car.querySelectorAll('.carousel-slide');
        var idx = 0;
        function show(i){
            slides.forEach(function(s){ s.classList.add('hidden'); });
            if (slides[i]) slides[i].classList.remove('hidden');
        }
        car.querySelectorAll('.prev-btn').forEach(function(b){ b.addEventListener('click', function(e){ e.preventDefault(); idx = (idx - 1 + slides.length) % slides.length; show(idx); }); });
        car.querySelectorAll('.next-btn').forEach(function(b){ b.addEventListener('click', function(e){ e.preventDefault(); idx = (idx + 1) % slides.length; show(idx); }); });
    });
    </script>
    <script>
    // AJAX example: cargar productos desde api/products.php y renderizarlos en el grid
    (function(){
        function getFilterParams(){
            var allowed = ['q','categoria_id','color_id','precio_min','precio_max','limit','offset','category','slug'];
            var params = new URLSearchParams(window.location.search);
            var out = new URLSearchParams();
            allowed.forEach(function(k){ if (params.has(k)) out.set(k, params.get(k)); });
            return out.toString();
        }

        var currentMeta = { total: 0, limit: 50, offset: 0 };

        function renderProducts(data){
            var container = document.getElementById('productsGrid');
            if (!container) return;
            if (!data || !Array.isArray(data)) { container.innerHTML = '<p>No hay productos.</p>'; return; }
            var html = '';
            data.forEach(function(p){
                var img = p.image || p.url || 'components/img/product-1.jpg';
                // si el API no expone imagen, usamos fallback
                html += '<article class="bg-white rounded-lg shadow overflow-hidden flex flex-col">';
                html += '<div class="relative">';
                html += '<img src="'+encodeURI(img)+'" alt="'+(p.nombre?escapeHtml(p.nombre):'')+'" onerror="this.onerror=null;this.src=\'components/img/product-1.jpg\'" class="w-full h-48 object-cover">';
                html += '</div>';
                html += '<div class="p-4 flex-1 flex flex-col">';
                html += '<h3 class="text-lg font-medium mb-1"><a href="index.php?action=view&slug='+encodeURIComponent(p.slug || '')+'" class="hover:underline text-gray-900">'+(p.nombre?escapeHtml(p.nombre):'Sin nombre')+'</a></h3>';
                html += '<p class="text-sm text-gray-600 mb-2">Precio: <span class="font-semibold text-gray-800">'+(p.precio!==undefined?Number(p.precio).toFixed(2)+' BOB':'-')+'</span></p>';
                html += '<div class="mt-auto flex items-center justify-between">';
                html += '<div class="flex items-center gap-2">';
                html += '<a href="agregar_carrito.php?id='+encodeURIComponent(p.id || '')+'" class="inline-flex items-center justify-center px-3 py-1 border rounded text-sm text-gray-700 hover:bg-gray-100">Agregar</a>';
                html += '</div>';
                html += '<div class="flex items-center gap-2">';
                html += '<a href="index.php?action=view&slug='+encodeURIComponent(p.slug || '')+'" class="inline-flex items-center px-3 py-1 bg-blue-600 text-white rounded text-sm">Ver</a>';
                html += '</div></div></div></article>';
            });
            container.innerHTML = html;
        }

        function escapeHtml(str){ return String(str).replace(/[&<>\"']/g, function(s){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]); }); }

        function renderPagination(){
            var parent = document.querySelector('.max-w-6xl') || document.querySelector('main');
            var exist = document.getElementById('apiPagination');
            if (exist) exist.remove();
            var div = document.createElement('div'); div.id = 'apiPagination'; div.className = 'mt-4 flex items-center gap-2';
            var prev = document.createElement('button'); prev.textContent = 'Anterior'; prev.className = 'px-3 py-1 bg-gray-200 rounded';
            var next = document.createElement('button'); next.textContent = 'Siguiente'; next.className = 'px-3 py-1 bg-gray-200 rounded';
            prev.disabled = currentMeta.offset <= 0; next.disabled = (currentMeta.offset + currentMeta.limit) >= currentMeta.total;
            prev.addEventListener('click', function(){ if (currentMeta.offset <= 0) return; var newOffset = Math.max(0, currentMeta.offset - currentMeta.limit); var qs = getFilterParams(); qs = new URLSearchParams(qs); qs.set('offset', newOffset); qs.set('limit', currentMeta.limit); fetchFromApi(qs.toString()); });
            next.addEventListener('click', function(){ var newOffset = currentMeta.offset + currentMeta.limit; if (newOffset >= currentMeta.total) return; var qs = getFilterParams(); qs = new URLSearchParams(qs); qs.set('offset', newOffset); qs.set('limit', currentMeta.limit); fetchFromApi(qs.toString()); });
            div.appendChild(prev); div.appendChild(document.createTextNode(' ' + (currentMeta.offset + 1) + ' - ' + Math.min(currentMeta.total, currentMeta.offset + currentMeta.limit) + ' de ' + currentMeta.total + ' ')); div.appendChild(next);
            if (parent) parent.appendChild(div);
        }

        function loadFromApi(){
            var qs = getFilterParams();
            var url = 'api/products.php' + (qs ? ('?'+qs) : '');
            fetch(url, { credentials: 'same-origin' })
                .then(function(r){ return r.json(); })
                .then(function(json){ if (json && json.success){ currentMeta = json.meta || currentMeta; renderProducts(json.products || (json.product? [json.product]: [])); renderPagination(); } else { console.warn('API error', json); } })
                .catch(function(err){ console.error('Error cargando productos:', err); });
        }

        function fetchFromApi(qs){ var url = 'api/products.php' + (qs ? ('?'+qs) : ''); fetch(url, { credentials: 'same-origin' }).then(function(r){ return r.json(); }).then(function(json){ if (json && json.success){ currentMeta = json.meta || currentMeta; renderProducts(json.products || (json.product? [json.product]: [])); renderPagination(); } else console.warn('API error', json); }).catch(function(err){ console.error('Error:', err); }); }

        var btn = document.getElementById('loadByApiBtn');
        if (btn) btn.addEventListener('click', function(e){ e.preventDefault(); loadFromApi(); });

        // Tabla: construir y mostrar tabla HTML con id, nombre, precio, stock, categoria_id
        var tableContainer = null;
        function buildTable(products){
            if (!tableContainer) {
                tableContainer = document.createElement('div');
                tableContainer.id = 'productsTableContainer';
                tableContainer.className = 'mt-6 overflow-x-auto';
                var parent = document.querySelector('.max-w-6xl') || document.querySelector('main');
                if (parent) parent.appendChild(tableContainer);
            }
            if (!products || !products.length) {
                tableContainer.innerHTML = '<p class="text-gray-600">No hay productos para mostrar.</p>';
                return;
            }
            var html = '<table class="min-w-full bg-white">';
            html += '<thead><tr class="bg-gray-100 text-left"><th class="px-4 py-2">Imagen</th><th class="px-4 py-2">ID</th><th class="px-4 py-2">Nombre</th><th class="px-4 py-2">Precio</th><th class="px-4 py-2">Stock</th><th class="px-4 py-2">Categoria</th></tr></thead>';
            html += '<tbody>';
            products.forEach(function(p){
                html += '<tr class="border-b">';
                var imgCell = '';
                if (p.image) imgCell = '<img src="'+encodeURI(p.image)+'" style="height:48px;width:auto;object-fit:cover;">';
                html += '<td class="px-4 py-2">'+imgCell+'</td>';
                html += '<td class="px-4 py-2">'+escapeHtml(String(p.id || ''))+'</td>';
                html += '<td class="px-4 py-2">'+escapeHtml(p.nombre || '')+'</td>';
                html += '<td class="px-4 py-2">'+(p.precio!==undefined?Number(p.precio).toFixed(2):'')+'</td>';
                html += '<td class="px-4 py-2">'+escapeHtml(String(p.stock || ''))+'</td>';
                html += '<td class="px-4 py-2">'+escapeHtml(p.categoria_nombre || p.categoria_id || '')+'</td>';
                html += '</tr>';
            });
            html += '</tbody></table>';
            tableContainer.innerHTML = html;
        }

        var showTableBtn = document.getElementById('showTableBtn');
        if (showTableBtn) showTableBtn.addEventListener('click', function(e){
            e.preventDefault();
            // load and build table
            var qs = getFilterParams();
            var url = 'api/products.php' + (qs ? ('?'+qs) : '');
            fetch(url, { credentials: 'same-origin' })
                .then(function(r){ return r.json(); })
                .then(function(json){ if (json && json.success){ var list = json.products || (json.product? [json.product]: []); buildTable(list); } else { console.warn('API error', json); } })
                .catch(function(err){ console.error('Error cargando productos para tabla:', err); });
        });

        // opcional: auto-cargar si se pasa ?ajax=1
        try { var u = new URL(window.location.href); if (u.searchParams.get('ajax') === '1') loadFromApi(); } catch(e){}
    })();
    </script>
    <script src="components/lib/easing/easing.min.js"></script>
    <script src="components/js/main.js"></script>
</body>
</html>

<?php include __DIR__ . '/partials/footer.php'; ?>
