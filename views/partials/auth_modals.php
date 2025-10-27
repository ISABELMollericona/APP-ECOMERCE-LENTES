
<?php
// Login and Register modals
?>
<!-- Auth Modals -->
<div id="modalBackdrop" class="hidden fixed inset-0 bg-black/50 z-50 items-center justify-center">
    <div id="modalContainer" class="relative bg-white rounded-lg max-w-md w-full p-6 shadow-xl mx-4">
        <button id="modalClose" aria-label="Cerrar" class="absolute right-3 top-3 text-gray-500 hover:text-gray-800">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div id="loginView" class="">
            <h4 class="text-lg font-semibold mb-4">Iniciar sesión</h4>
            <form method="post" action="auth.php" class="space-y-4">
                <input type="hidden" name="action" value="login">
                <div>
                    <label class="block text-sm text-gray-600 mb-1">Email</label>
                    <input name="email" type="email" required class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-yellow-300" />
                </div>
                <div>
                    <label class="block text-sm text-gray-600 mb-1">Contraseña</label>
                    <input name="password" type="password" required class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-yellow-300" />
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-yellow-400 hover:bg-yellow-500 text-white font-semibold rounded px-4 py-2" type="submit">Entrar</button>
                    <a href="#" id="showRegister" class="text-sm text-gray-600 hover:underline">Crear cuenta</a>
                </div>
            </form>
        </div>

        <div id="registerView" class="hidden">
            <h4 class="text-lg font-semibold mb-4">Registrarse</h4>
            <form method="post" action="auth.php" class="space-y-4">
                <input type="hidden" name="action" value="register">
                <div>
                    <label class="block text-sm text-gray-600 mb-1">Nombre</label>
                    <input name="nombre" type="text" required class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-yellow-300" />
                </div>
                <div>
                    <label class="block text-sm text-gray-600 mb-1">Email</label>
                    <input name="email" type="email" required class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-yellow-300" />
                </div>
                <div>
                    <label class="block text-sm text-gray-600 mb-1">Contraseña</label>
                    <input name="password" type="password" required class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-yellow-300" />
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-green-500 hover:bg-green-600 text-white font-semibold rounded px-4 py-2" type="submit">Crear cuenta</button>
                    <a href="#" id="showLogin" class="text-sm text-gray-600 hover:underline">¿Ya tienes cuenta? Entrar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){
    var backdrop = document.getElementById('modalBackdrop');
    var modalClose = document.getElementById('modalClose');
    var loginView = document.getElementById('loginView');
    var registerView = document.getElementById('registerView');

    function openModal(which){
        if (which === 'register'){
            loginView.classList.add('hidden');
            registerView.classList.remove('hidden');
        } else {
            loginView.classList.remove('hidden');
            registerView.classList.add('hidden');
        }
        backdrop.classList.remove('hidden');
        backdrop.classList.add('flex');
        // focus first input for accessibility
        var first = backdrop.querySelector('input'); if (first) first.focus();
    }
    function closeModal(){ backdrop.classList.add('hidden'); backdrop.classList.remove('flex'); }

    document.querySelectorAll('[data-open]').forEach(function(el){
        el.addEventListener('click', function(e){
            e.preventDefault();
            var which = el.getAttribute('data-open');
            closeMenuIfOpen();
            openModal(which);
        });
    });
    // internal links to switch views
    var showRegister = document.getElementById('showRegister');
    var showLogin = document.getElementById('showLogin');
    if (showRegister) showRegister.addEventListener('click', function(e){ e.preventDefault(); openModal('register'); });
    if (showLogin) showLogin.addEventListener('click', function(e){ e.preventDefault(); openModal('login'); });
    function closeMenuIfOpen(){ var menu = document.getElementById('userMenu'); if (menu) menu.style.display='none'; }
    modalClose.addEventListener('click', closeModal);
    backdrop.addEventListener('click', function(e){ if (e.target === backdrop) closeModal(); });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });
})();
</script>
