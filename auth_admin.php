<?php
// auth_admin.php - helper para proteger rutas de administrador
if (session_status() === PHP_SESSION_NONE) session_start();

function require_admin($redirect = 'index.php'){
    if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'){
        // opción: redirigir o mostrar 403
        header('Location: ' . $redirect);
        exit;
    }
}

?>
