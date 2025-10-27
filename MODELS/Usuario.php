<?php
namespace LENTESECOMERCE\MODELS;

class Usuario extends Model
{
    protected $table = 'usuarios';

    public function findByEmail($email)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }
}

?>
