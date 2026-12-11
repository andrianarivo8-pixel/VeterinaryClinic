<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\AuthController;
use App\Utils\Authorization;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class RoleMiddleware
{
    private Engine $app;
    private AuthController $auth;
    private SimplePdo $db;
    private Session $session;
    private Authorization $authorization;

    public function __construct(
        Engine $app,
        AuthController $auth,
        SimplePdo $db,
        Session $session,
        Authorization $authorization
    ) {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
        $this->session = $session;
        $this->authorization = $authorization;
    }

    public function verifier(string $role): void
    {
        if (!$this->auth->estConnecte()) {
            $this->app->redirect('/connexion');
            exit;
        }

        $idUtilisateur = $this->session->get('auth_user_id');

        $sql = "SELECT COUNT(*)
                FROM utilisateur_role ur
                INNER JOIN roles r ON r.id_role = ur.id_role
                WHERE ur.id_utilisateur = :id
                AND LOWER(r.nom) = LOWER(:role)";

        $requete = $this->db->prepare($sql);

        $requete->execute([
            ':id' => $idUtilisateur,
            ':role' => $role
        ]);

        if ((int) $requete->fetchColumn() === 0) {
            http_response_code(403);
            $this->app->phpView()->render('erreurs/403', []);
            exit;
        }
    }

    public function verifierPermission(string $permission): void
    {
        if (!$this->auth->estConnecte()) {
            $this->app->redirect('/connexion');
            exit;
        }
        if (!$this->authorization->aPermission($permission)) {
            http_response_code(403);
            $this->app->phpView()->render('erreurs/403', []);
            exit;
        }
    }
}
