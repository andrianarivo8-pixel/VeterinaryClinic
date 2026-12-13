<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\VaccinationController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class VaccinationControllerTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec("CREATE TABLE utilisateurs (
            id_utilisateur INTEGER PRIMARY KEY, nom TEXT, prenom TEXT,
            statut TEXT NOT NULL DEFAULT 'ACTIF'
        )");
        $this->db->exec('CREATE TABLE veterinaires (id_veterinaire INTEGER PRIMARY KEY, id_utilisateur INTEGER)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, nom TEXT, archive INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE vaccins (id_vaccin INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE vaccinations (id_vaccination INTEGER PRIMARY KEY AUTOINCREMENT, id_animal INTEGER, id_vaccin INTEGER, id_veterinaire INTEGER, date_vaccination TEXT, date_rappel TEXT, observations TEXT)');
    }

    public function testDateDeRappelAvantVaccinationEstRefusee(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'id_animal' => '1', 'id_vaccin' => '1', 'id_veterinaire' => '1',
            'date_vaccination' => '2026-12-12', 'date_rappel' => '2026-12-11', 'observations' => '',
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with('vaccinations/formulaire', $this->callback(
            static fn (array $data): bool => isset($data['erreurs']['date_rappel'])
        ));

        (new VaccinationController($app, $this->db, new Session(['test_mode' => true, 'auto_commit' => false])))->enregistrer();
    }
}
