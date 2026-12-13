<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Vente;
use DomainException;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class VenteTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE proprietaires (
            id_proprietaire INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, mail TEXT, archive INTEGER DEFAULT 0
        )');
        $this->db->exec('CREATE TABLE produits (
            id_produit INTEGER PRIMARY KEY, nom TEXT, description TEXT, prix_unitaire INTEGER,
            stock INTEGER NOT NULL CHECK (stock >= 0)
        )');
        $this->db->exec('CREATE TABLE ventes (
            id_vente INTEGER PRIMARY KEY AUTOINCREMENT, id_proprietaire INTEGER, date_vente TEXT DEFAULT CURRENT_TIMESTAMP
        )');
        $this->db->exec('CREATE TABLE vente_lignes (
            id_vente_ligne INTEGER PRIMARY KEY AUTOINCREMENT, id_vente INTEGER NOT NULL,
            id_produit INTEGER NOT NULL, quantite INTEGER NOT NULL CHECK (quantite > 0),
            prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0)
        )');
        $this->db->exec("INSERT INTO proprietaires VALUES (1, 'Rabe', 'Marie', 'marie@example.test', 0)");
        $this->db->exec("INSERT INTO produits VALUES
            (1, 'Croquettes', 'Alimentation', 1000, 10),
            (2, 'Shampoing', 'Hygiène', 2500, 5),
            (3, 'Jouet', 'Accessoire', 700, 4)");
    }

    public function testVenteCaptureLesPrixEtDebiteLeStock(): void
    {
        $modele = new Vente($this->db);
        $id = $modele->creer([
            'id_proprietaire' => '1',
            'lignes' => [
                ['id_produit' => '1', 'quantite' => '2'],
                ['id_produit' => '2', 'quantite' => '1'],
            ],
        ]);

        self::assertSame(1, $modele->compter());
        self::assertCount(1, $modele->tous(1, 'Marie'));
        self::assertSame(8, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 1'));
        self::assertSame(4, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 2'));

        $vente = $modele->trouver($id);
        self::assertNotNull($vente);
        self::assertSame(4500, $vente->total);
        self::assertCount(2, $vente->lignes);
        self::assertSame(1000, $vente->lignes[0]['prix_unitaire']);
        self::assertSame('Croquettes', $vente->lignes[0]['nom_produit']);
    }

    public function testModificationAjusteLeStockEtGardeLePrixHistorique(): void
    {
        $modele = new Vente($this->db);
        $id = $modele->creer([
            'id_proprietaire' => '1',
            'lignes' => [['id_produit' => '1', 'quantite' => '2'], ['id_produit' => '2', 'quantite' => '1']],
        ]);
        $this->db->exec('UPDATE produits SET prix_unitaire = 1500 WHERE id_produit = 1');

        self::assertTrue($modele->modifier($id, [
            'id_proprietaire' => '',
            'lignes' => [['id_produit' => '1', 'quantite' => '4'], ['id_produit' => '3', 'quantite' => '1']],
        ]));

        self::assertSame(6, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 1'));
        self::assertSame(5, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 2'));
        self::assertSame(3, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 3'));
        $vente = $modele->trouver($id);
        self::assertNotNull($vente);
        self::assertSame(4700, $vente->total);
        self::assertSame(1000, $vente->lignes[0]['prix_unitaire']);
        self::assertSame(700, $vente->lignes[1]['prix_unitaire']);
    }

    public function testStockInsuffisantAnnuleTouteLaVente(): void
    {
        $modele = new Vente($this->db);

        try {
            $modele->creer([
                'id_proprietaire' => '',
                'lignes' => [
                    ['id_produit' => '1', 'quantite' => '2'],
                    ['id_produit' => '2', 'quantite' => '99'],
                ],
            ]);
            self::fail('La vente aurait dû être refusée faute de stock.');
        } catch (DomainException $exception) {
            self::assertSame('Stock insuffisant pour le produit « Shampoing ».', $exception->getMessage());
        }

        self::assertSame(0, $modele->compter());
        self::assertSame(10, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 1'));
        self::assertSame(5, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 2'));
    }

    public function testUnProduitNePeutPasApparaitreDeuxFoisDansUneVente(): void
    {
        $modele = new Vente($this->db);

        try {
            $modele->creer([
                'id_proprietaire' => '',
                'lignes' => [
                    ['id_produit' => '1', 'quantite' => '1'],
                    ['id_produit' => '1', 'quantite' => '2'],
                ],
            ]);
            self::fail('Les produits en doublon auraient dû être refusés.');
        } catch (DomainException $exception) {
            self::assertSame('Un produit ne peut apparaître qu’une seule fois dans une vente.', $exception->getMessage());
        }

        self::assertSame(0, $modele->compter());
        self::assertSame(10, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id_produit = 1'));
    }
}
