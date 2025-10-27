<?php
// Obtener conexión usando el Singleton de Database
require_once __DIR__ . '/MODELS/Database.php';
$conexion = \LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();

// Crear tabla payment_tokens si no existe
try {
    // Primero obtener el tipo de dato de la columna id en pedidos
    $stmt = $conexion->query("SHOW COLUMNS FROM pedidos WHERE Field = 'id'");
    $column = $stmt->fetch(PDO::FETCH_ASSOC);
    $idType = $column ? $column['Type'] : 'BIGINT UNSIGNED';
    
    $sql = "CREATE TABLE IF NOT EXISTS payment_tokens (
        token VARCHAR(32) PRIMARY KEY,
        pedido_id {$idType},
        amount DECIMAL(10,2),
        status VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        confirm_url TEXT,
        FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
    )";
    $conexion->exec($sql);
    echo "Tabla payment_tokens creada correctamente\n";
} catch (\PDOException $e) {
    die("Error creando tabla payment_tokens: " . $e->getMessage() . "\n");
}