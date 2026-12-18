<?php

declare(strict_types=1);

namespace App\Middleware;

class Auth implements Middleware
{
    public function __construct() {}

    public function handle(): void
    {
        if (! isset($_SESSION['user_id'])) {
            redirect('login');
        }
    }
}
