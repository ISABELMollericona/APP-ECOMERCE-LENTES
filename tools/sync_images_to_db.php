<?php
/**
 * tools/sync_images_to_db.php
 *
 * Escanea uploads/products/ y crea registros en tabla producto_imagenes
 * Si los archivos siguen el patrón {producto_id}.{ext} se asume producto_id.
 * Opcional: pasar ruta a CSV en formato producto_id,filename,alt_text
 * Usage: php tools/sync_images_to_db.php [optional-mapping.csv]
 */

chdir(__DIR__ . '/..');
require_once __DIR__ . '/../MODELS/Database.php';

use LENTESECOMERCE\MODELS\Database;

$uploadsDir = __DIR__ . '/../uploads/products';
if (!is_dir($uploadsDir)) {
    echo "uploads/products/ no existe. Crea el directorio y copia tus imágenes allí.\n";
    exit(1);
}

$db = Database::getInstance()->getConnection();

$mappingCsv = $argv[1] ?? null;
$mappings = [];
if ($mappingCsv && file_exists($mappingCsv)) {
    $f = fopen($mappingCsv, 'r');
    while (($row = fgetcsv($f)) !== false) {
        if (count($row) >= 2) {
            $pid = intval($row[0]); $file = trim($row[1]); $alt = isset($row[2]) ? $row[2] : null;
            if ($pid && $file) $mappings[$file] = ['producto_id' => $pid, 'alt_text' => $alt];
        }
    }
    fclose($f);
}

$files = glob($uploadsDir . '/*');
$inserted = 0; $skipped = 0; $errors = 0;
foreach ($files as $fpath) {
    if (!is_file($fpath)) continue;
    $filename = basename($fpath);
    $producto_id = null; $alt_text = null;
    if (isset($mappings[$filename])) {
        $producto_id = intval($mappings[$filename]['producto_id']);
        $alt_text = $mappings[$filename]['alt_text'];
    } else {
        // intentar extraer id desde el nombre (ej: 123.jpg o 123-main.png)
        if (preg_match('/^(\d+)(?:[^\d].*)?\./', $filename, $m)) {
            $producto_id = intval($m[1]);
        }
    }
    if (!$producto_id) { echo "SKIP (no product id): $filename\n"; $skipped++; continue; }

    // construir URL relativa como en el proyecto
    $url = '/uploads/products/' . $filename;

    try {
        // comprobar si ya existe
        $stmt = $db->prepare('SELECT id FROM producto_imagenes WHERE producto_id = :pid AND url = :url LIMIT 1');
        $stmt->execute([':pid' => $producto_id, ':url' => $url]);
        $exists = $stmt->fetch();
        if ($exists) { echo "EXISTS: $filename (producto $producto_id)\n"; $skipped++; continue; }

        $stmt2 = $db->prepare('INSERT INTO producto_imagenes (producto_id, url, orden, alt_text) VALUES (:pid, :url, 0, :alt)');
        $stmt2->execute([':pid' => $producto_id, ':url' => $url, ':alt' => $alt_text]);
        echo "INSERTED: $filename -> producto $producto_id\n";
        $inserted++;
    } catch (\Throwable $e) {
        echo "ERROR processing $filename: " . $e->getMessage() . "\n"; $errors++;
    }
}

echo "Done. Inserted: $inserted, Skipped: $skipped, Errors: $errors\n";

?>
