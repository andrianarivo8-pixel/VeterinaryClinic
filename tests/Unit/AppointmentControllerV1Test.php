<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AppointmentControllerV1;
use App\Model\Appointment;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response as FlightResponse;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class AppointmentControllerV1Test extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec("CREATE TABLE utilisateurs (
            id_utilisateur INTEGER PRIMARY KEY, nom TEXT, prenom TEXT
        )");
        $this->db->exec('CREATE TABLE veterinaires (id_veterinaire INTEGER PRIMARY KEY, id_utilisateur INTEGER)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, nom TEXT, archive INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE proprietaires (id_proprietaire INTEGER PRIMARY KEY, nom TEXT, prenom TEXT)');
        $this->db->exec('CREATE TABLE animal_proprio (id_animal INTEGER, id_proprietaire INTEGER)');
        $this->db->exec('CREATE TABLE rendezvous (id_rendezvous INTEGER PRIMARY KEY, id_animal INTEGER, id_veterinaire INTEGER, date_rendezvous TEXT, motif TEXT, statut TEXT)');

        $this->db->insert('utilisateurs', ['id_utilisateur' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean']);
        $this->db->insert('veterinaires', ['id_veterinaire' => 1, 'id_utilisateur' => 1]);
        $this->db->insert('animaux', ['id_animal' => 1, 'nom' => 'Rex']);
        $this->db->insert('proprietaires', ['id_proprietaire' => 1, 'nom' => 'Andria', 'prenom' => 'Mia']);
        $this->db->insert('animal_proprio', ['id_animal' => 1, 'id_proprietaire' => 1]);
        $this->db->insert('rendezvous', [
            'id_rendezvous' => 1,
            'id_animal' => 1,
            'id_veterinaire' => 1,
            'date_rendezvous' => '2026-12-20 10:00',
            'motif' => 'Contrôle',
            'statut' => 'En attente',
        ]);
    }

    public function testLaListeEstRetourneeEnJson(): void
    {
        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('json')->with(
            $this->callback(static function (array $data): bool {
                return count($data) === 1
                    && $data[0]['id'] === 1
                    && $data[0]['animal'] === 'Rex'
                    && $data[0]['statut'] === 'En attente';
            }),
            200,
            true,
            'utf-8',
            JSON_PRETTY_PRINT
        );

        (new AppointmentControllerV1($app, $this->db))->index();
    }

    public function testUnRendezVousInexistantRetourne404(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())->method('json')->with(
            ['erreur' => 'Rendez-vous introuvable.'],
            404
        );

        (new AppointmentControllerV1($app, $this->db))->show(999);
    }

    public function testCreationRetourne201EtLocation(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'id_animal' => '1',
            'id_veterinaire' => '1',
            'date_rendezvous' => '2026-12-21T11:00',
            'motif' => 'Vaccination',
            'statut' => 'En attente',
        ]);
        $response = $this->getMockBuilder(FlightResponse::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())->method('header')->with('Location', '/api/v1/rendezvous/2');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request', 'response'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('json')->with($this->isType('array'), 201, true, 'utf-8', JSON_PRETTY_PRINT);

        (new AppointmentControllerV1($app, $this->db))->create();
        self::assertSame(2, (new Appointment($this->db))->compter('', 'En attente'));
    }

    public function testModificationRetourneLeRendezVousMisAJour(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'id_animal' => '1',
            'id_veterinaire' => '1',
            'date_rendezvous' => '2026-12-22T12:00',
            'motif' => 'Contrôle annuel',
            'statut' => 'Confirmé',
        ]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('json')->with($this->callback(
            static fn (array $data): bool => $data['statut'] === 'Confirmé' && $data['motif'] === 'Contrôle annuel'
        ));

        (new AppointmentControllerV1($app, $this->db))->update(1);
    }

    public function testSuppressionAnnuleEtRetourne204(): void
    {
        $response = $this->getMockBuilder(FlightResponse::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['clearBody', 'status'])
            ->getMock();
        $response->expects($this->once())->method('clearBody')->willReturnSelf();
        $response->expects($this->once())->method('status')->with(204)->willReturnSelf();
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response'])
            ->getMock();
        $app->method('response')->willReturn($response);

        (new AppointmentControllerV1($app, $this->db))->delete(1);

        self::assertSame('Annulé', (new Appointment($this->db))->trouver(1)?->statut);
    }

    public function testCreationInvalideRetourneLeFormatDErreurV1(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'id_animal' => '999',
            'id_veterinaire' => '1',
            'date_rendezvous' => '2026-12-21T11:00',
            'motif' => '',
            'statut' => 'En attente',
        ]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('json')->with(
            ['erreur' => 'L’animal sélectionné n’existe pas.'],
            400,
            true,
            'utf-8',
            JSON_PRETTY_PRINT
        );

        (new AppointmentControllerV1($app, $this->db))->create();
    }
}
