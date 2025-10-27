<?php
// Script diagnóstico para detectar contaminación de salida
header('Content-Type: application/json; charset=utf-8');
// Evitar incluir archivos externos; salida mínima
echo json_encode(["diagnostic" => true, "ts" => time()]);
exit;
