<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\UtilisateurController;
use App\Utils\FlashMessages;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class UtilisateurControllerTest extends TestCase
{
    private SimplePdo $db;
    private Session $session;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec("CREATE TABLE utilisateurs (
            id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL, prenom TEXT NOT NULL, mail TEXT NOT NULL UNIQUE,
            mdp TEXT NOT NULL, telephone TEXT, statut TEXT NOT NULL DEFAULT 'ACTIF'
        )");
        $this->db->exec('CREATE TABLE roles (id_role INTEGER PRIMARY KEY, nom TEXT NOT NULL UNIQUE)');
        $this->db->exec('CREATE TABLE utilisateur_role (
            id_utilisateur INTEGER NOT NULL, id_role INTEGER NOT NULL,
            PRIMARY KEY (id_utilisateur, id_role)
        )');
        $this->db->exec('CREATE TABLE veterinaires (
            id_veterinaire INTEGER PRIMARY KEY AUTOINCREMENT,
            id_utilisateur INTEGER NOT NULL UNIQUE
        )');
        $this->db->exec('CREATE TABLE historique (
            id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
            id_utilisateur INTEGER,
            action TEXT NOT NULL,
            table_concernee TEXT NOT NULL,
            id_element INTEGER,
            description TEXT,
            date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        $this->db->exec("INSERT INTO roles (id_role, nom) VALUES
            (1, 'UTILISATEUR'), (2, 'VETERINAIRE'), (3, 'GESTIONNAIRE'), (4, 'ADMINISTRATEUR')");
        $this->db->insert('utilisateurs', [
            'id_utilisateur' => 1,
            'nom' => 'Admin',
            'prenom' => 'Aline',
            'mail' => 'admin@example.test',
            'mdp' => password_hash('adminpass', PASSWORD_DEFAULT),
            'statut' => 'ACTIF',
        ]);
        $this->db->insert('utilisateur_role', ['id_utilisateur' => 1, 'id_role' => 4]);
        $this->session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $this->session->set('auth_user_id', 1);
        $this->session->set('auth_csrf_token', 'csrf-test');
    }

    public function testAdministrateurCreeUnVeterinaireAvecMotDePasseHache(): void
    {
        $app = $this->appWithData([
            'nom' => 'Rabe',
            'prenom' => 'Miora',
            'mail' => 'miora@example.test',
            'telephone' => '',
            'mdp' => 'secretpass',
            'confirmation' => 'secretpass',
            'statut' => 'ACTIF',
            'roles' => ['2'],
            'csrf_token' => 'csrf-test',
        ]);
        $app->expects(self::once())->method('redirect')->with('/utilisateurs/2');

        $this->controller($app)->enregistrer();

        $utilisateur = $this->db->fetchRow('SELECT * FROM utilisateurs WHERE id_utilisateur = 2');
        self::assertNotNull($utilisateur);
        $data = $utilisateur->getData();
        self::assertSame('ACTIF', $data['statut']);
        self::assertTrue(password_verify('secretpass', (string) $data['mdp']));
        self::assertNotSame('secretpass', $data['mdp']);
        self::assertSame(2, (int) $this->db->fetchField(
            'SELECT id_role FROM utilisateur_role WHERE id_utilisateur = 2'
        ));
        self::assertSame(1, (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM veterinaires WHERE id_utilisateur = 2'
        ));
        self::assertSame(1, (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM historique WHERE action = ? AND id_element = ?',
            ['CREATION', 2]
        ));
    }

    public function testAdministrateurAttribueUnRoleAUnCompteEnAttente(): void
    {
        $this->db->insert('utilisateurs', [
            'id_utilisateur' => 2,
            'nom' => 'Andria',
            'prenom' => 'Lova',
            'mail' => 'lova@example.test',
            'mdp' => password_hash('secretpass', PASSWORD_DEFAULT),
            'statut' => 'EN_ATTENTE',
        ]);
        $app = $this->appWithData([
            'nom' => 'Andria',
            'prenom' => 'Lova',
            'mail' => 'lova@example.test',
            'telephone' => '',
            'mdp' => '',
            'confirmation' => '',
            'statut' => 'ACTIF',
            'roles' => ['1'],
            'csrf_token' => 'csrf-test',
        ]);
        $app->expects(self::once())->method('redirect')->with('/utilisateurs/2');

        $this->controller($app)->mettreAJour(2);

        self::assertSame('ACTIF', $this->db->fetchField(
            'SELECT statut FROM utilisateurs WHERE id_utilisateur = 2'
        ));
        self::assertSame(1, (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM utilisateur_role WHERE id_utilisateur = 2 AND id_role = 1'
        ));
        self::assertSame(1, (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM historique WHERE action = ? AND id_element = ?',
            ['MODIFICATION', 2]
        ));
    }

    public function testDernierAdministrateurActifNePeutPasEtreDesactive(): void
    {
        $app = $this->appWithData([
            'nom' => 'Admin',
            'prenom' => 'Aline',
            'mail' => 'admin@example.test',
            'telephone' => '',
            'mdp' => '',
            'confirmation' => '',
            'statut' => 'SUSPENDU',
            'roles' => [],
            'csrf_token' => 'csrf-test',
        ]);
        $app->expects(self::once())->method('render')->with(
            'utilisateurs/formulaire',
            self::callback(static function (array $data): bool {
                self::assertStringContainsString('dernier compte administrateur', $data['erreurs']['general']);
                return true;
            })
        );

        $this->controller($app)->mettreAJour(1);

        self::assertSame('ACTIF', $this->db->fetchField(
            'SELECT statut FROM utilisateurs WHERE id_utilisateur = 1'
        ));
        self::assertSame(1, (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM utilisateur_role WHERE id_utilisateur = 1 AND id_role = 4'
        ));
    }

    public function testCreationRefuseUnJetonCsrfInvalide(): void
    {
        $app = $this->appWithData([
            'nom' => 'Rabe',
            'prenom' => 'Miora',
            'mail' => 'miora@example.test',
            'telephone' => '',
            'mdp' => 'secretpass',
            'confirmation' => 'secretpass',
            'statut' => 'ACTIF',
            'roles' => ['1'],
            'csrf_token' => 'jeton-invalide',
        ]);
        $app->expects(self::once())->method('render')->with(
            'utilisateurs/formulaire',
            self::callback(static function (array $data): bool {
                self::assertArrayHasKey('general', $data['erreurs']);
                return true;
            })
        );

        $this->controller($app)->enregistrer();

        self::assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM utilisateurs'));
    }

    /**
     * @param array<string,mixed> $data
     * @return Engine&MockObject
     */
    private function appWithData(array $data): Engine
    {
        $request = new Request();
        $request->data = new Collection($data);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'notFound'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    private function controller(Engine $app): UtilisateurController
    {
        return new UtilisateurController($app, $this->db, new FlashMessages($this->session), $this->session);
    }
}
