<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\AuthController;
use flight\Engine;

class AuthMiddleware
{
    private Engine $app;
    private AuthController $auth;

    public function __construct(Engine $app, AuthController $auth)
    {
        $this->app = $app;
        $this->auth = $auth;
    }

    public function before(array $params): void
    {
        if (!$this->auth->estConnecte()) {
            $this->app->redirect('/connexion');
            exit;
        }
    }
}
