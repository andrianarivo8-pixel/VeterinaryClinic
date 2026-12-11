<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Product;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class ProductTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE produits (id_produit INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, description TEXT, prix_unitaire INTEGER, stock INTEGER)');
    }

    public function testCreationRechercheEtFiltreStock(): void
    {
        $modele = new Product($this->db);
        $id = $modele->creer(['nom' => 'Croquettes', 'description' => 'Pour chien', 'prix_unitaire' => '45000', 'stock' => '3']);

        self::assertSame(1, $id);
        self::assertSame(1, $modele->compter('chien'));
        self::assertSame(1, $modele->compter('', true));
        self::assertSame(3, $modele->trouver($id)?->stock);
    }
}
