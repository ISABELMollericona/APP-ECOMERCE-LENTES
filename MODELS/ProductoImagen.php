<?php
namespace LENTESECOMERCE\MODELS;

class ProductoImagen extends Model
{
    protected $table = 'producto_imagenes';

    public function findByProducto($producto_id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE producto_id = :pid ORDER BY orden ASC");
        $stmt->execute([':pid' => $producto_id]);
        return $stmt->fetchAll();
    }
}

?>
