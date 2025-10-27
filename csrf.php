<?php
// csrf.php - helper simple para tokens CSRF
if (session_status() === PHP_SESSION_NONE) session_start();

function csrf_token() {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(){
    $t = htmlspecialchars(csrf_token());
    return '<input type="hidden" name="_csrf" value="' . $t . '">';
}

function csrf_check($token){
    if (empty($_SESSION['_csrf_token'])) return false;
    return hash_equals($_SESSION['_csrf_token'], (string)$token);
}

?>
