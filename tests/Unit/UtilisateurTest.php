<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\VeterinaireController;
use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class UtilisateurTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec("CREATE TABLE utilisateurs (
            id_utilisateur INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, mail TEXT,
            statut TEXT NOT NULL DEFAULT 'ACTIF'
        )");
        $this->db->exec('CREATE TABLE roles (id_role INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE utilisateur_role (id_utilisateur INTEGER, id_role INTEGER)');
        $this->db->exec('CREATE TABLE veterinaires (id_veterinaire INTEGER PRIMARY KEY, id_utilisateur INTEGER)');
        $this->db->exec('CREATE TABLE specialites (id_specialite INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE veto_specialite (id_veterinaire INTEGER, id_specialite INTEGER)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, nom TEXT, sexe TEXT)');
        $this->db->exec('CREATE TABLE consultations (
            id_consultation INTEGER PRIMARY KEY,
            id_animal INTEGER,
            id_veterinaire INTEGER,
            date_consultation TEXT,
            symptomes TEXT,
            diagnostique TEXT,
            observations TEXT,
            prix_consultation INTEGER
        )');
        $this->db->exec('CREATE TABLE prescriptions (
            id_prescription INTEGER PRIMARY KEY,
            id_consultation INTEGER,
            medicament TEXT,
            posologie TEXT,
            duree TEXT
        )');

        $this->db->exec("INSERT INTO roles VALUES (1, 'UTILISATEUR'), (8, 'VETERINAIRE')");
        $this->db->exec("INSERT INTO utilisateurs (id_utilisateur, nom, prenom, mail) VALUES
            (10, 'Martin', 'Alice', 'alice@example.test'),
            (20, 'Rabe', 'Jean', 'jean@example.test')");
        $this->db->exec('INSERT INTO utilisateur_role VALUES (10, 8), (20, 1), (10, 1)');
        $this->db->exec('INSERT INTO veterinaires VALUES (90, 10)');
        $this->db->exec("INSERT INTO animaux VALUES (4, 'Milo', 'Male')");
        $this->db->exec("INSERT INTO consultations VALUES
            (100, 4, 90, '2026-12-01', 'Fatigue', 'Infection digestive', 'Repos', 30000)");
        $this->db->exec("INSERT INTO prescriptions VALUES
            (1, 100, 'Médicament A', '1 comprimé par jour', '5 jours'),
            (2, 100, 'Médicament B', '1 dose', '3 jours')");
    }

    public function testVetsAreFilteredByRoleNameAndConsultationsUseVeterinarianUserId(): void
    {
        $model = new Utilisateur($this->db);

        self::assertSame(1, $model->compter());
        self::assertCount(1, $model->veterinaires(1, 'Alice', 'nom', 'ASC', 10));
        $veterinaire = $model->trouver(10);
        self::assertNotNull($veterinaire);
        self::assertSame('Alice', $veterinaire->prenom);
        self::assertNull($veterinaire->specialite);
        self::assertNull($model->trouver(20));

        $consultations = $model->consultations(10);
        self::assertCount(1, $consultations);
        self::assertSame(100, $consultations[0]['id_consultation']);
        self::assertSame('Milo', $consultations[0]['nom_animal']);
        self::assertSame('Infection digestive', $consultations[0]['diagnostique']);
        self::assertCount(2, $consultations[0]['prescriptions']);
        self::assertSame([], $model->consultations(20));
    }

    public function testControllerPassesConsultationDetailsToVeterinarianView(): void
    {
        $request = new Request();
        $request->query = new Collection(['q' => 'Alice', 'tri' => 'nom']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'notFound'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('render')->with(
            'veterinaires/detail',
            self::callback(static function (array $data): bool {
                self::assertSame('Alice', $data['utilisateur']->prenom);
                self::assertSame(100, $data['consultations'][0]['id_consultation']);
                self::assertCount(2, $data['consultations'][0]['prescriptions']);
                self::assertSame('veterinaires?q=Alice', $data['fil_ariane'][1]['url']);
                return true;
            })
        );

        (new VeterinaireController($app, $this->db))->afficher(10);
    }
}
