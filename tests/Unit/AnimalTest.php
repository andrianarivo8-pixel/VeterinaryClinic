<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Animal;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class AnimalTest extends TestCase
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
        $this->db->insert('proprietaires', ['id_proprietaire' => 2, 'nom' => 'Rabe', 'prenom' => 'Hery']);
        $this->db->insert('especes', ['id_espece' => 1, 'nom' => 'Chien']);
        $this->db->insert('races', ['id_race' => 1, 'id_espece' => 1, 'nom' => 'Labrador']);
    }

    public function testUnAnimalPeutAvoirPlusieursProprietaires(): void
    {
        $modele = new Animal($this->db);
        $id = $modele->creer([
            'nom' => 'Rex', 'naissance' => '2022-03-15', 'id_race' => '1', 'sexe' => 'Male',
        ], [1, 2]);

        $count = $this->db->runQuery('SELECT COUNT(*) FROM animal_proprio WHERE id_animal = ?', [$id])->fetchColumn();
        self::assertSame(2, (int) $count);
        self::assertCount(1, $modele->tous(1, 'Rex'));
        self::assertCount(2, $modele->proprietairesAssocies($id));
        self::assertTrue($modele->retirerProprietaire($id, 2));
        self::assertTrue($modele->ajouterProprietaire($id, 2));
    }

    public function testUnAnimalArchiveNApparaitPlusDansLaListe(): void
    {
        $modele = new Animal($this->db);
        $id = $modele->creer(['nom' => 'Mimi', 'naissance' => '', 'id_race' => '', 'sexe' => ''], [1]);

        self::assertTrue($modele->archiver($id));
        self::assertNull($modele->trouver($id));
        self::assertSame(0, $modele->compter());
    }
}
