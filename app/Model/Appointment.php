<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

/**
 * @property int $id_rendezvous
 * @property int $id_animal
 * @property int $id_veterinaire
 * @property string $date_rendezvous
 * @property string|null $motif
 * @property string $statut
 * @property string $animal
 * @property string|null $proprietaire_nom
 * @property string|null $proprietaire_prenom
 * @property string|null $veterinaire_nom
 * @property string|null $veterinaire_prenom
 */
class Appointment
{
    public const STATUTS = ['En attente', 'Confirmé', 'Honoré', 'Non honoré', 'Annulé'];
    public const COLONNES_TRI = ['date_rendezvous', 'statut', 'animal', 'veterinaire'];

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
        return (int) ($this->donnees['id_rendezvous'] ?? 0);
    }

    /** @return array<string,mixed> */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /**
     * Valide les données communes aux formulaires web et aux futures routes API.
     *
     * @param array<string,mixed> $donnees
     * @return array<string,string>
     */
    public function valider(array $donnees): array
    {
        $erreurs = [];
        $idAnimal = filter_var($donnees['id_animal'] ?? null, FILTER_VALIDATE_INT);
        $idVeterinaire = filter_var($donnees['id_veterinaire'] ?? null, FILTER_VALIDATE_INT);
        $dateRendezvous = trim((string) ($donnees['date_rendezvous'] ?? ''));
        $statut = trim((string) ($donnees['statut'] ?? ''));

        if ($idAnimal === false || $idAnimal === null || $idAnimal <= 0) {
            $erreurs['id_animal'] = 'Sélectionnez un animal.';
        } elseif (!$this->animalExiste((int) $idAnimal)) {
            $erreurs['id_animal'] = 'L’animal sélectionné n’existe pas.';
        }
        if ($idVeterinaire === false || $idVeterinaire === null || $idVeterinaire <= 0) {
            $erreurs['id_veterinaire'] = 'Sélectionnez un vétérinaire.';
        } elseif (!$this->veterinaireExiste((int) $idVeterinaire)) {
            $erreurs['id_veterinaire'] = 'Le vétérinaire sélectionné n’existe pas.';
        }

        $date = \DateTime::createFromFormat('Y-m-d\\TH:i', $dateRendezvous);
        $dateValide = $date !== false && $date->format('Y-m-d\\TH:i') === $dateRendezvous;
        if (!$dateValide) {
            $erreurs['date_rendezvous'] = 'La date et l’heure sont obligatoires.';
        }
        if (!in_array($statut, self::STATUTS, true)) {
            $erreurs['statut'] = 'Le statut sélectionné est invalide.';
        }

        return $erreurs;
    }

    private function animalExiste(int $id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM animaux WHERE id_animal = :id AND archive = 0');
        $statement->execute([':id' => $id]);
        return (int) $statement->fetchColumn() > 0;
    }

    private function veterinaireExiste(int $id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM veterinaires WHERE id_veterinaire = :id');
        $statement->execute([':id' => $id]);
        return (int) $statement->fetchColumn() > 0;
    }

    /** @return array<int,self> */
    public function tous(int $page = 1, string $recherche = '', string $statut = '', string $date = ''): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * 10;
        $conditions = [];
        $params = [];
        if ($recherche !== '') {
            $conditions[] = '(a.nom LIKE :recherche OR p.nom LIKE :recherche OR p.prenom LIKE :recherche OR u.nom LIKE :recherche OR u.prenom LIKE :recherche)';
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }
        if ($statut !== '' && in_array($statut, self::STATUTS, true)) {
            $conditions[] = 'r.statut = :statut';
            $params[':statut'] = $statut;
        }
        if ($date !== '') {
            $conditions[] = 'date(r.date_rendezvous) = :date';
            $params[':date'] = $date;
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $sql = 'SELECT r.*, a.nom AS animal, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,
                       u.nom AS veterinaire_nom, u.prenom AS veterinaire_prenom
                FROM rendezvous r
                INNER JOIN animaux a ON a.id_animal = r.id_animal
                INNER JOIN veterinaires v ON v.id_veterinaire = r.id_veterinaire
                INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur
                LEFT JOIN animal_proprio ap ON ap.id_animal = a.id_animal
                LEFT JOIN proprietaires p ON p.id_proprietaire = ap.id_proprietaire
                ' . $where . '
                GROUP BY r.id_rendezvous
                ORDER BY r.date_rendezvous ASC
                LIMIT :limite OFFSET :decalage';
        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limite', 10, PDO::PARAM_INT);
        $statement->bindValue(':decalage', $offset, PDO::PARAM_INT);
        $statement->execute();
        return array_map(fn (array $row): self => new self($this->db, $row), $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function compter(string $recherche = '', string $statut = '', string $date = ''): int
    {
        $conditions = [];
        $params = [];
        if ($recherche !== '') {
            $conditions[] = '(a.nom LIKE :recherche OR p.nom LIKE :recherche OR p.prenom LIKE :recherche OR u.nom LIKE :recherche OR u.prenom LIKE :recherche)';
            $params[':recherche'] = '%' . trim($recherche) . '%';
        }
        if ($statut !== '' && in_array($statut, self::STATUTS, true)) {
            $conditions[] = 'r.statut = :statut';
            $params[':statut'] = $statut;
        }
        if ($date !== '') {
            $conditions[] = 'date(r.date_rendezvous) = :date';
            $params[':date'] = $date;
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $statement = $this->db->prepare(
            'SELECT COUNT(DISTINCT r.id_rendezvous)
             FROM rendezvous r
             INNER JOIN animaux a ON a.id_animal = r.id_animal
             INNER JOIN veterinaires v ON v.id_veterinaire = r.id_veterinaire
             INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur
             LEFT JOIN animal_proprio ap ON ap.id_animal = a.id_animal
             LEFT JOIN proprietaires p ON p.id_proprietaire = ap.id_proprietaire ' . $where
        );
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function trouver(int $id): ?self
    {
        $statement = $this->db->prepare(
            'SELECT r.*, a.nom AS animal, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,
                    u.nom AS veterinaire_nom, u.prenom AS veterinaire_prenom
             FROM rendezvous r
             INNER JOIN animaux a ON a.id_animal = r.id_animal
             INNER JOIN veterinaires v ON v.id_veterinaire = r.id_veterinaire
             INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur
             LEFT JOIN animal_proprio ap ON ap.id_animal = a.id_animal
             LEFT JOIN proprietaires p ON p.id_proprietaire = ap.id_proprietaire
             WHERE r.id_rendezvous = :id
             GROUP BY r.id_rendezvous'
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
    public function veterinaires(): array
    {
        return $this->db->runQuery(
            'SELECT v.id_veterinaire, u.nom, u.prenom
             FROM veterinaires v INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur
             WHERE u.statut = \'ACTIF\'
             ORDER BY u.nom, u.prenom'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<string,mixed> $donnees */
    public function creer(array $donnees): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO rendezvous (id_animal, id_veterinaire, date_rendezvous, motif, statut)
             VALUES (:animal, :veterinaire, :date, :motif, :statut)'
        );
        $statement->execute([
            ':animal' => (int) $donnees['id_animal'],
            ':veterinaire' => (int) $donnees['id_veterinaire'],
            ':date' => $donnees['date_rendezvous'],
            ':motif' => $donnees['motif'] !== '' ? $donnees['motif'] : null,
            ':statut' => $donnees['statut'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** @param array<string,mixed> $donnees */
    public function modifier(int $id, array $donnees): bool
    {
        $statement = $this->db->prepare(
            'UPDATE rendezvous SET id_animal = :animal, id_veterinaire = :veterinaire,
                    date_rendezvous = :date, motif = :motif, statut = :statut
             WHERE id_rendezvous = :id'
        );
        $statement->execute([
            ':animal' => (int) $donnees['id_animal'],
            ':veterinaire' => (int) $donnees['id_veterinaire'],
            ':date' => $donnees['date_rendezvous'],
            ':motif' => $donnees['motif'] !== '' ? $donnees['motif'] : null,
            ':statut' => $donnees['statut'],
            ':id' => $id,
        ]);
        return $statement->rowCount() > 0;
    }

    public function annuler(int $id): bool
    {
        $statement = $this->db->prepare("UPDATE rendezvous SET statut = 'Annulé' WHERE id_rendezvous = :id AND statut <> 'Annulé'");
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }
}
