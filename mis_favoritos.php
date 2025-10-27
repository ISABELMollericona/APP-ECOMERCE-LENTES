<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Función para asegurar que los directorios necesarios existan
function asegurar_directorios() {
    $directories = [
        __DIR__ . '/components/img',
        __DIR__ . '/uploads/products'
    ];

    foreach ($directories as $dir) {
        if (!file_exists($dir)) {
            if (!@mkdir($dir, 0777, true)) {
                error_log("No se pudo crear el directorio: " . $dir);
            }
        }
    }

    // Copiar la imagen por defecto si no existe
    $defaultImagePath = __DIR__ . '/components/img/product-default.jpg';
    $defaultImageSource = __DIR__ . '/components/img/default-image.svg';
    
    if (!file_exists($defaultImagePath) && !file_exists($defaultImageSource)) {
        // Crear un archivo SVG simple como imagen por defecto
        $svgContent = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
    <rect width="100%" height="100%" fill="#f8f9fa"/>
    <text x="50%" y="50%" font-family="Arial" font-size="24" fill="#6c757d" text-anchor="middle">
        No Image Available
    </text>
</svg>
SVG;
        file_put_contents($defaultImageSource, $svgContent);
    }
}

// Ejecutar la función para asegurar los directorios
asegurar_directorios();

require_once __DIR__ . '/MODELS/Database.php';
require_once __DIR__ . '/MODELS/Model.php';
require_once __DIR__ . '/MODELS/Producto.php';

use LENTESECOMERCE\MODELS\Producto;

$productoModel = new Producto();
$fav_ids = $_SESSION['favorites'] ?? [];
$productos = $productoModel->findByIds($fav_ids);

// Obtener las imágenes de los productos
$db = LENTESECOMERCE\MODELS\Database::getInstance()->getConnection();
foreach ($productos as &$producto) {
    $stmt = $db->prepare('SELECT url FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC LIMIT 1');
    $stmt->execute([$producto['id']]);
    $imagen = $stmt->fetch(PDO::FETCH_ASSOC);
    $producto['imagen_principal'] = $imagen ? $imagen['url'] : null;
}
?>
<?php include __DIR__ . '/views/partials/header.php'; ?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">
                <i class="bi bi-heart-fill text-danger me-2"></i>
                Mis Favoritos
            </h2>
            <p class="text-muted mt-2">Los productos que más te gustan en un solo lugar</p>
        </div>
        <a href="index.php" class="btn btn-outline-primary">
            <i class="bi bi-shop"></i> Seguir comprando
        </a>
    </div>

    <?php if (empty($productos)): ?>
        <div class="text-center py-5">
            <div class="display-1 text-muted mb-4">
                <i class="bi bi-heart"></i>
            </div>
            <h3>No tienes productos favoritos todavía</h3>
            <p class="text-muted">Explora nuestra tienda y guarda tus productos favoritos</p>
            <a href="index.php" class="btn btn-primary btn-lg mt-3">
                <i class="bi bi-search"></i> Descubrir productos
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4 justify-content-center">
            <?php foreach ($productos as $p): ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <div class="card h-100 product-card">
                        <div class="position-relative product-image-container">
                            <?php
                            // Función para verificar si una imagen existe
                            function verificar_imagen($ruta) {
                                if (filter_var($ruta, FILTER_VALIDATE_URL)) {
                                    $headers = @get_headers($ruta);
                                    return $headers && strpos($headers[0], '200') !== false;
                                }
                                return file_exists(__DIR__ . '/' . $ruta);
                            }

                            // Determinar la imagen a mostrar
                            $imagen_default = 'components/img/default-image.svg';
                            
                            if (!empty($p['imagen_principal'])) {
                                $ruta_imagen = "uploads/products/" . basename($p['imagen_principal']);
                                if (verificar_imagen($ruta_imagen)) {
                                    $imagen = $ruta_imagen;
                                } else {
                                    error_log("Imagen no encontrada: " . $ruta_imagen);
                                    $imagen = $imagen_default;
                                }
                            } else {
                                $imagen = $imagen_default;
                            }
                            ?>
                            <div class="product-image-wrapper">
                                <img 
                                    src="<?php echo htmlspecialchars($imagen); ?>" 
                                    class="product-image"
                                    alt="<?php echo htmlspecialchars($p['nombre']); ?>"
                                    onerror="this.src='<?php echo $imagen_default; ?>'"
                                >
                            </div>
                            <button class="btn btn-danger btn-floating favorite-btn"
                                    onclick="location.href='favorite_action.php?product_id=<?php echo $p['id']; ?>&action=remove'"
                                    title="Quitar de favoritos">
                                <i class="bi bi-heart-fill"></i>
                            </button>
                            <?php if ($p['stock'] > 0): ?>
                                <div class="stock-badge in-stock">
                                    <i class="bi bi-check-circle-fill"></i> Disponible
                                </div>
                            <?php else: ?>
                                <div class="stock-badge out-stock">
                                    <i class="bi bi-x-circle-fill"></i> Agotado
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="product-title"><?php echo htmlspecialchars($p['nombre']); ?></h5>
                            <div class="product-price">
                                <span class="price-tag">BOB</span>
                                <span class="price-amount"><?php echo number_format($p['precio'], 2); ?></span>
                            </div>
                            <div class="product-description">
                                <?php echo htmlspecialchars(substr($p['descripcion'] ?? '', 0, 100)) . (strlen($p['descripcion'] ?? '') > 100 ? '...' : ''); ?>
                            </div>
                            <div class="action-buttons">
                                <a href="product_view.php?id=<?php echo urlencode($p['id']); ?>" 
                                   class="btn btn-primary btn-action">
                                    <i class="bi bi-eye-fill me-2"></i>Ver detalles
                                </a>
                                <?php if ($p['stock'] > 0): ?>
                                    <a href="agregar_carrito.php?id=<?php echo urlencode($p['id']); ?>" 
                                       class="btn btn-outline-primary btn-action">
                                        <i class="bi bi-cart-plus me-2"></i>Agregar al carrito
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.product-card {
    border: none;
    box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    background: white;
    border-radius: 15px;
    overflow: hidden;
}

.product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.15);
}

.product-image-container {
    position: relative;
    overflow: hidden;
    border-bottom: 1px solid #f0f0f0;
    background: #ffffff;
}

.product-image-wrapper {
    position: relative;
    height: 200px; /* Altura fija más pequeña */
    background: #f8f9fa;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.product-image {
    max-width: 100%;
    max-height: 180px; /* Altura máxima más pequeña */
    width: auto;
    height: auto;
    object-fit: contain; /* Mantiene la proporción sin cortar */
    transition: transform 0.3s ease;
}

.product-image:hover {
    transform: scale(1.05); /* Zoom más sutil */
}

/* Contenedor de la tarjeta más compacto */
.product-card {
    max-width: 300px; /* Ancho máximo para la tarjeta */
    margin: 0 auto;
}

.favorite-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: white;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    z-index: 1;
}

.favorite-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 2px 15px rgba(0,0,0,0.2);
}

.btn-floating {
    padding: 0;
    z-index: 1;
}

.stock-badge {
    position: absolute;
    bottom: 10px;
    left: 10px;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.in-stock {
    background: rgba(40, 167, 69, 0.9);
    color: white;
}

.out-stock {
    background: rgba(220, 53, 69, 0.9);
    color: white;
}

.product-title {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 1rem;
    color: #2c3e50;
    min-height: 2.4rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.product-price {
    display: flex;
    align-items: baseline;
    gap: 5px;
    margin-bottom: 1rem;
}

.price-tag {
    font-size: 0.9rem;
    color: #6c757d;
    font-weight: 500;
}

.price-amount {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
}

.product-description {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 1rem;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.btn-action {
    padding: 0.6rem 1.2rem;
    font-weight: 500;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.action-buttons {
    margin-top: auto;
    display: grid;
    gap: 0.5rem;
}

@media (max-width: 768px) {
    .product-card {
        margin-bottom: 1rem;
    }
    
    .product-title {
        font-size: 1.1rem;
    }
    
    .price-amount {
        font-size: 1.3rem;
    }
}
</style>

<!-- Asegúrate de que estos estilos estén después del CSS de Bootstrap -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
