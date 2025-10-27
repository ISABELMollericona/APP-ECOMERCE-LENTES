<?php
// Load Tailwind once for all views
echo '<script src="https://cdn.tailwindcss.com"></script>';
// Add viewport meta tag for mobile responsiveness
echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">';
// Header partial reworked with Tailwind utilities
?>
<header class="bg-white border-b">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-6">
            <a href="index.php" class="text-xl font-bold text-gray-900">NOVA <span class="inline-block bg-gray-900 text-yellow-300 px-2 rounded">VISION</span></a>
            <button id="openFilter" class="bg-yellow-400 text-gray-900 font-semibold px-3 py-1 rounded">Filtrar productos</button>
        </div>

        <div class="flex items-center gap-4">
            <!-- Search / autocomplete -->
            
            <?php
                // compute base path to support subdirectory installs
                $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); if ($basePath === '/') $basePath = '';
                $adminShort = $basePath . '/admin.php';
                $adminFull = $basePath . '/admin/index.php';
            ?>
            <?php if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="<?php echo htmlspecialchars($adminShort); ?>" class="text-sm border px-3 py-1 rounded">Panel admin</a>
                <a href="<?php echo htmlspecialchars($adminFull); ?>" class="hidden">&nbsp;</a>
            <?php endif; ?>

            <div class="relative">
                <?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
                <?php if (empty($_SESSION['user_id'])): ?>
                    <button id="userToggle" aria-haspopup="true" aria-expanded="false" class="flex items-center gap-2 px-3 py-1 border rounded bg-white">
                        <svg class="w-5 h-5 text-gray-700" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5z" fill="#333"/>
                            <path d="M4 20c0-4 4-6 8-6s8 2 8 6v1H4v-1z" fill="#333"/>
                        </svg>
                        <span class="hidden md:inline">Cuenta</span>
                    </button>
                    <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 bg-white border rounded shadow-lg py-2 z-50">
                        <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="#" data-open="login">Iniciar sesión</a>
                        <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="#" data-open="register">Registrarse</a>
                    </div>
                <?php else: ?>
                    <?php $name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario'); $role = $_SESSION['user_role'] ?? 'cliente'; ?>
                    <button id="userToggle" aria-haspopup="true" aria-expanded="false" class="flex items-center gap-2 px-3 py-1 border rounded bg-white">
                        <svg class="w-5 h-5 text-gray-700" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5z" fill="#333"/>
                            <path d="M4 20c0-4 4-6 8-6s8 2 8 6v1H4v-1z" fill="#333"/>
                        </svg>
                        <span class="text-gray-800"><?php echo $name; ?></span>
                    </button>
                    <div id="userMenu" class="hidden absolute right-0 mt-2 w-56 bg-white border rounded shadow-lg py-2 z-50">
                        <?php if ($role === 'cliente'): ?>
                            <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="mis_pedidos.php">Mis pedidos</a>
                            <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="mis_favoritos.php">Mis favoritos</a>
                        <?php elseif ($role === 'admin'): ?>
                            <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="admin_products.php">Administrar productos</a>
                            <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="admin_pedidos.php">Gestionar pedidos</a>
                            <div class="border-t my-2"></div>
                            <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="mis_pedidos.php">Mis pedidos</a>
                        <?php endif; ?>
                        <div class="border-t my-2"></div>
                        <a class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" href="auth.php?action=logout">Cerrar sesión</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
<script>
// Dropdown toggle
(function(){
        var toggle = document.getElementById('userToggle');
        var menu = document.getElementById('userMenu');
        if (!toggle || !menu) return;
        function openMenu(){ menu.classList.remove('hidden'); toggle.setAttribute('aria-expanded','true'); document.addEventListener('click', onDocClick); document.addEventListener('keydown', onKeyDown); }
        function closeMenu(){ menu.classList.add('hidden'); toggle.setAttribute('aria-expanded','false'); document.removeEventListener('click', onDocClick); document.removeEventListener('keydown', onKeyDown); }
        function onDocClick(e){ if (!menu.contains(e.target) && !toggle.contains(e.target)) closeMenu(); }
        function onKeyDown(e){ if (e.key === 'Escape') closeMenu(); }
        toggle.addEventListener('click', function(e){ e.stopPropagation(); if (menu.classList.contains('hidden')) openMenu(); else closeMenu(); });
})();
</script>
<script>
// Autocomplete search for products
(function(){
    var input = document.getElementById('siteSearchInput');
    var box = document.getElementById('searchSuggestions');
    if (!input || !box) return;

    function debounce(fn, wait){ var t; return function(){ var ctx=this, args=arguments; clearTimeout(t); t=setTimeout(function(){ fn.apply(ctx,args); }, wait); }; }

    function renderList(items){
        if (!items || !items.length) { box.innerHTML = '<div class="px-3 py-2 text-sm text-gray-600">No hay sugerencias</div>'; box.classList.remove('hidden'); return; }
        var html = '<ul class="divide-y">';
        items.forEach(function(p){
            var img = p.image ? '<img src="'+encodeURI(p.image)+'" style="height:36px;width:36px;object-fit:cover" class="rounded mr-2">' : '';
            var name = (p.nombre) ? p.nombre : (p.slug || 'Producto');
            var slug = p.slug || '';
            html += '<li class="px-3 py-2 hover:bg-gray-50 cursor-pointer flex items-center" data-slug="'+encodeURIComponent(slug)+'">'+img+'<div class="text-sm text-gray-800">'+escapeHtml(name)+'<div class="text-xs text-gray-500">'+(p.precio!==undefined?Number(p.precio).toFixed(2)+' BOB':'')+'</div></div></li>';
        });
        html += '</ul>';
        box.innerHTML = html; box.classList.remove('hidden');

        // add click handlers
        box.querySelectorAll('li[data-slug]').forEach(function(li){ li.addEventListener('click', function(){ var s = decodeURIComponent(this.getAttribute('data-slug')||''); if (s) window.location = 'index.php?action=view&slug='+encodeURIComponent(s); }); });
    }

    function escapeHtml(str){ return String(str).replace(/[&<>"']/g, function(s){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]); }); }

    function fetchSuggestions(q){
        if (!q || q.length < 2) { box.classList.add('hidden'); return; }
        var url = 'api/products.php?q='+encodeURIComponent(q)+'&limit=6';
        fetch(url, { credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(json){ if (json && json.success){ renderList(json.products || (json.product? [json.product]: [])); } else { box.classList.remove('hidden'); box.innerHTML = '<div class="px-3 py-2 text-sm text-red-600">Error cargando sugerencias</div>'; } })
            .catch(function(){ box.classList.remove('hidden'); box.innerHTML = '<div class="px-3 py-2 text-sm text-red-600">Error de red</div>'; });
    }

    var doFetch = debounce(function(){ fetchSuggestions(input.value.trim()); }, 250);
    input.addEventListener('input', doFetch);
    // hide on outside click
    document.addEventListener('click', function(e){ if (!box.contains(e.target) && e.target !== input) box.classList.add('hidden'); });
    // keyboard: Enter navigate first suggestion
    input.addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); var first = box.querySelector('li[data-slug]'); if (first) { var s = decodeURIComponent(first.getAttribute('data-slug')||''); if (s) window.location = 'index.php?action=view&slug='+encodeURIComponent(s); } } });
})();
</script>
<?php
// include modals partials
if (file_exists(__DIR__ . '/auth_modals.php')) include __DIR__ . '/auth_modals.php';
if (file_exists(__DIR__ . '/filter_modal.php')) include __DIR__ . '/filter_modal.php';

?>

<!-- PWA: manifest + icons + sw registration + install prompt -->
<link rel="manifest" href="<?php echo ($basePath?:'') . '/manifest.webmanifest'; ?>">
<link rel="icon" sizes="192x192" href="<?php echo ($basePath?:'') . '/components/img/icons/logo-192.png'; ?>">
<link rel="apple-touch-icon" href="<?php echo ($basePath?:'') . '/components/img/icons/logo-192.png'; ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="NOVA VISION">
<meta name="theme-color" content="#F59E0B">

<!-- Estilos para el banner de instalación -->
<style>
.pwa-install-banner {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 16px;
    background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%);
    box-shadow: 0 -4px 6px -1px rgba(0, 0, 0, 0.1);
    z-index: 9999;
    display: none;
    animation: slideUp 0.3s ease-out;
}
@keyframes slideUp {
    from { transform: translateY(100%); }
    to { transform: translateY(0); }
}
.pwa-install-content {
    max-width: 600px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.pwa-install-btn {
    background: #F59E0B;
    color: #1F2937;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    transition: all 0.2s;
}
.pwa-install-btn:hover {
    background: #D97706;
    transform: translateY(-1px);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var basePath = '<?php echo $basePath ?: ''; ?>';
    var deferredPrompt = null;

    // Crear el banner de instalación
    const banner = document.createElement('div');
    banner.className = 'pwa-install-banner';
    banner.innerHTML = `
        <div class="pwa-install-content">
            <div class="flex items-center gap-4">
                <img src="${basePath}/components/img/icons/logo-192.png" alt="NOVA VISION" class="w-12 h-12 rounded-xl shadow">
                <div>
                    <div class="font-bold text-gray-900 text-lg">Instala NOVA VISION</div>
                    <div class="text-gray-600 text-sm">Accede rápidamente desde tu pantalla de inicio</div>
                </div>
            </div>
            <button id="pwaInstallBtn" class="pwa-install-btn">
                Instalar App
            </button>
        </div>
    `;
    document.body.appendChild(banner);

    // Registrar Service Worker
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(basePath + '/sw.js')
            .then(registration => {
                console.log('Service Worker registrado correctamente:', registration.scope);
            })
            .catch(error => {
                console.error('Error al registrar el Service Worker:', error);
            });
    }

    // Manejar evento de instalación
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        
        // Mostrar el banner después de 1.5 segundos
        setTimeout(() => {
            banner.style.display = 'block';
        }, 1500);
        
        // Configurar el botón de instalación
        const installBtn = document.getElementById('pwaInstallBtn');
        installBtn.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            
            // Mostrar el prompt de instalación
            deferredPrompt.prompt();
            
            // Esperar la respuesta del usuario
            const { outcome } = await deferredPrompt.userChoice;
            console.log(`Usuario ${outcome === 'accepted' ? 'aceptó' : 'rechazó'} la instalación`);
            
            // Limpiar el prompt
            deferredPrompt = null;
            
            // Ocultar el banner
            banner.style.display = 'none';
        });
    });

    window.addEventListener('beforeinstallprompt', function(e) {
        // Prevenir la instalación automática
        e.preventDefault();
        deferredPrompt = e;
        
        // Mostrar el banner después de 2 segundos
        setTimeout(function() {
            document.getElementById('installBanner').style.display = 'flex';
        }, 2000);

        // Configurar el botón de instalación
        document.getElementById('installBtn').addEventListener('click', function() {
            // Ocultar el banner
            document.getElementById('installBanner').style.display = 'none';
            
            // Mostrar el prompt de instalación
            deferredPrompt.prompt();
            
            // Esperar la respuesta del usuario
            deferredPrompt.userChoice.then(function(choiceResult) {
                if (choiceResult.outcome === 'accepted') {
                    console.log('Usuario aceptó la instalación');
                }
                deferredPrompt = null;
            });
        });
    });

    // Ocultar el banner si la app ya está instalada
    // Ocultar el banner cuando la app está instalada
    window.addEventListener('appinstalled', (event) => {
        banner.style.display = 'none';
        console.log('¡NOVA VISION se ha instalado correctamente!');
        
        // Mostrar mensaje de éxito
        const successMessage = document.createElement('div');
        successMessage.className = 'fixed top-4 right-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-lg z-50';
        successMessage.innerHTML = `
            <div class="flex items-center">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <p><strong>¡Instalación exitosa!</strong><br>NOVA VISION está lista para usar</p>
            </div>
        `;
        document.body.appendChild(successMessage);
        
        // Remover el mensaje después de 3 segundos
        setTimeout(() => {
            successMessage.remove();
        }, 3000);
    });

    // Detectar si ya está instalada
    if (window.matchMedia('(display-mode: standalone)').matches) {
        console.log('La aplicación ya está instalada');
    } else {
        console.log('La aplicación puede ser instalada');
    }
})();
})();
</script>

<!-- Modal de error global -->
<div id="errorModal" style="display:none;position:fixed;z-index:9999;left:0;top:0;width:100vw;height:100vh;background:rgba(0,0,0,0.4);align-items:center;justify-content:center;">
  <div style="background:#fff;padding:2rem;border-radius:8px;max-width:400px;margin:auto;box-shadow:0 2px 16px rgba(0,0,0,0.2);text-align:center;">
    <h2 style="color:#c00;font-size:1.25rem;margin-bottom:1rem;">Error</h2>
    <div id="errorMessage" style="margin-bottom:1rem;"></div>
    <button onclick="document.getElementById('errorModal').style.display='none'" style="background:#c00;color:#fff;padding:0.5rem 1.5rem;border:none;border-radius:4px;cursor:pointer;">Cerrar</button>
  </div>
</div>
<script>
// Función para mostrar el modal de error global
function showError(message) {
  document.getElementById('errorMessage').innerText = message;
  document.getElementById('errorModal').style.display = 'flex';
}
// Ejemplo: mostrar error si no se inició sesión
<?php if (empty($_SESSION['user_id'])): ?>
  window.addEventListener('DOMContentLoaded', function() {
    showError('Debes iniciar sesión para acceder a todas las funcionalidades.');
  });
<?php endif; ?>
// Puedes usar showError('Mensaje de error') en cualquier validación JS/AJAX
</script>

