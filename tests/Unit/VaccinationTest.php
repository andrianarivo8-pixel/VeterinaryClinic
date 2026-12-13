<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Vaccination;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class VaccinationTest extends TestCase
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
        $this->db->exec('CREATE TABLE vaccins (id_vaccin INTEGER PRIMARY KEY, nom TEXT, description TEXT)');
        $this->db->exec('CREATE TABLE vaccinations (id_vaccination INTEGER PRIMARY KEY AUTOINCREMENT, id_animal INTEGER, id_vaccin INTEGER, id_veterinaire INTEGER, date_vaccination TEXT, date_rappel TEXT, observations TEXT)');
        $this->db->insert('utilisateurs', ['id_utilisateur' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean']);
        $this->db->insert('veterinaires', ['id_veterinaire' => 1, 'id_utilisateur' => 1]);
        $this->db->insert('animaux', ['id_animal' => 1, 'nom' => 'Rex', 'archive' => 0]);
        $this->db->insert('vaccins', ['id_vaccin' => 1, 'nom' => 'Rage']);
    }

    public function testCreationRechercheEtRappelsAvenir(): void
    {
        $modele = new Vaccination($this->db);
        $id = $modele->creer([
            'id_animal' => '1', 'id_vaccin' => '1', 'id_veterinaire' => '1',
            'date_vaccination' => '2026-12-10', 'date_rappel' => '2026-12-20', 'observations' => 'Bon état',
        ]);

        self::assertSame(1, $id);
        self::assertSame(1, $modele->compter('Rage'));
        self::assertSame(1, $modele->compter('', true));
        self::assertSame('Rex', $modele->trouver($id)?->animal);
        self::assertCount(1, $modele->animaux());
        self::assertCount(1, $modele->vaccins());
        self::assertCount(1, $modele->veterinaires());
    }
}
