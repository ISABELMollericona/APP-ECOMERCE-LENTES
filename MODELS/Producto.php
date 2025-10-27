<?php
namespace LENTESECOMERCE\MODELS;
require_once __DIR__ . '/Model.php';

class Producto extends Model
{
    protected $table = 'productos';

    public function findBySlug($slug)
    {
        $stmt = $this->pdo->prepare("SELECT p.*, c.nombre as categoria_nombre FROM `{$this->table}` p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.slug = :slug LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        return $stmt->fetch();
    }

    public function findByCategoria($categoria_id, $limit = 20, $offset = 0)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE categoria_id = :cid AND activo = 1 LIMIT :offset, :limit");
        $stmt->bindValue(':cid', (int)$categoria_id, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findByIds(array $ids)
    {
        if (empty($ids)) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT * FROM `{$this->table}` WHERE id IN ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($ids));
        return $stmt->fetchAll();
    }

    /**
     * Filtrar productos por varios campos: q (texto), categoria_id, color_id, precio_min, precio_max
     * Devuelve array de productos.
     */
    public function filter(array $filters = [], $limit = 20, $offset = 0)
    {
        $where = ['activo = 1'];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = "(nombre LIKE :q OR descripcion LIKE :q)";
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['categoria_id'])) {
            $where[] = "categoria_id = :categoria_id";
            $params[':categoria_id'] = (int)$filters['categoria_id'];
        }
        if (!empty($filters['color_id'])) {
            // allow color_id to be array (multiple colors) or single id
            if (is_array($filters['color_id'])) {
                $placeholders = [];
                foreach ($filters['color_id'] as $i => $cid) {
                    $k = ':color_' . $i;
                    $placeholders[] = $k;
                    $params[$k] = (int)$cid;
                }
                if (!empty($placeholders)) {
                    $where[] = "color_id IN (" . implode(',', $placeholders) . ")";
                }
            } else {
                $where[] = "color_id = :color_id";
                $params[':color_id'] = (int)$filters['color_id'];
            }
        }
        if (isset($filters['precio_min']) && $filters['precio_min'] !== '') {
            $where[] = "precio >= :precio_min";
            $params[':precio_min'] = (float)$filters['precio_min'];
        }
        if (isset($filters['precio_max']) && $filters['precio_max'] !== '') {
            $where[] = "precio <= :precio_max";
            $params[':precio_max'] = (float)$filters['precio_max'];
        }

        $sql = "SELECT * FROM `{$this->table}`";
        if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " LIMIT :offset, :limit";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':offset', (int)$offset, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

?>
