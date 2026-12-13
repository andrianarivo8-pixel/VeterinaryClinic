<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class ProfileControllerTest extends TestCase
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
        $this->db->exec('CREATE TABLE utilisateurs (id_utilisateur INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, mail TEXT UNIQUE, mdp TEXT, telephone TEXT)');
        $this->db->exec('CREATE TABLE roles (id_role INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE utilisateur_role (id_utilisateur INTEGER, id_role INTEGER)');
        $this->db->exec('CREATE TABLE veterinaires (id_veterinaire INTEGER PRIMARY KEY, id_utilisateur INTEGER)');
        $this->db->exec('CREATE TABLE specialites (id_specialite INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE veto_specialite (id_veterinaire INTEGER, id_specialite INTEGER)');
        $this->db->exec('CREATE TABLE historique (
            id_historique INTEGER PRIMARY KEY AUTOINCREMENT, id_utilisateur INTEGER,
            action TEXT NOT NULL, table_concernee TEXT NOT NULL, id_element INTEGER,
            description TEXT, date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        $this->db->insert('utilisateurs', [
            'id_utilisateur' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean', 'mail' => 'jean@example.mg',
            'mdp' => password_hash('ancienpass', PASSWORD_DEFAULT), 'telephone' => '0340000000',
        ]);
        $this->session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $this->session->set('auth_user_id', 1);
        $this->session->set('auth_csrf_token', 'csrf-test');
        $this->config = new Config(['session' => ['lifetime' => 1800]]);
    }

    public function testModificationProfilNeModifiePasLeRole(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'csrf-test', 'nom' => 'Rabe', 'prenom' => 'Jean',
            'mail' => 'jean@example.mg', 'telephone' => '0331111111', 'role' => 'ADMINISTRATEUR',
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['request', 'redirect'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/profil');

        (new ProfileController($app, $this->db, $this->session, $this->config))->mettreAJour();

        $row = $this->db->runQuery('SELECT nom, telephone FROM utilisateurs WHERE id_utilisateur=1')->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($row);
        self::assertSame('Rabe', $row['nom']);
        self::assertSame('0331111111', $row['telephone']);
    }

    public function testVeterinairePeutMettreAJourSesSpecialitesDepuisSonProfil(): void
    {
        $this->db->exec("INSERT INTO roles VALUES (1, 'VETERINAIRE')");
        $this->db->exec('INSERT INTO utilisateur_role VALUES (1, 1)');
        $this->db->exec('INSERT INTO veterinaires VALUES (10, 1)');
        $this->db->exec("INSERT INTO specialites VALUES (1, 'Chirurgie'), (2, 'Dermatologie')");
        $this->db->exec('INSERT INTO veto_specialite VALUES (10, 1)');

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'csrf-test',
            'nom' => 'Rakoto',
            'prenom' => 'Jean',
            'mail' => 'jean@example.mg',
            'telephone' => '0340000000',
            'specialites' => ['2'],
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['request', 'redirect'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/profil');

        (new ProfileController($app, $this->db, $this->session, $this->config))->mettreAJour();

        self::assertSame(
            [2],
            array_map('intval', $this->db->runQuery('SELECT id_specialite FROM veto_specialite WHERE id_veterinaire=10')->fetchAll(PDO::FETCH_COLUMN))
        );
    }

    public function testVeterinaireNePeutPasEnregistrerUneSpecialiteInexistante(): void
    {
        $this->db->exec("INSERT INTO roles VALUES (1, 'VETERINAIRE')");
        $this->db->exec('INSERT INTO utilisateur_role VALUES (1, 1)');
        $this->db->exec('INSERT INTO veterinaires VALUES (10, 1)');
        $this->db->exec("INSERT INTO specialites VALUES (1, 'Chirurgie')");
        $this->db->exec('INSERT INTO veto_specialite VALUES (10, 1)');

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'csrf-test',
            'nom' => 'Rakoto',
            'prenom' => 'Jean',
            'mail' => 'jean@example.mg',
            'telephone' => '0340000000',
            'specialites' => ['999'],
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['request', 'render'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'profil/edit',
            $this->callback(static fn (array $data): bool => isset($data['erreurs']['specialites']))
        );

        (new ProfileController($app, $this->db, $this->session, $this->config))->mettreAJour();

        self::assertSame(1, (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM veto_specialite WHERE id_veterinaire=10 AND id_specialite=1'
        ));
    }

    public function testAncienMotDePasseEstObligatoire(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'csrf-test', 'ancien_mdp' => 'mauvais', 'nouveau_mdp' => 'nouveaupass', 'confirmation' => 'nouveaupass',
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['request', 'render'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with('profil/change_password', $this->callback(
            static fn (array $data): bool => isset($data['erreurs']['ancien_mdp'])
        ));

        (new ProfileController($app, $this->db, $this->session, $this->config))->changerMotDePasse();
    }
}
