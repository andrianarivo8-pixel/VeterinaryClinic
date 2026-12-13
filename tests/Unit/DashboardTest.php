<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Dashboard;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class DashboardTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE proprietaires (id_proprietaire INTEGER PRIMARY KEY, archive INTEGER NOT NULL DEFAULT 0)');
        $this->db->exec('CREATE TABLE animaux (id_animal INTEGER PRIMARY KEY, archive INTEGER NOT NULL DEFAULT 0, nom TEXT)');
        $this->db->exec('CREATE TABLE rendezvous (
            id_rendezvous INTEGER PRIMARY KEY, id_animal INTEGER, date_rendezvous TEXT, statut TEXT, motif TEXT
        )');
        $this->db->exec('CREATE TABLE produits (
            id_produit INTEGER PRIMARY KEY, nom TEXT, prix_unitaire INTEGER, stock INTEGER NOT NULL
        )');
        $this->db->exec('CREATE TABLE ventes (id_vente INTEGER PRIMARY KEY, date_vente TEXT)');
        $this->db->exec('CREATE TABLE vente_lignes (
            id_vente_ligne INTEGER PRIMARY KEY, id_vente INTEGER, quantite INTEGER, prix_unitaire INTEGER
        )');

        $this->db->exec('INSERT INTO proprietaires VALUES (1, 0), (2, 1)');
        $this->db->exec("INSERT INTO animaux VALUES (1, 0, 'Milo'), (2, 1, 'Luna')");
        $this->db->exec("INSERT INTO rendezvous VALUES
            (1, 1, '2026-06-10 09:00:00', 'Confirmé', 'Contrôle'),
            (2, 2, '2026-05-31 10:00:00', 'En attente', 'Vaccin')");
        $this->db->exec("INSERT INTO produits VALUES
            (1, 'Croquettes', 1000, 5),
            (2, 'Shampoing', 2500, 0),
            (3, 'Jouet', 700, 6)");
        $this->db->exec("INSERT INTO ventes VALUES
            (1, '2026-06-05 10:00:00'),
            (2, '2026-05-31 10:00:00')");
        $this->db->exec('INSERT INTO vente_lignes VALUES
            (1, 1, 2, 100),
            (2, 1, 1, 50),
            (3, 2, 5, 80)');
    }

    public function testStatistiquesEtWidgetsSontFiltresParLaPeriode(): void
    {
        $modele = new Dashboard($this->db);

        $statistiques = $modele->statistiques('2026-06-01', '2026-06-30');

        self::assertSame([
            'proprietaires' => 1,
            'animaux' => 1,
            'rendezvous' => 1,
            'ventes' => 1,
            'revenus' => 250,
            'stocks_faibles' => 2,
        ], $statistiques);
        self::assertCount(1, $modele->rendezvousPeriode('2026-06-01', '2026-06-30'));
        self::assertSame('Milo', $modele->rendezvousPeriode('2026-06-01', '2026-06-30')[0]['animal']);
        self::assertSame('Shampoing', $modele->produitsStockFaible()[0]['nom']);
    }

    public function testLaPeriodeToutInclutTousLesRendezVousEtVentes(): void
    {
        $statistiques = (new Dashboard($this->db))->statistiques(null, null);

        self::assertSame(2, $statistiques['rendezvous']);
        self::assertSame(2, $statistiques['ventes']);
        self::assertSame(650, $statistiques['revenus']);
    }
}
