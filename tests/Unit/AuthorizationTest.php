<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Authorization;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class AuthorizationTest extends TestCase
{
    public function testRoleCourantEtAccesSontDeterminesDepuisLaSession(): void
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('CREATE TABLE roles (id_role INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec('CREATE TABLE utilisateur_role (id_utilisateur INTEGER, id_role INTEGER)');
        $db->insert('roles', ['id_role' => 1, 'nom' => 'VETERINAIRE']);
        $db->insert('roles', ['id_role' => 2, 'nom' => 'ADMINISTRATEUR']);
        $db->insert('roles', ['id_role' => 3, 'nom' => 'UTILISATEUR']);
        $db->insert('roles', ['id_role' => 4, 'nom' => 'GESTIONNAIRE']);
        $db->insert('utilisateur_role', ['id_utilisateur' => 7, 'id_role' => 1]);
        $db->insert('utilisateur_role', ['id_utilisateur' => 8, 'id_role' => 2]);
        $db->insert('utilisateur_role', ['id_utilisateur' => 9, 'id_role' => 3]);
        $db->insert('utilisateur_role', ['id_utilisateur' => 10, 'id_role' => 4]);
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('auth_user_id', 7);

        $authorization = new Authorization($db, $session);

        self::assertTrue($authorization->aRole('veterinaire'));
        self::assertFalse($authorization->aRole('GESTIONNAIRE'));
        self::assertSame('VETERINAIRE', $authorization->rolePrincipal());
        self::assertTrue($authorization->aPermission('consultations.consulter'));
        self::assertTrue($authorization->aPermission('consultations.gerer'));

        $session->set('auth_user_id', 8);
        $administrateur = new Authorization($db, $session);
        self::assertFalse($administrateur->aPermission('consultations.consulter'));
        self::assertFalse($administrateur->aPermission('consultations.gerer'));
        self::assertTrue($administrateur->aPermission('tableau_bord.consulter'));
        self::assertTrue($administrateur->aPermission('utilisateurs.consulter'));
        self::assertTrue($administrateur->aPermission('utilisateurs.gerer'));

        $session->set('auth_user_id', 9);
        $utilisateur = new Authorization($db, $session);
        self::assertFalse($utilisateur->aPermission('consultations.consulter'));
        self::assertTrue($utilisateur->aPermission('ventes.consulter'));
        self::assertTrue($utilisateur->aPermission('ventes.gerer'));

        $session->set('auth_user_id', 10);
        $gestionnaire = new Authorization($db, $session);
        self::assertTrue($gestionnaire->aPermission('ventes.consulter'));
        self::assertTrue($gestionnaire->aPermission('ventes.gerer'));
        self::assertFalse($gestionnaire->aPermission('consultations.consulter'));
        self::assertTrue($gestionnaire->aPermission('tableau_bord.consulter'));
        self::assertFalse($gestionnaire->aPermission('utilisateurs.consulter'));
        self::assertFalse($gestionnaire->aPermission('utilisateurs.gerer'));
        self::assertTrue($gestionnaire->aPermission('proprietaires.consulter'));
        self::assertTrue($gestionnaire->aPermission('animaux.consulter'));
        self::assertTrue($gestionnaire->aPermission('rendezvous.consulter'));
        self::assertFalse($gestionnaire->aPermission('proprietaires.gerer'));
        self::assertFalse($gestionnaire->aPermission('animaux.gerer'));
        self::assertFalse($gestionnaire->aPermission('rendezvous.gerer'));
    }
}
