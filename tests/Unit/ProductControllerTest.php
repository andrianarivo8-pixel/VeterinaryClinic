<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProductController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class ProductControllerTest extends TestCase
{
    public function testPrixNegatifEstRefuse(): void
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('CREATE TABLE produits (id_produit INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, description TEXT, prix_unitaire INTEGER, stock INTEGER)');
        $request = new Request();
        $request->data = new Collection(['nom' => 'Produit', 'description' => '', 'prix_unitaire' => '-1', 'stock' => '2']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with('produits/formulaire', $this->callback(
            static fn (array $data): bool => isset($data['erreurs']['prix_unitaire'])
        ));

        (new ProductController($app, $db, new Session(['test_mode' => true, 'auto_commit' => false])))->enregistrer();
    }
}
