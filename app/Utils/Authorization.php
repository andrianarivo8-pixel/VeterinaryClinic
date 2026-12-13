<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;
use flight\database\SimplePdo;
use PDO;

/** Provides the current user's server-side roles to controllers and views. */
class Authorization
{
    /** @var array<string,array<int,string>> */
    private const PERMISSIONS = [
        'tableau_bord.consulter' => ['GESTIONNAIRE', 'ADMINISTRATEUR'],
        'journal.consulter' => ['ADMINISTRATEUR'],
        'corbeille.consulter' => ['ADMINISTRATEUR'],
        'proprietaires.consulter' => ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'],
        'proprietaires.gerer' => ['UTILISATEUR', 'ADMINISTRATEUR'],
        'animaux.consulter' => ['UTILISATEUR', 'VETERINAIRE', 'GESTIONNAIRE', 'ADMINISTRATEUR'],
        'animaux.gerer' => ['UTILISATEUR', 'ADMINISTRATEUR'],
        'rendezvous.consulter' => ['UTILISATEUR', 'VETERINAIRE', 'GESTIONNAIRE', 'ADMINISTRATEUR'],
        'rendezvous.gerer' => ['UTILISATEUR', 'VETERINAIRE', 'ADMINISTRATEUR'],
        'historique_medical.consulter' => ['UTILISATEUR', 'VETERINAIRE', 'ADMINISTRATEUR'],
        'vaccinations.consulter' => ['VETERINAIRE'],
        'vaccinations.gerer' => ['VETERINAIRE'],
        'produits.consulter' => ['GESTIONNAIRE','ADMINISTRATEUR'],
        'produits.gerer' => ['GESTIONNAIRE', 'ADMINISTRATEUR'],
        'ventes.consulter' => ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'],
        'ventes.gerer' => ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'],
        'utilisateurs.consulter' => ['ADMINISTRATEUR'],
        'utilisateurs.gerer' => ['ADMINISTRATEUR'],
        'veterinaires.consulter' => ['UTILISATEUR', 'ADMINISTRATEUR'],
        'consultations.consulter' => ['VETERINAIRE'],
        'consultations.gerer' => ['VETERINAIRE']
    ];
    private SimplePdo $db;
    private Session $session;
    /** @var array<int,string>|null */
    private ?array $roles = null;

    public function __construct(SimplePdo $db, Session $session)
    {
        $this->db = $db;
        $this->session = $session;
    }

    public function aRole(string $role): bool
    {
        return in_array(strtoupper($role), $this->roles(), true);
    }

    public function aPermission(string $permission): bool
    {
        $rolesAutorises = self::PERMISSIONS[$permission] ?? [];
        foreach ($rolesAutorises as $role) {
            if ($this->aRole($role)) {
                return true;
            }
        }
        return false;
    }

    public function rolePrincipal(): string
    {
        foreach (['ADMINISTRATEUR', 'VETERINAIRE', 'GESTIONNAIRE', 'UTILISATEUR'] as $role) {
            if ($this->aRole($role)) {
                return $role;
            }
        }
        return '';
    }

    /** @return array<int,string> */
    private function roles(): array
    {
        if ($this->roles !== null) {
            return $this->roles;
        }
        $idUtilisateur = $this->session->get('auth_user_id');
        if (!is_int($idUtilisateur) && !is_numeric($idUtilisateur)) {
            return $this->roles = [];
        }
        $statement = $this->db->prepare(
            'SELECT UPPER(r.nom) FROM utilisateur_role ur
             INNER JOIN roles r ON r.id_role = ur.id_role
             WHERE ur.id_utilisateur = :id'
        );
        $statement->execute([':id' => (int) $idUtilisateur]);
        return $this->roles = array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }
}
