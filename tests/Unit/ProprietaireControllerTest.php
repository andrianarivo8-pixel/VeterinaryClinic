<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProprietaireController;
use App\Utils\FlashMessages;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class ProprietaireControllerTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE proprietaires (id_proprietaire INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, telephone TEXT, adresse TEXT, mail TEXT, archive INTEGER NOT NULL DEFAULT 0)');
        $this->db->exec('CREATE TABLE especes (id_espece INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE races (id_race INTEGER PRIMARY KEY, id_espece INTEGER, nom TEXT)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, nom TEXT, naissance TEXT, id_race INTEGER, sexe TEXT)');
        $this->db->exec('CREATE TABLE animal_proprio (id_animal INTEGER, id_proprietaire INTEGER)');
        $this->db->insert('proprietaires', ['nom' => 'Randria', 'prenom' => 'Nadia', 'telephone' => '0341234567', 'adresse' => 'Antananarivo', 'mail' => 'nadia@example.mg']);
    }

    public function testListerRendVuePHP(): void
    {
        $request = new Request();
        $request->query = new Collection(['page' => '1']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $flashMessages = new FlashMessages(new Session(['test_mode' => true, 'auto_commit' => false]));
        $flashMessages->success('Propriétaire ajouté avec succès !');
        $app->expects($this->once())->method('render')->with(
            'proprietaires/liste',
            $this->callback(static function (array $data): bool {
                self::assertSame(
                    [['type' => 'success', 'message' => 'Propriétaire ajouté avec succès !']],
                    $data['flash_messages']
                );
                return true;
            })
        );

        (new ProprietaireController(
            $app,
            $this->db,
            $flashMessages,
            new Session(['test_mode' => true, 'auto_commit' => false])
        ))->lister();
        self::assertSame([], $flashMessages->consume());
    }

    public function testAfficherRendDetail(): void
    {
        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'request', 'notFound'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with('proprietaires/detail', $this->isType('array'));

        $flashMessages = new FlashMessages(new Session(['test_mode' => true, 'auto_commit' => false]));
        (new ProprietaireController(
            $app,
            $this->db,
            $flashMessages,
            new Session(['test_mode' => true, 'auto_commit' => false])
        ))->afficher(1);
    }
}
