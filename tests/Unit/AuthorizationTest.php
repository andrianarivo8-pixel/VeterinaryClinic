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
        $db->insert('utilisateur_role', ['id_utilisateur' => 7, 'id_role' => 1]);
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('auth_user_id', 7);

        $authorization = new Authorization($db, $session);

        self::assertTrue($authorization->aRole('veterinaire'));
        self::assertFalse($authorization->aRole('GESTIONNAIRE'));
        self::assertSame('VETERINAIRE', $authorization->rolePrincipal());
    }
}
