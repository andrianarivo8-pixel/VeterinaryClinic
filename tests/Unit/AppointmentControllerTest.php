<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AppointmentController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class AppointmentControllerTest extends TestCase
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
        $this->db->exec('CREATE TABLE rendezvous (id_rendezvous INTEGER PRIMARY KEY AUTOINCREMENT, id_animal INTEGER, id_veterinaire INTEGER, date_rendezvous TEXT, motif TEXT, statut TEXT)');
        $this->db->insert('utilisateurs', ['id_utilisateur' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean']);
        $this->db->insert('veterinaires', ['id_veterinaire' => 1, 'id_utilisateur' => 1]);
        $this->db->insert('animaux', ['id_animal' => 1, 'nom' => 'Rex']);
    }

    public function testUnRendezVousSansAnimalEstRefuse(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'id_animal' => '', 'id_veterinaire' => '1', 'date_rendezvous' => '2026-12-12T10:00',
            'motif' => '', 'statut' => 'En attente',
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with('rendezvous/formulaire', $this->callback(
            static fn (array $data): bool => isset($data['erreurs']['id_animal'])
        ));

        (new AppointmentController($app, $this->db, new Session(['test_mode' => true, 'auto_commit' => false])))->enregistrer();
    }
}
