<?php
session_start();
header('Content-Type: application/json');
$action = $_GET['action'] ?? null;
if ($action !== 'toggle') {
    echo json_encode(['success'=>false,'error'=>'invalid_action']);
    exit;
}
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success'=>false,'error'=>'invalid_id']);
    exit;
}
$favorites = &$_SESSION['favorites'];
if (!is_array($favorites)) $favorites = [];
if (in_array($id, $favorites)) {
    // remove
    $favorites = array_values(array_filter($favorites, function($v) use ($id){ return $v != $id; }));
    $favorited = false;
} else {
    $favorites[] = $id;
    $favorited = true;
}
echo json_encode(['success'=>true,'favorited'=>$favorited,'favorites'=>$favorites]);
exit;
