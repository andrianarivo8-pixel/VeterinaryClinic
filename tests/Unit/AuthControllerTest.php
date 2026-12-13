<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Config;
use App\Utils\FlashMessages;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class AuthControllerTest extends TestCase
{
    private SimplePdo $db;
    private Session $session;
    private Config $config;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec("CREATE TABLE utilisateurs (
            id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL, prenom TEXT NOT NULL, mail TEXT UNIQUE NOT NULL,
            mdp TEXT NOT NULL, statut TEXT NOT NULL DEFAULT 'ACTIF'
        )");
        $this->db->exec('CREATE TABLE roles (id_role INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT UNIQUE NOT NULL)');
        $this->db->exec('CREATE TABLE utilisateur_role (id_utilisateur INTEGER NOT NULL, id_role INTEGER NOT NULL, PRIMARY KEY (id_utilisateur, id_role))');
        $this->db->exec('CREATE TABLE historique (
            id_historique INTEGER PRIMARY KEY AUTOINCREMENT, id_utilisateur INTEGER,
            action TEXT NOT NULL, table_concernee TEXT NOT NULL, id_element INTEGER,
            description TEXT, date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        $this->db->insert('roles', ['id_role' => 1, 'nom' => 'UTILISATEUR']);
        $this->db->insert('roles', ['id_role' => 2, 'nom' => 'VETERINAIRE']);
        $this->session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $this->config = new Config(['app' => ['base_url' => '/'], 'session' => ['lifetime' => 1800, 'login_max_attempts' => 2]]);
    }

    public function testInscriptionCreeUnCompteEnAttenteSansRoleEtAvecMotDePasseHache(): void
    {
        $app = $this->appWithData([
            'nom' => 'Rabe', 'prenom' => 'Marie', 'mail' => 'marie@example.mg',
            'mdp' => 'motdepasse', 'confirmation' => 'motdepasse', 'csrf_token' => '',
        ]);
        $flashMessages = new FlashMessages($this->session);
        $controller = new AuthController($app, $this->db, $this->session, $this->config, $flashMessages);
        $token = $controller->csrfToken();
        $this->setRequestData($app, [
            'nom' => 'Rabe', 'prenom' => 'Marie', 'mail' => 'marie@example.mg',
            'mdp' => 'motdepasse', 'confirmation' => 'motdepasse', 'csrf_token' => $token,
        ]);
        $app->expects($this->once())->method('redirect')->with('/connexion');
        $app->expects($this->once())->method('render')->with(
            'auth/connexion',
            $this->callback(static function (array $data): bool {
                self::assertSame(
                    [[
                        'type' => 'success',
                        'message' => 'Votre compte a été créé. Un administrateur doit lui attribuer un rôle et l’activer avant votre première connexion.',
                    ]],
                    $data['flash_messages']
                );
                return true;
            })
        );

        $controller->inscrire();
        $controller->formulaireConnexion();

        $user = $this->db->fetchRow('SELECT * FROM utilisateurs WHERE mail = ?', ['marie@example.mg']);
        self::assertNotNull($user);
        $userData = $user->getData();
        self::assertTrue(password_verify('motdepasse', (string) $userData['mdp']));
        self::assertNotSame('motdepasse', $userData['mdp']);
        self::assertSame('EN_ATTENTE', $userData['statut']);
        $role = $this->db->fetchRow('SELECT id_role FROM utilisateur_role WHERE id_utilisateur = ?', [(int) $userData['id_utilisateur']]);
        self::assertNull($role);
        self::assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM historique WHERE action = ?', ['INSCRIPTION']));
    }

    public function testAccueilRedirigeUnVisiteurVersConnexion(): void
    {
        $app = $this->appWithData([]);
        $app->expects($this->once())->method('redirect')->with('/connexion');

        (new AuthController($app, $this->db, $this->session, $this->config, new FlashMessages($this->session)))->accueil();
    }

    public function testAccueilRedirigeUnVeterinaireVersLesConsultations(): void
    {
        $this->db->insert('utilisateurs', [
            'id_utilisateur' => 7,
            'nom' => 'Rabe',
            'prenom' => 'Jean',
            'mail' => 'jean@example.mg',
            'mdp' => password_hash('motdepasse', PASSWORD_DEFAULT),
            'statut' => 'ACTIF',
        ]);
        $this->db->insert('utilisateur_role', ['id_utilisateur' => 7, 'id_role' => 2]);
        $this->session->set('auth_user_id', 7);
        $this->session->set('auth_expires_at', time() + 1800);
        $app = $this->appWithData([]);
        $app->expects($this->once())->method('redirect')->with('/consultations');

        (new AuthController($app, $this->db, $this->session, $this->config, new FlashMessages($this->session)))->accueil();
    }

    public function testConnexionRegeneratesSessionAndExpire(): void
    {
        $this->db->insert('utilisateurs', [
            'nom' => 'Rabe', 'prenom' => 'Marie', 'mail' => 'marie@example.mg',
            'mdp' => password_hash('motdepasse', PASSWORD_DEFAULT),
        ]);
        $this->db->insert('utilisateur_role', ['id_utilisateur' => 1, 'id_role' => 1]);
        $app = $this->appWithData([]);
        $controller = new AuthController($app, $this->db, $this->session, $this->config, new FlashMessages($this->session));
        $token = $controller->csrfToken();
        $this->setRequestData($app, ['mail' => 'marie@example.mg', 'mdp' => 'motdepasse', 'csrf_token' => $token]);
        $app->expects($this->once())->method('redirect')->with('/proprietaires');

        $controller->connecter();

        self::assertTrue($controller->estConnecte());
        $this->session->set('auth_expires_at', time() - 1);
        self::assertFalse($controller->estConnecte());
    }

    public function testConnexionRedirigeUnVeterinaireVersLesConsultations(): void
    {
        $this->db->insert('utilisateurs', [
            'nom' => 'Rabe', 'prenom' => 'Jean', 'mail' => 'jean@example.mg',
            'mdp' => password_hash('motdepasse', PASSWORD_DEFAULT),
        ]);
        $this->db->insert('utilisateur_role', ['id_utilisateur' => 1, 'id_role' => 2]);
        $app = $this->appWithData([]);
        $controller = new AuthController($app, $this->db, $this->session, $this->config, new FlashMessages($this->session));
        $this->setRequestData($app, [
            'mail' => 'jean@example.mg',
            'mdp' => 'motdepasse',
            'csrf_token' => $controller->csrfToken(),
        ]);
        $app->expects($this->once())->method('redirect')->with('/consultations');

        $controller->connecter();
    }

    public function testDeuxEchecsBloqueLaTroisiemeTentative(): void
    {
        $app = $this->appWithData([]);
        $controller = new AuthController($app, $this->db, $this->session, $this->config, new FlashMessages($this->session));
        $token = $controller->csrfToken();
        $this->setRequestData($app, ['mail' => 'inconnu@example.mg', 'mdp' => 'incorrect', 'csrf_token' => $token]);
        $app->expects($this->exactly(3))->method('render')->with('auth/connexion', $this->isType('array'));

        $controller->connecter();
        $controller->connecter();
        $controller->connecter();
    }

    public function testCompteSansRoleNePeutPasSeConnecter(): void
    {
        $this->db->insert('utilisateurs', [
            'nom' => 'Rabe',
            'prenom' => 'Marie',
            'mail' => 'marie@example.mg',
            'mdp' => password_hash('motdepasse', PASSWORD_DEFAULT),
            'statut' => 'EN_ATTENTE',
        ]);
        $app = $this->appWithData([]);
        $controller = new AuthController($app, $this->db, $this->session, $this->config, new FlashMessages($this->session));
        $this->setRequestData($app, [
            'mail' => 'marie@example.mg',
            'mdp' => 'motdepasse',
            'csrf_token' => $controller->csrfToken(),
        ]);
        $app->expects($this->once())->method('render')->with(
            'auth/connexion',
            $this->callback(static function (array $data): bool {
                self::assertStringContainsString('attend l’attribution d’un rôle', $data['erreurs']['general']);
                return true;
            })
        );

        $controller->connecter();
        self::assertNull($this->session->get('auth_user_id'));
    }

    /**
     * @param array<string,string> $data
     * @return Engine&MockObject
     */
    private function appWithData(array $data): Engine
    {
        $request = new Request();
        $request->data = new Collection($data);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'redirect', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    /** @param array<string,string> $data */
    private function setRequestData(Engine $app, array $data): void
    {
        $request = $app->request();
        $request->data = new Collection($data);
    }
}
