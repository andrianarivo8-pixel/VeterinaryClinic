<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Proprietaire;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class ProprietaireTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE proprietaires (id_proprietaire INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, prenom TEXT NOT NULL, telephone TEXT, adresse TEXT, mail TEXT, archive INTEGER NOT NULL DEFAULT 0)');
        $this->db->exec('CREATE TABLE especes (id_espece INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE races (id_race INTEGER PRIMARY KEY, id_espece INTEGER, nom TEXT)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, nom TEXT, naissance TEXT, id_race INTEGER, sexe TEXT)');
        $this->db->exec('CREATE TABLE animal_proprio (id_animal INTEGER NOT NULL, id_proprietaire INTEGER NOT NULL)');
        $this->db->insert('proprietaires', ['nom' => 'Randria', 'prenom' => 'Nadia', 'telephone' => '0341234567', 'adresse' => 'Antananarivo', 'mail' => 'nadia@example.mg']);
    }

    public function testFindAndCountOwner(): void
    {
        $modele = new Proprietaire($this->db);
        $this->assertSame(1, $modele->compter());
        $this->assertSame('Randria', $modele->trouver(1)?->nom);
        $this->assertNull($modele->trouver(999));
    }

    public function testSearchAndSortOwners(): void
    {
        $modele = new Proprietaire($this->db);
        $this->assertCount(1, $modele->tous(1, 'Nadia', 'nom', 'ASC', 10));
        $this->assertSame(1, $modele->compter('0341234567'));
    }
}
