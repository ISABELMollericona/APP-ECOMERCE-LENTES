<?php
namespace LENTESECOMERCE\MODELS;

class Categoria extends Model
{
    protected $table = 'categorias';

    public function findBySlug($slug)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE slug = :slug LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        return $stmt->fetch();
    }
}

?>
