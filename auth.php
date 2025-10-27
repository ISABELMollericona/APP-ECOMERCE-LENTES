<?php
session_start();
require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Usuario.php';

use LENTESECOMERCE\MODELS\Usuario;

$action = $_REQUEST['action'] ?? null;
$userModel = new Usuario();

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $u = $userModel->findByEmail($email);
    if ($u && password_verify($password, $u['password_hash'])) {
        // login ok
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['user_name'] = $u['nombre'];
        $_SESSION['user_role'] = $u['rol'] ?? 'cliente';
        // allow optional redirect back to caller (careful: only allow internal redirects)
        $redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? 'index.php';
        // basic safety: prevent external redirects
        if (strpos($redirect, 'http://') === 0 || strpos($redirect, 'https://') === 0) {
            $redirect = 'index.php';
        }
        header('Location: ' . $redirect);
        exit;
    }
    // failed
    $_SESSION['auth_error'] = 'Credenciales inválidas';
    header('Location: index.php');
    exit;
}

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($nombre) || empty($email) || empty($password)) {
        $_SESSION['auth_error'] = 'Complete los campos';
        header('Location: index.php');
        exit;
    }
    $existing = $userModel->findByEmail($email);
    if ($existing) {
        $_SESSION['auth_error'] = 'Email ya registrado';
        header('Location: index.php');
        exit;
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = $userModel->insert(['nombre'=>$nombre,'email'=>$email,'password_hash'=>$hash]);
    if ($id) {
        $_SESSION['user_id'] = $id;
        $_SESSION['user_name'] = $nombre;
        // default role for new users in the database is 'cliente'
        $_SESSION['user_role'] = 'cliente';
        header('Location: index.php');
        exit;
    }
    $_SESSION['auth_error'] = 'Error creando usuario';
    header('Location: index.php');
    exit;
}

if ($action === 'logout') {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit;
}

// default
header('Location: index.php');
exit;
