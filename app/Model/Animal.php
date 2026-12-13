<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;
use PDO;

/**
 * @property int $id_animal
 * @property string $nom
 * @property string|null $naissance
 * @property int|null $id_race
 * @property string|null $sexe
 * @property string|null $race
 * @property string|null $espece
 * @property string|null $proprietaires
 */
class Animal
{
    public const COLONNES_TRI = ['nom', 'naissance', 'sexe', 'espece', 'race'];

    private SimplePdo $db;

    /** @var array<string,mixed> */
    private array $donnees;

    /** @param array<string,mixed> $donnees */
    public function __construct(SimplePdo $db, array $donnees = [])
    {
        $this->db = $db;
        $this->donnees = $donnees;
    }

    public function id(): int
    {
        return (int) ($this->donnees['id_animal'] ?? 0);
    }

    /** @return mixed */
    public function __get(string $name)
    {
        return $this->donnees[$name] ?? null;
    }

    /** @return array<string,mixed> */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /**
     * @return array<int,self>
     */
    public function tous(
        int $page = 1,
        string $recherche = '',
        string $tri = 'nom',
        string $ordre = 'ASC',
        int $parPage = 10,
        int $idProprietaire = 0
    ): array {
        $page = max(1, $page);
        $parPage = max(1, min(100, $parPage));
        $offset = ($page - 1) * $parPage;
        $colonneTri = in_array($tri, self::COLONNES_TRI, true) ? $tri : 'nom';
        $colonneSql = $colonneTri === 'espece' ? 'e.nom' : ($colonneTri === 'race' ? 'r.nom' : 'a.' . $colonneTri);
        $direction = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';
        $conditions = ['a.archive = 0'];
        $params = [];

        if (trim($recherche) !== '') {
            $conditions[] = '(a.nom LIKE :recherche OR e.nom LIKE :recherche OR r.nom LIKE :recherche OR p.nom LIKE :recherche OR p.prenom LIKE :recherche)';
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }
        if ($idProprietaire > 0) {
            $conditions[] = 'EXISTS (SELECT 1 FROM animal_proprio ap2 WHERE ap2.id_animal = a.id_animal AND ap2.id_proprietaire = :filtre_proprietaire)';
            $params[':filtre_proprietaire'] = $idProprietaire;
        }

        $sql = 'SELECT a.*, r.nom AS race, e.nom AS espece,
                       GROUP_CONCAT(p.prenom || \' \' || p.nom, \', \') AS proprietaires
                FROM animaux a
                LEFT JOIN races r ON r.id_race = a.id_race
                LEFT JOIN especes e ON e.id_espece = r.id_espece
                LEFT JOIN animal_proprio ap ON ap.id_animal = a.id_animal
                LEFT JOIN proprietaires p ON p.id_proprietaire = ap.id_proprietaire
                WHERE ' . implode(' AND ', $conditions) . '
                GROUP BY a.id_animal
                ORDER BY ' . $colonneSql . ' ' . $direction . ', a.id_animal ASC
                LIMIT :limite OFFSET :decalage';
        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $statement->bindValue(':decalage', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $this->hydrater($statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function compter(string $recherche = '', int $idProprietaire = 0): int
    {
        $conditions = ['a.archive = 0'];
        $params = [];
        if (trim($recherche) !== '') {
            $conditions[] = '(a.nom LIKE :recherche OR e.nom LIKE :recherche OR r.nom LIKE :recherche OR p.nom LIKE :recherche OR p.prenom LIKE :recherche)';
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }
        if ($idProprietaire > 0) {
            $conditions[] = 'EXISTS (SELECT 1 FROM animal_proprio ap2 WHERE ap2.id_animal = a.id_animal AND ap2.id_proprietaire = :filtre_proprietaire)';
            $params[':filtre_proprietaire'] = $idProprietaire;
        }
        $sql = 'SELECT COUNT(DISTINCT a.id_animal)
                FROM animaux a
                LEFT JOIN races r ON r.id_race = a.id_race
                LEFT JOIN especes e ON e.id_espece = r.id_espece
                LEFT JOIN animal_proprio ap ON ap.id_animal = a.id_animal
                LEFT JOIN proprietaires p ON p.id_proprietaire = ap.id_proprietaire
                WHERE ' . implode(' AND ', $conditions);
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function trouver(int $id): ?self
    {
        if ($id <= 0) {
            return null;
        }
        $statement = $this->db->prepare(
            'SELECT a.*, r.nom AS race, e.nom AS espece
             FROM animaux a
             LEFT JOIN races r ON r.id_race = a.id_race
             LEFT JOIN especes e ON e.id_espece = r.id_espece
             WHERE a.id_animal = :id AND a.archive = 0'
        );
        $statement->execute([':id' => $id]);
        $ligne = $statement->fetch(PDO::FETCH_ASSOC);
        return $ligne === false ? null : new self($this->db, $ligne);
    }

    /** @return array<int,array<string,mixed>> */
    public function proprietaires(): array
    {
        $statement = $this->db->runQuery('SELECT id_proprietaire, nom, prenom, telephone FROM proprietaires WHERE archive = 0 ORDER BY nom, prenom');
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function proprietairesAssocies(int $id): array
    {
        $statement = $this->db->prepare(
            'SELECT p.id_proprietaire, p.nom, p.prenom
             FROM proprietaires p
             INNER JOIN animal_proprio ap ON ap.id_proprietaire = p.id_proprietaire
             WHERE ap.id_animal = :id AND p.archive = 0 ORDER BY p.nom, p.prenom'
        );
        $statement->execute([':id' => $id]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function especes(): array
    {
        return $this->db->runQuery('SELECT id_espece, nom FROM especes ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function races(int $idEspece = 0): array
    {
        if ($idEspece > 0) {
            $statement = $this->db->prepare('SELECT id_race, id_espece, nom FROM races WHERE id_espece = :id ORDER BY nom');
            $statement->execute([':id' => $idEspece]);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }
        return $this->db->runQuery('SELECT id_race, id_espece, nom FROM races ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function proprietairesPourFiltre(): array
    {
        return $this->proprietaires();
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<int,int> $idsProprietaires
     */
    public function creer(array $donnees, array $idsProprietaires): int
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('INSERT INTO animaux (nom, naissance, id_race, sexe) VALUES (:nom, :naissance, :id_race, :sexe)');
            $statement->execute([
                ':nom' => $donnees['nom'],
                ':naissance' => $donnees['naissance'] !== '' ? $donnees['naissance'] : null,
                ':id_race' => $donnees['id_race'] !== '' ? (int) $donnees['id_race'] : null,
                ':sexe' => $donnees['sexe'] !== '' ? $donnees['sexe'] : null,
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->remplacerProprietaires($id, $idsProprietaires);
            $this->db->commit();
            return $id;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<int,int> $idsProprietaires
     */
    public function modifier(int $id, array $donnees, array $idsProprietaires): bool
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('UPDATE animaux SET nom = :nom, naissance = :naissance, id_race = :id_race, sexe = :sexe WHERE id_animal = :id AND archive = 0');
            $statement->execute([
                ':nom' => $donnees['nom'],
                ':naissance' => $donnees['naissance'] !== '' ? $donnees['naissance'] : null,
                ':id_race' => $donnees['id_race'] !== '' ? (int) $donnees['id_race'] : null,
                ':sexe' => $donnees['sexe'] !== '' ? $donnees['sexe'] : null,
                ':id' => $id,
            ]);
            $this->remplacerProprietaires($id, $idsProprietaires);
            $this->db->commit();
            return $statement->rowCount() > 0;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function archiver(int $id): bool
    {
        $statement = $this->db->prepare('UPDATE animaux SET archive = 1 WHERE id_animal = :id AND archive = 0');
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function restaurer(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $statement = $this->db->prepare(
            'UPDATE animaux SET archive = 0
             WHERE id_animal = :id AND archive = 1'
        );
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function ajouterProprietaire(int $idAnimal, int $idProprietaire): bool
    {
        if ($idAnimal <= 0 || $idProprietaire <= 0) {
            return false;
        }
        $statement = $this->db->prepare(
            'INSERT OR IGNORE INTO animal_proprio (id_animal, id_proprietaire) VALUES (:animal, :proprietaire)'
        );
        $statement->execute([':animal' => $idAnimal, ':proprietaire' => $idProprietaire]);
        return $statement->rowCount() > 0;
    }

    public function retirerProprietaire(int $idAnimal, int $idProprietaire): bool
    {
        if ($idAnimal <= 0 || $idProprietaire <= 0) {
            return false;
        }
        $statement = $this->db->prepare(
            'DELETE FROM animal_proprio WHERE id_animal = :animal AND id_proprietaire = :proprietaire'
        );
        $statement->execute([':animal' => $idAnimal, ':proprietaire' => $idProprietaire]);
        return $statement->rowCount() > 0;
    }

    /** @return array<int,array<string,mixed>> */
    public function historiqueMedical(int $id): array
    {
        $consultations = $this->db->prepare(
            'SELECT c.date_consultation AS date_evenement, \'Consultation\' AS type_evenement,
                    c.diagnostique AS description, u.prenom || \' \' || u.nom AS veterinaire
             FROM consultations c
             INNER JOIN veterinaires v ON v.id_veterinaire = c.id_veterinaire
             INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur
             WHERE c.id_animal = :id
             ORDER BY c.date_consultation DESC'
        );
        $consultations->execute([':id' => $id]);
        $resultat = $consultations->fetchAll(PDO::FETCH_ASSOC);
        $vaccinations = $this->db->prepare(
            'SELECT v.date_vaccination AS date_evenement, \'Vaccination\' AS type_evenement,
                    va.nom AS description, u.prenom || \' \' || u.nom AS veterinaire
             FROM vaccinations v
             INNER JOIN vaccins va ON va.id_vaccin = v.id_vaccin
             INNER JOIN veterinaires ve ON ve.id_veterinaire = v.id_veterinaire
             INNER JOIN utilisateurs u ON u.id_utilisateur = ve.id_utilisateur
             WHERE v.id_animal = :id
             ORDER BY v.date_vaccination DESC'
        );
        $vaccinations->execute([':id' => $id]);
        return array_merge($resultat, $vaccinations->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @param array<int,array<string,mixed>> $lignes
     * @return array<int,self>
     */
    private function hydrater(array $lignes): array
    {
        return array_map(fn (array $ligne): self => new self($this->db, $ligne), $lignes);
    }

    /** @param array<int,int> $idsProprietaires */
    private function remplacerProprietaires(int $idAnimal, array $idsProprietaires): void
    {
        $delete = $this->db->prepare('DELETE FROM animal_proprio WHERE id_animal = :id');
        $delete->execute([':id' => $idAnimal]);
        $insert = $this->db->prepare('INSERT INTO animal_proprio (id_animal, id_proprietaire) VALUES (:animal, :proprietaire)');
        foreach (array_unique($idsProprietaires) as $idProprietaire) {
            $insert->execute([':animal' => $idAnimal, ':proprietaire' => $idProprietaire]);
        }
    }
}
