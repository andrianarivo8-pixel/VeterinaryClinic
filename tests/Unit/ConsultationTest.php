<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Consultation;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class ConsultationTest extends TestCase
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
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, nom TEXT, sexe TEXT, archive INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE consultations (
            id_consultation INTEGER PRIMARY KEY AUTOINCREMENT,
            id_animal INTEGER NOT NULL,
            id_veterinaire INTEGER NOT NULL,
            date_consultation TEXT NOT NULL,
            symptomes TEXT,
            diagnostique TEXT,
            observations TEXT,
            prix_consultation INTEGER NOT NULL DEFAULT 0
        )');
        $this->db->exec('CREATE TABLE prescriptions (
            id_prescription INTEGER PRIMARY KEY AUTOINCREMENT,
            id_consultation INTEGER NOT NULL,
            medicament TEXT NOT NULL,
            posologie TEXT,
            duree TEXT
        )');

        $this->db->exec("INSERT INTO utilisateurs VALUES (1, 'Rabe', 'Jean')");
        $this->db->exec("INSERT INTO utilisateurs VALUES (2, 'Andria', 'Lova')");
        $this->db->exec('INSERT INTO veterinaires VALUES (3, 1)');
        $this->db->exec('INSERT INTO veterinaires VALUES (9, 2)');
        $this->db->exec("INSERT INTO animaux VALUES (5, 'Milo', 'Male', 0)");
    }

    public function testCreationListeRechercheDetailsEtModification(): void
    {
        $modele = new Consultation($this->db);
        $donnees = [
            'id_animal' => '5',
            'id_veterinaire' => '9',
            'date_consultation' => '2026-12-13',
            'symptomes' => 'Fatigue',
            'diagnostique' => 'Infection digestive',
            'observations' => 'Repos',
            'prix_consultation' => '25000',
            'prescriptions' => [
                ['medicament' => 'Médicament A', 'posologie' => '1 comprimé par jour', 'duree' => '5 jours'],
                ['medicament' => 'Médicament B', 'posologie' => '1 dose', 'duree' => '3 jours'],
            ],
        ];

        $id = $modele->creer($donnees, 1);
        $idAutreVeterinaire = $modele->creer($donnees, 2);
        self::assertSame(3, (int) $modele->trouver($id, 1)?->id_veterinaire);
        self::assertSame(9, (int) $modele->trouver($idAutreVeterinaire, 2)?->id_veterinaire);
        self::assertSame(1, $modele->compter(1));
        self::assertSame(1, $modele->compter(1, 'Milo'));
        self::assertCount(1, $modele->tous(1, 1, 'Infection'));
        self::assertSame('Milo', $modele->tous(1)[0]->nom_animal);
        self::assertNull($modele->trouver($idAutreVeterinaire, 1));
        self::assertSame($idAutreVeterinaire, $modele->trouver($idAutreVeterinaire, 2)?->id());

        $consultation = $modele->trouver($id, 1);
        self::assertNotNull($consultation);
        self::assertSame('Jean Rabe', trim($consultation->prenom_veterinaire . ' ' . $consultation->nom_veterinaire));
        self::assertSame('Male', $consultation->sexe);
        self::assertCount(2, $consultation->prescriptions);
        $donnees['diagnostique'] = 'Contrôle';
        $donnees['prescriptions'] = [
            ['medicament' => 'Médicament C', 'posologie' => 'Après le repas', 'duree' => '7 jours'],
        ];
        self::assertFalse($modele->modifier($id, $donnees, 2));
        self::assertSame('Infection digestive', $modele->trouver($id, 1)?->diagnostique);
        self::assertTrue($modele->modifier($id, $donnees, 1));
        $consultationModifiee = $modele->trouver($id, 1);
        self::assertSame('Contrôle', $consultationModifiee?->diagnostique);
        self::assertCount(1, $consultationModifiee?->prescriptions);
        self::assertSame('Médicament C', $consultationModifiee?->prescriptions[0]['medicament']);
        self::assertNull($modele->trouver(0, 1));
    }
}
