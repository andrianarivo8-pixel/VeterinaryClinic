<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class Proprietaire
{
    public const COLONNES_TRI = [
        'id_proprietaire',
        'nom',
        'prenom',
        'telephone',
        'mail'
    ];

    private SimplePdo $db;

    public $id_proprietaire;
    public $nom;
    public $prenom;
    public $telephone;
    public $adresse;
    public $mail;

    public function __construct(SimplePdo $db, $donnees = [])
    {
        $this->db = $db;

        foreach ($donnees as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    // CREATION
    public function creer($donnees): int
    {
        $sql = "INSERT INTO proprietaires
                (nom, prenom, telephone, adresse, mail)
                VALUES (:nom, :prenom, :telephone, :adresse, :mail)";

        $requete = $this->db->prepare($sql);

        $requete->execute([
            ':nom' => $donnees['nom'],
            ':prenom' => $donnees['prenom'],
            ':telephone' => $donnees['telephone'] ?? null,
            ':adresse' => $donnees['adresse'] ?? null,
            ':mail' => $donnees['mail'] ?? null
        ]);

        return (int) $this->db->lastInsertId();
    }

    // MODIFICATION
    public function modifier($id, $donnees): bool
    {
        $sql = "UPDATE proprietaires
                SET nom = :nom,
                    prenom = :prenom,
                    telephone = :telephone,
                    adresse = :adresse,
                    mail = :mail
                WHERE id_proprietaire = :id";

        $requete = $this->db->prepare($sql);

        return $requete->execute([
            ':nom' => $donnees['nom'],
            ':prenom' => $donnees['prenom'],
            ':telephone' => $donnees['telephone'] ?? null,
            ':adresse' => $donnees['adresse'] ?? null,
            ':mail' => $donnees['mail'] ?? null,
            ':id' => $id
        ]);
    }

    // ARCHIVER UN PROPRIETAIRE
    public function archiver(int $id): bool
    {
        $sql = "UPDATE proprietaires
                SET archive = 1
                WHERE id_proprietaire = :id";

        $requete = $this->db->prepare($sql);

        $requete->execute([
            ':id' => $id
        ]);
        return $requete->rowCount() > 0;
    }

    public function restaurer(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $requete = $this->db->prepare(
            'UPDATE proprietaires SET archive = 0
             WHERE id_proprietaire = :id AND archive = 1'
        );
        $requete->execute([':id' => $id]);
        return $requete->rowCount() > 0;
    }

    // LISTE AVEC RECHERCHE, TRI ET PAGINATION
    public function tous(
        int $page = 1,
        string $recherche = '',
        string $tri = 'nom',
        string $ordre = 'ASC',
        int $parPage = 10
    ): array {
        $page = max(1, $page);
        $parPage = max(1, min(100, $parPage));
        $offset = ($page - 1) * $parPage;

        // Vérifier la colonne de tri
        $colonneTri = in_array($tri, self::COLONNES_TRI, true)
            ? $tri
            : 'nom';

        $direction = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';

        $sql = "SELECT * FROM proprietaires WHERE archive = 0";
        $parametres = [];

        $this->ajouterRecherche($sql, $parametres, $recherche);

        $sql .= " ORDER BY $colonneTri $direction";
        $sql .= " LIMIT :limite OFFSET :decalage";

        $requete = $this->db->prepare($sql);

        foreach ($parametres as $cle => $valeur) {
            $requete->bindValue($cle, $valeur);
        }

        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':decalage', $offset, PDO::PARAM_INT);

        $requete->execute();

        $lignes = $requete->fetchAll(PDO::FETCH_ASSOC);

        $resultats = [];

        foreach ($lignes as $ligne) {
            $resultats[] = new self($this->db, $ligne);
        }

        return $resultats;
    }

    // COMPTER LES PROPRIETAIRES
    public function compter(string $recherche = ''): int
    {
        $sql = "SELECT COUNT(*) FROM proprietaires WHERE archive = 0";
        $parametres = [];

        $this->ajouterRecherche($sql, $parametres, $recherche);

        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    // TROUVER UN PROPRIETAIRE PAR SON ID
    public function trouver(int $id): ?self
    {
        if ($id <= 0) {
            return null;
        }

        $sql = "SELECT * FROM proprietaires
                WHERE id_proprietaire = :id";

        $requete = $this->db->prepare($sql);
        $requete->execute([':id' => $id]);

        $ligne = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$ligne) {
            return null;
        }

        return new self($this->db, $ligne);
    }

    // ANIMAUX D'UN PROPRIETAIRE
    public function animaux(int $idProprietaire): array
    {
        if ($idProprietaire <= 0) {
            return [];
        }

        $sql = "SELECT
                    a.id_animal,
                    a.nom,
                    a.naissance,
                    a.sexe,
                    r.nom AS race,
                    e.nom AS espece
                FROM animaux a
                INNER JOIN animal_proprio ap
                    ON ap.id_animal = a.id_animal
                LEFT JOIN races r
                    ON r.id_race = a.id_race
                LEFT JOIN especes e
                    ON e.id_espece = r.id_espece
                WHERE ap.id_proprietaire = :id
                ORDER BY a.nom ASC, a.id_animal ASC";

        $requete = $this->db->prepare($sql);
        $requete->execute([':id' => $idProprietaire]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    // RECHERCHE COMMUNE
    private function ajouterRecherche(
        string &$sql,
        array &$parametres,
        string $recherche
    ): void {
        $recherche = trim($recherche);

        if ($recherche === '') {
            return;
        }

        $sql .= " AND (
                    nom LIKE :nom
                    OR prenom LIKE :prenom
                    OR telephone LIKE :telephone
                )";

        $motif = '%' . $recherche . '%';

        $parametres = [
            ':nom' => $motif,
            ':prenom' => $motif,
            ':telephone' => $motif
        ];
    }
}
