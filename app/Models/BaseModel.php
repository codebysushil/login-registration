<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Config\EnvLoader;
use PDO;

class BaseModel extends Database
{
    protected ?PDO $db = null;

    public function __construct(?EnvLoader $env = null)
    {
        parent::__construct($env);
        $this->db = $this->connection();
    }
}
