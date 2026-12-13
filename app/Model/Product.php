<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

/**
 * @property int $id_produit
 * @property string $nom
 * @property string|null $description
 * @property int $prix_unitaire
 * @property int $stock
 */
class Product
{
    private SimplePdo $db;

    /** @var array<string,mixed> */
    private array $donnees;

    /** @param array<string,mixed> $donnees */
    public function __construct(SimplePdo $db, array $donnees = [])
    {
        $this->db = $db;
        $this->donnees = $donnees;
    }

    /** @return mixed */
    public function __get(string $name)
    {
        return $this->donnees[$name] ?? null;
    }

    public function id(): int
    {
        return (int) ($this->donnees['id_produit'] ?? 0);
    }

    /** @return array<string,mixed> */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /** @return array<int,self> */
    public function tous(int $page = 1, string $recherche = '', bool $stockFaible = false): array
    {
        $conditions = [];
        $params = [];
        if ($recherche !== '') {
            $conditions[] = '(nom LIKE :recherche OR description LIKE :recherche)';
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }
        if ($stockFaible) {
            $conditions[] = 'stock <= 5';
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $statement = $this->db->prepare('SELECT * FROM produits' . $where . ' ORDER BY nom ASC LIMIT :limite OFFSET :offset');
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limite', 10, PDO::PARAM_INT);
        $statement->bindValue(':offset', max(0, $page - 1) * 10, PDO::PARAM_INT);
        $statement->execute();
        return array_map(fn (array $row): self => new self($this->db, $row), $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function compter(string $recherche = '', bool $stockFaible = false): int
    {
        $conditions = [];
        $params = [];
        if ($recherche !== '') {
            $conditions[] = '(nom LIKE :recherche OR description LIKE :recherche)';
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }
        if ($stockFaible) {
            $conditions[] = 'stock <= 5';
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $statement = $this->db->prepare('SELECT COUNT(*) FROM produits' . $where);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function trouver(int $id): ?self
    {
        $statement = $this->db->prepare('SELECT * FROM produits WHERE id_produit = :id');
        $statement->execute([':id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : new self($this->db, $row);
    }

    /** @param array<string,mixed> $donnees */
    public function creer(array $donnees): int
    {
        $statement = $this->db->prepare('INSERT INTO produits (nom, description, prix_unitaire, stock) VALUES (:nom, :description, :prix, :stock)');
        $statement->execute($this->parametres($donnees));
        return (int) $this->db->lastInsertId();
    }

    /** @param array<string,mixed> $donnees */
    public function modifier(int $id, array $donnees): bool
    {
        $params = $this->parametres($donnees);
        $params[':id'] = $id;
        $statement = $this->db->prepare('UPDATE produits SET nom=:nom, description=:description, prix_unitaire=:prix, stock=:stock WHERE id_produit=:id');
        $statement->execute($params);
        return $statement->rowCount() > 0;
    }

    /**
     * @param array<string,mixed> $donnees
     * @return array<string,mixed>
     */
    private function parametres(array $donnees): array
    {
        return [
            ':nom' => $donnees['nom'],
            ':description' => $donnees['description'] !== '' ? $donnees['description'] : null,
            ':prix' => (int) $donnees['prix_unitaire'],
            ':stock' => (int) $donnees['stock'],
        ];
    }
}
