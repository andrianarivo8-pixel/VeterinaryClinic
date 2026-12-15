<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Appointment;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class AppointmentTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE utilisateurs (id_utilisateur INTEGER PRIMARY KEY, nom TEXT, prenom TEXT)');
        $this->db->exec('CREATE TABLE veterinaires (id_veterinaire INTEGER PRIMARY KEY, id_utilisateur INTEGER)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, nom TEXT, archive INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE proprietaires (id_proprietaire INTEGER PRIMARY KEY, nom TEXT, prenom TEXT)');
        $this->db->exec('CREATE TABLE animal_proprio (id_animal INTEGER, id_proprietaire INTEGER)');
        $this->db->exec('CREATE TABLE rendezvous (id_rendezvous INTEGER PRIMARY KEY AUTOINCREMENT, id_animal INTEGER, id_veterinaire INTEGER, date_rendezvous TEXT, motif TEXT, statut TEXT)');
        $this->db->insert('utilisateurs', ['id_utilisateur' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean']);
        $this->db->insert('veterinaires', ['id_veterinaire' => 1, 'id_utilisateur' => 1]);
        $this->db->insert('animaux', ['id_animal' => 1, 'nom' => 'Rex']);
        $this->db->insert('proprietaires', ['id_proprietaire' => 1, 'nom' => 'Rabe', 'prenom' => 'Marie']);
        $this->db->insert('animal_proprio', ['id_animal' => 1, 'id_proprietaire' => 1]);
    }

    public function testCreationEtRechercheDUnRendezVous(): void
    {
        $modele = new Appointment($this->db);
        $id = $modele->creer([
            'id_animal' => '1', 'id_veterinaire' => '1', 'date_rendezvous' => '2026-12-12 10:00:00',
            'motif' => 'Contrôle', 'statut' => 'En attente',
        ]);

        self::assertSame(1, $modele->compter('', 'En attente'));
        self::assertSame('Rex', $modele->trouver($id)?->animal);
        self::assertCount(1, $modele->tous(1, 'Marie'));
    }

    public function testAnnulationChangeLeStatut(): void
    {
        $modele = new Appointment($this->db);
        $id = $modele->creer([
            'id_animal' => '1', 'id_veterinaire' => '1', 'date_rendezvous' => '2026-12-12 10:00:00',
            'motif' => '', 'statut' => 'Confirmé',
        ]);

        self::assertTrue($modele->annuler($id));
        self::assertSame('Annulé', $modele->trouver($id)?->statut);
    }

    public function testValidationDesDonneesEstPartageable(): void
    {
        $erreurs = (new Appointment($this->db))->valider([
            'id_animal' => 'abc',
            'id_veterinaire' => '0',
            'date_rendezvous' => '2026-99-99T25:80',
            'statut' => 'Inconnu',
        ]);

        self::assertArrayHasKey('id_animal', $erreurs);
        self::assertArrayHasKey('id_veterinaire', $erreurs);
        self::assertArrayHasKey('date_rendezvous', $erreurs);
        self::assertArrayHasKey('statut', $erreurs);
    }

    public function testValidationRefuseLesRelationsInexistantes(): void
    {
        $erreurs = (new Appointment($this->db))->valider([
            'id_animal' => '999',
            'id_veterinaire' => '999',
            'date_rendezvous' => '2026-12-12T10:00',
            'statut' => 'En attente',
        ]);

        self::assertSame('L’animal sélectionné n’existe pas.', $erreurs['id_animal']);
        self::assertSame('Le vétérinaire sélectionné n’existe pas.', $erreurs['id_veterinaire']);
    }
}
