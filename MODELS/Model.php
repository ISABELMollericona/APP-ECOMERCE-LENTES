<?php
namespace LENTESECOMERCE\MODELS;

abstract class Model
{
    protected $db;
    protected $pdo;
    protected $table;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->pdo = $this->db->getConnection();
    }

    public function findAll($limit = 100, $offset = 0)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` LIMIT :offset, :limit");
        $stmt->bindValue(':offset', (int)$offset, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function delete($id)
    {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    // Basic insert using associative array
    public function insert(array $data)
    {
        $fields = array_keys($data);
        $placeholders = array_map(function($f){ return ':' . $f; }, $fields);
        $sql = "INSERT INTO `{$this->table}` (`" . implode('`,`', $fields) . "`) VALUES (" . implode(',', $placeholders) . ")";
        $stmt = $this->pdo->prepare($sql);
        $params = [];
        foreach ($data as $k => $v) {
            $params[':' . $k] = $v;
        }
        $res = $stmt->execute($params);
        if ($res) return $this->pdo->lastInsertId();
        return false;
    }

    public function update($id, array $data)
    {
        $sets = [];
        $params = [':id' => $id];
        foreach ($data as $k => $v) {
            $sets[] = "`$k` = :$k";
            $params[':' . $k] = $v;
        }
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $sets) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
}

?>
