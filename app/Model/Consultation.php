<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;
use Throwable;

/**
 * @property int $id_consultation
 * @property int $id_animal
 * @property int $id_veterinaire
 * @property string $date_consultation
 * @property string|null $symptomes
 * @property string|null $diagnostique
 * @property string|null $observations
 * @property int $prix_consultation
 * @property string $nom_animal
 * @property string|null $sexe
 * @property string $nom_veterinaire
 * @property string $prenom_veterinaire
 * @property array<int,array{id_prescription:int,medicament:string,posologie:string|null,duree:string|null}> $prescriptions
 */
class Consultation
{
    /** @var array<string,mixed> */
    private array $donnees;

    /** @var array<int,string> */
    public const COLONNES_TRI = [
        'id_consultation',
        'nom_animal',
        'date_consultation',
        'diagnostique',
        'prix_consultation'
    ];

    private SimplePdo $db;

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
        return (int) ($this->donnees['id_consultation'] ?? 0);
    }

    /** @return array<string,mixed> */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /** @return array<int,self> */
    public function tous(
        int $idUtilisateur,
        int $page = 1,
        string $recherche = '',
        string $tri = 'date_consultation',
        string $ordre = 'DESC',
        int $parPage = 10
    ): array {
        $page = max(1, $page);
        $parPage = max(1, min(100, $parPage));
        $offset = ($page - 1) * $parPage;
        $colonnesTri = [
            'id_consultation' => 'c.id_consultation',
            'nom_animal' => 'a.nom',
            'date_consultation' => 'c.date_consultation',
            'diagnostique' => 'c.diagnostique',
            'prix_consultation' => 'c.prix_consultation',
        ];
        $colonneTri = $colonnesTri[$tri] ?? $colonnesTri['date_consultation'];
        $direction = strtoupper($ordre) === 'ASC' ? 'ASC' : 'DESC';
        $sql = $this->requeteConsultations() . ' WHERE v.id_utilisateur = :id_utilisateur'
            . $this->conditionsRecherche($recherche)
            . " ORDER BY $colonneTri $direction, c.id_consultation DESC LIMIT :limite OFFSET :decalage";
        $requete = $this->db->prepare($sql);
        $requete->bindValue(':id_utilisateur', $idUtilisateur, PDO::PARAM_INT);
        $this->lierRecherche($requete, $recherche);
        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':decalage', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            fn (array $ligne): self => new self($this->db, $ligne),
            $requete->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function compter(int $idUtilisateur, string $recherche = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM consultations c
                INNER JOIN animaux a ON a.id_animal = c.id_animal
                INNER JOIN veterinaires v ON v.id_veterinaire = c.id_veterinaire
                INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur
                WHERE v.id_utilisateur = :id_utilisateur'
            . $this->conditionsRecherche($recherche);
        $requete = $this->db->prepare($sql);
        $requete->bindValue(':id_utilisateur', $idUtilisateur, PDO::PARAM_INT);
        $this->lierRecherche($requete, $recherche);
        $requete->execute();
        return (int) $requete->fetchColumn();
    }

    public function trouver(int $id, int $idUtilisateur): ?self
    {
        if ($id <= 0 || $idUtilisateur <= 0) {
            return null;
        }
        $requete = $this->db->prepare(
            $this->requeteConsultations() . ' WHERE c.id_consultation = :id AND v.id_utilisateur = :id_utilisateur'
        );
        $requete->execute([':id' => $id, ':id_utilisateur' => $idUtilisateur]);
        $ligne = $requete->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return null;
        }

        $ligne['prescriptions'] = (new Prescription($this->db))->tousPourConsultation($id);
        return new self($this->db, $ligne);
    }

    /** @return array<int,array{id_animal:int,nom:string}> */
    public function animaux(): array
    {
        return $this->db->runQuery(
            'SELECT id_animal, nom FROM animaux WHERE archive = 0 ORDER BY nom, id_animal'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function idVeterinairePourUtilisateur(int $idUtilisateur): ?int
    {
        if ($idUtilisateur <= 0) {
            return null;
        }
        $requete = $this->db->prepare(
            'SELECT id_veterinaire FROM veterinaires WHERE id_utilisateur = :id_utilisateur'
        );
        $requete->execute([':id_utilisateur' => $idUtilisateur]);
        $idVeterinaire = $requete->fetchColumn();
        return $idVeterinaire === false ? null : (int) $idVeterinaire;
    }

    public function animalExiste(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $requete = $this->db->prepare('SELECT COUNT(*) FROM animaux WHERE id_animal = :id AND archive = 0');
        $requete->execute([':id' => $id]);
        return (int) $requete->fetchColumn() > 0;
    }

    public function veterinaireExistePourUtilisateur(int $idVeterinaire, int $idUtilisateur): bool
    {
        if ($idVeterinaire <= 0 || $idUtilisateur <= 0) {
            return false;
        }
        $requete = $this->db->prepare(
            'SELECT COUNT(*) FROM veterinaires
             WHERE id_veterinaire = :id_veterinaire AND id_utilisateur = :id_utilisateur'
        );
        $requete->execute([':id_veterinaire' => $idVeterinaire, ':id_utilisateur' => $idUtilisateur]);
        return (int) $requete->fetchColumn() > 0;
    }

    /** @param array<string,mixed> $donnees */
    public function creer(array $donnees, int $idUtilisateur): int
    {
        $idVeterinaire = $this->idVeterinairePourUtilisateur($idUtilisateur);
        if ($idVeterinaire === null) {
            throw new \RuntimeException('Aucun profil vétérinaire n’est associé à cet utilisateur.');
        }
        $donnees['id_veterinaire'] = $idVeterinaire;
        $this->db->beginTransaction();
        try {
            $requete = $this->db->prepare(
                'INSERT INTO consultations
                    (id_animal, id_veterinaire, date_consultation, symptomes, diagnostique, observations, prix_consultation)
                 VALUES
                    (:id_animal, :id_veterinaire, :date_consultation, :symptomes, :diagnostique, :observations, :prix_consultation)'
            );
            $requete->execute($this->parametres($donnees));
            $idConsultation = (int) $this->db->lastInsertId();
            (new Prescription($this->db))->remplacerPourConsultation(
                $idConsultation,
                $donnees['prescriptions'] ?? []
            );
            $this->db->commit();
            return $idConsultation;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /** @param array<string,mixed> $donnees */
    public function modifier(int $id, array $donnees, int $idUtilisateur): bool
    {
        if ($id <= 0 || $idUtilisateur <= 0) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            if ($this->trouver($id, $idUtilisateur) === null) {
                $this->db->rollBack();
                return false;
            }
            $idVeterinaire = $this->idVeterinairePourUtilisateur($idUtilisateur);
            if ($idVeterinaire === null) {
                $this->db->rollBack();
                return false;
            }
            $donnees['id_veterinaire'] = $idVeterinaire;
            $parametres = $this->parametres($donnees);
            $parametres[':id'] = $id;
            $requete = $this->db->prepare(
                'UPDATE consultations SET
                id_animal = :id_animal,
                id_veterinaire = :id_veterinaire,
                date_consultation = :date_consultation,
                symptomes = :symptomes,
                diagnostique = :diagnostique,
                observations = :observations,
                prix_consultation = :prix_consultation
             WHERE id_consultation = :id
               AND EXISTS (
                   SELECT 1 FROM veterinaires v
                   WHERE v.id_veterinaire = consultations.id_veterinaire
                     AND v.id_utilisateur = :id_utilisateur
               )'
            );
            $parametres[':id_utilisateur'] = $idUtilisateur;
            if (!$requete->execute($parametres)) {
                $this->db->rollBack();
                return false;
            }
            (new Prescription($this->db))->remplacerPourConsultation(
                $id,
                $donnees['prescriptions'] ?? []
            );
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function requeteConsultations(): string
    {
        return 'SELECT c.*, a.nom AS nom_animal, a.sexe,
                       u.nom AS nom_veterinaire, u.prenom AS prenom_veterinaire
                FROM consultations c
                INNER JOIN animaux a ON a.id_animal = c.id_animal
                INNER JOIN veterinaires v ON v.id_veterinaire = c.id_veterinaire
                INNER JOIN utilisateurs u ON u.id_utilisateur = v.id_utilisateur';
    }

    private function conditionsRecherche(string $recherche): string
    {
        return trim($recherche) === ''
            ? ''
            : ' AND (a.nom LIKE :recherche OR u.nom LIKE :recherche OR u.prenom LIKE :recherche
                      OR c.symptomes LIKE :recherche OR c.diagnostique LIKE :recherche)';
    }

    private function lierRecherche(\PDOStatement $requete, string $recherche): void
    {
        if (trim($recherche) !== '') {
            $requete->bindValue(':recherche', '%' . trim($recherche) . '%');
        }
    }

    /** @param array<string,mixed> $donnees
     *  @return array<string,mixed>
     */
    private function parametres(array $donnees): array
    {
        return [
            ':id_animal' => (int) $donnees['id_animal'],
            ':id_veterinaire' => (int) $donnees['id_veterinaire'],
            ':date_consultation' => $donnees['date_consultation'],
            ':symptomes' => $donnees['symptomes'] !== '' ? $donnees['symptomes'] : null,
            ':diagnostique' => $donnees['diagnostique'] !== '' ? $donnees['diagnostique'] : null,
            ':observations' => $donnees['observations'] !== '' ? $donnees['observations'] : null,
            ':prix_consultation' => (int) $donnees['prix_consultation'],
        ];
    }
}