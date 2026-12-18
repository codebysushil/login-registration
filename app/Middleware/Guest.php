<?php

declare(strict_types=1);

namespace App\Middleware;

class Guest implements Middleware
{
    public function handle(): void
    {
        if (isset($_SESSION['user_id'])) {
            redirect('dashboard');
        }
    }
}
