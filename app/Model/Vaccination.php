<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

/**
 * @property int $id_vaccination
 * @property string $animal
 * @property string $vaccin
 * @property string $date_vaccination
 * @property string|null $date_rappel
 * @property string|null $observations
 * @property string $veterinaire
 */
class Vaccination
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
        return (int) ($this->donnees['id_vaccination'] ?? 0);
    }

    /** @return array<string,mixed> */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /** @return array<int,self> */
    public function tous(int $page = 1, string $recherche = '', bool $rappels = false): array
    {
        $conditions = [];
        $params = [];
        if ($recherche !== '') {
            $conditions[] = '(a.nom LIKE :recherche OR va.nom LIKE :recherche)';
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }
        if ($rappels) {
            $conditions[] = 'v.date_rappel IS NOT NULL AND date(v.date_rappel) >= date(\'now\')';
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $statement = $this->db->prepare(
            'SELECT v.*, a.nom AS animal, va.nom AS vaccin,
                    u.prenom || \' \' || u.nom AS veterinaire
             FROM vaccinations v
             INNER JOIN animaux a ON a.id_animal = v.id_animal
             INNER JOIN vaccins va ON va.id_vaccin = v.id_vaccin
             INNER JOIN veterinaires ve ON ve.id_veterinaire = v.id_veterinaire
             INNER JOIN utilisateurs u ON u.id_utilisateur = ve.id_utilisateur
             ' . $where . ' ORDER BY COALESCE(v.date_rappel, v.date_vaccination) ASC
             LIMIT :limite OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limite', 10, PDO::PARAM_INT);
        $statement->bindValue(':offset', max(0, $page - 1) * 10, PDO::PARAM_INT);
        $statement->execute();
        return array_map(fn (array $row): self => new self($this->db, $row), $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function compter(string $recherche = '', bool $rappels = false): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM vaccinations v
             INNER JOIN animaux a ON a.id_animal = v.id_animal
             INNER JOIN vaccins va ON va.id_vaccin = v.id_vaccin
             WHERE (:recherche = \'\' OR a.nom LIKE :motif OR va.nom LIKE :motif)
             AND (:rappels = 0 OR (v.date_rappel IS NOT NULL AND date(v.date_rappel) >= date(\'now\')))'
        );
        $motif = '%' . trim($recherche) . '%';
        $statement->execute([':recherche' => trim($recherche), ':motif' => $motif, ':rappels' => $rappels ? 1 : 0]);
        return (int) $statement->fetchColumn();
    }

    public function trouver(int $id): ?self
    {
        $statement = $this->db->prepare(
            'SELECT v.*, a.nom AS animal, va.nom AS vaccin, u.prenom || \' \' || u.nom AS veterinaire
             FROM vaccinations v INNER JOIN animaux a ON a.id_animal = v.id_animal
             INNER JOIN vaccins va ON va.id_vaccin = v.id_vaccin
             INNER JOIN veterinaires ve ON ve.id_veterinaire = v.id_veterinaire
             INNER JOIN utilisateurs u ON u.id_utilisateur = ve.id_utilisateur
             WHERE v.id_vaccination = :id'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : new self($this->db, $row);
    }

    /** @return array<int,array<string,mixed>> */
    public function animaux(): array
    {
        return $this->db->runQuery('SELECT id_animal, nom FROM animaux WHERE archive = 0 ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function vaccins(): array
    {
        return $this->db->runQuery('SELECT id_vaccin, nom FROM vaccins ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function veterinaires(): array
    {
        return $this->db->runQuery(
            'SELECT v.id_veterinaire, u.nom, u.prenom
             FROM veterinaires v
             INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur
             WHERE u.statut = \'ACTIF\'
             ORDER BY u.nom'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<string,mixed> $donnees */
    public function creer(array $donnees): int
    {
        $statement = $this->db->prepare('INSERT INTO vaccinations (id_animal, id_vaccin, id_veterinaire, date_vaccination, date_rappel, observations) VALUES (:animal, :vaccin, :veterinaire, :date, :rappel, :observations)');
        $statement->execute($this->parametres($donnees));
        return (int) $this->db->lastInsertId();
    }

    /** @param array<string,mixed> $donnees */
    public function modifier(int $id, array $donnees): bool
    {
        $params = $this->parametres($donnees);
        $params[':id'] = $id;
        $statement = $this->db->prepare('UPDATE vaccinations SET id_animal=:animal, id_vaccin=:vaccin, id_veterinaire=:veterinaire, date_vaccination=:date, date_rappel=:rappel, observations=:observations WHERE id_vaccination=:id');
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
            ':animal' => (int) $donnees['id_animal'],
            ':vaccin' => (int) $donnees['id_vaccin'],
            ':veterinaire' => (int) $donnees['id_veterinaire'],
            ':date' => $donnees['date_vaccination'],
            ':rappel' => $donnees['date_rappel'] !== '' ? $donnees['date_rappel'] : null,
            ':observations' => $donnees['observations'] !== '' ? $donnees['observations'] : null,
        ];
    }
}
