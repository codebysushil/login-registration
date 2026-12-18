<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;

class AuthController extends BaseController
{
    public function index(): mixed
    {
        return view('auth/login');
    }

    public function login(): void
    {
        $user = new User;

        $user->email = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
        $user->password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if ($user->login()) {
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->name;
            redirect('/');
        }

        echo 'Unable to Login';
    }

    public function register(): mixed
    {
        return view('auth/register');
    }

    public function store(): void
    {
        $user = new User;
    }
}
