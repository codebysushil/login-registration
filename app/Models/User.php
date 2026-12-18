<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class User extends BaseModel
{
    private string $table = 'users';

    public int $id;

    public string $name;

    public string $email;

    public string $password;

    public function login(): bool
    {
        $query = 'SELECT id, name, email, password FROM '.$this->table.' WHERE email = :email';

        if ($this->db === null) {
            return false;
        }

        $stmt = $this->db->prepare($query);
        $stmt->execute([':email' => $this->email]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($row)
            && isset($row['id'], $row['name'], $row['password'])
            && is_int($row['id'])
            && is_string($row['name'])
            && is_string($row['password'])
            && password_verify($this->password, $row['password'])) {
            $this->id = $row['id'];
            $this->name = $row['name'];

            return true;
        } else {
            return false;
        }
    }
}
