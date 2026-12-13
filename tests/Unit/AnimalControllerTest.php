<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AnimalController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class AnimalControllerTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE proprietaires (id_proprietaire INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, telephone TEXT, archive INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE especes (id_espece INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE races (id_race INTEGER PRIMARY KEY, id_espece INTEGER, nom TEXT)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, naissance TEXT, id_race INTEGER, sexe TEXT, archive INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE animal_proprio (id_animal_proprio INTEGER PRIMARY KEY AUTOINCREMENT, id_animal INTEGER, id_proprietaire INTEGER)');
        $this->db->insert('proprietaires', ['id_proprietaire' => 1, 'nom' => 'Randria', 'prenom' => 'Nadia']);
        $this->db->insert('especes', ['id_espece' => 1, 'nom' => 'Chien']);
        $this->db->insert('races', ['id_race' => 1, 'id_espece' => 1, 'nom' => 'Labrador']);
    }

    public function testLaListeRendLaVueAnimaux(): void
    {
        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with('animaux/liste', $this->isType('array'));

        (new AnimalController($app, $this->db, new Session(['test_mode' => true, 'auto_commit' => false])))->lister();
    }

    public function testLaCreationSansProprietaireRendLesErreurs(): void
    {
        $request = new Request();
        $request->data = new Collection(['nom' => 'Rex', 'naissance' => '', 'id_race' => '', 'sexe' => '']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with('animaux/formulaire', $this->callback(
            static fn (array $data): bool => isset($data['erreurs']['proprietaires'])
        ));

        (new AnimalController($app, $this->db, new Session(['test_mode' => true, 'auto_commit' => false])))->enregistrer();
    }
}
