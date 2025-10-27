<?php
namespace LENTESECOMERCE\MODELS;

class Pedido extends Model
{
    protected $table = 'pedidos';

    public function findByCodigo($codigo)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE codigo_pedido = :codigo LIMIT 1");
        $stmt->execute([':codigo' => $codigo]);
        return $stmt->fetch();
    }

    public function findByUsuario($usuario_id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE usuario_id = :uid ORDER BY creado DESC");
        $stmt->execute([':uid' => $usuario_id]);
        return $stmt->fetchAll();
    }
}

?>
