<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class Utilisateur {
    public const COLONNES_TRI = [
        'id_utilisateur',
        'nom',
        'prenom',
        'mail'
    ];

    private const COLONNES_TRI_SQL = [
        'id_utilisateur' => 'u.id_utilisateur',
        'nom' => 'u.nom',
        'prenom' => 'u.prenom',
        'mail' => 'u.mail',
    ];

    private const ROLE_VETERINAIRE = 'VETERINAIRE';

    private SimplePdo $db;

    public $id_utilisateur;
    public $nom;
    public $prenom;
    public $mail;
    public $specialite;

    public function __construct(SimplePdo $db, $donnees = []) {
        $this->db = $db;
        foreach ($donnees as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function veterinaires(int $page = 1,
        string $recherche = '',
        string $tri = 'nom',
        string $ordre = 'ASC',
        int $parPage = 10): array {
        $page = max(1, $page);
        $parPage = max(1, min(100, $parPage));
        $offset = ($page - 1) * $parPage;

        $colonneTri = self::COLONNES_TRI_SQL[$tri] ?? self::COLONNES_TRI_SQL['nom'];

        $direction = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';

        $sql = "SELECT
                    u.id_utilisateur,
                    u.nom,
                    u.prenom,
                    u.mail
                FROM utilisateurs u
                INNER JOIN utilisateur_role ur
                    ON ur.id_utilisateur = u.id_utilisateur
                INNER JOIN roles r
                    ON r.id_role = ur.id_role
                WHERE UPPER(r.nom) = UPPER(:role)";
        $parametres = [':role' => self::ROLE_VETERINAIRE];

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

    public function compter(string $recherche = ''): int
    {
        $sql = "SELECT COUNT(*)
                FROM utilisateurs u
                INNER JOIN utilisateur_role ur
                    ON ur.id_utilisateur = u.id_utilisateur
                INNER JOIN roles r
                    ON r.id_role = ur.id_role
                WHERE UPPER(r.nom) = UPPER(:role)";
        $parametres = [':role' => self::ROLE_VETERINAIRE];

        $this->ajouterRecherche($sql, $parametres, $recherche);

        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    // RECHERCHE COMMUNE
    private function ajouterRecherche(string &$sql, array &$parametres, string $recherche): void {
        $recherche = trim($recherche);

        if ($recherche === '') {
            return;
        }

        $sql .= " AND (
                    u.nom LIKE :nom
                    OR u.prenom LIKE :prenom
                    OR u.mail LIKE :mail
                )";

        $motif = '%' . $recherche . '%';

        $parametres += [
            ':nom' => $motif,
            ':prenom' => $motif,
            ':mail' => $motif
        ];
    }

    public function trouver(int $id): ?self
    {
        if ($id <= 0) {
            return null;
        }

        $sql = "SELECT
                    u.id_utilisateur,
                    u.nom,
                    u.prenom,
                    u.mail,
                    GROUP_CONCAT(s.nom, ', ') AS specialite
                FROM utilisateurs u
                INNER JOIN utilisateur_role ur
                    ON ur.id_utilisateur = u.id_utilisateur
                INNER JOIN roles r
                    ON r.id_role = ur.id_role
                INNER JOIN veterinaires v
                    ON v.id_utilisateur = u.id_utilisateur
                LEFT JOIN veto_specialite vs
                    ON vs.id_veterinaire = v.id_veterinaire
                LEFT JOIN specialites s
                    ON s.id_specialite = vs.id_specialite
                WHERE UPPER(r.nom) = UPPER(:role)
                    AND u.id_utilisateur = :id
                GROUP BY u.id_utilisateur, u.nom, u.prenom, u.mail";

        $requete = $this->db->prepare($sql);
        $requete->execute([
            ':role' => self::ROLE_VETERINAIRE,
            ':id' => $id,
        ]);

        $ligne = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$ligne) {
            return null;
        }

        return new self($this->db, $ligne);
    }

    /**
     * @return array<int, array{
     *     id_consultation:int,
     *     nom_animal:string,
     *     sexe:string|null,
     *     date_consultation:string,
     *     symptomes:string|null,
     *     diagnostique:string|null,
     *     observations:string|null,
     *     prix_consultation:int,
     *     prescriptions:array<int, array{medicament:string, posologie:string|null, duree:string|null}>
     * }>
     */
    public function consultations(int $idUtilisateur): array
    {
        if ($idUtilisateur <= 0) {
            return [];
        }

        $sql = "SELECT
                    c.id_consultation,
                    a.nom AS nom_animal,
                    a.sexe,
                    c.date_consultation,
                    c.symptomes,
                    c.diagnostique,
                    c.observations,
                    c.prix_consultation,
                    p.id_prescription,
                    p.medicament,
                    p.posologie,
                    p.duree
                FROM consultations c
                INNER JOIN veterinaires v
                    ON v.id_veterinaire = c.id_veterinaire
                INNER JOIN utilisateurs u
                    ON u.id_utilisateur = v.id_utilisateur
                INNER JOIN utilisateur_role ur
                    ON ur.id_utilisateur = u.id_utilisateur
                INNER JOIN roles r
                    ON r.id_role = ur.id_role
                INNER JOIN animaux a
                    ON a.id_animal = c.id_animal
                LEFT JOIN prescriptions p
                    ON p.id_consultation = c.id_consultation
                WHERE v.id_utilisateur = :id
                    AND UPPER(r.nom) = UPPER(:role)
                ORDER BY c.date_consultation DESC, c.id_consultation DESC, p.id_prescription";

        $requete = $this->db->prepare($sql);
        $requete->execute([
            ':id' => $idUtilisateur,
            ':role' => self::ROLE_VETERINAIRE,
        ]);

        $consultations = [];
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $idConsultation = (int) $ligne['id_consultation'];
            if (!isset($consultations[$idConsultation])) {
                $consultations[$idConsultation] = [
                    'id_consultation' => $idConsultation,
                    'nom_animal' => (string) $ligne['nom_animal'],
                    'sexe' => $ligne['sexe'] === null ? null : (string) $ligne['sexe'],
                    'date_consultation' => (string) $ligne['date_consultation'],
                    'symptomes' => $ligne['symptomes'] === null ? null : (string) $ligne['symptomes'],
                    'diagnostique' => $ligne['diagnostique'] === null ? null : (string) $ligne['diagnostique'],
                    'observations' => $ligne['observations'] === null ? null : (string) $ligne['observations'],
                    'prix_consultation' => (int) $ligne['prix_consultation'],
                    'prescriptions' => [],
                ];
            }

            if ($ligne['id_prescription'] !== null) {
                $consultations[$idConsultation]['prescriptions'][] = [
                    'medicament' => (string) $ligne['medicament'],
                    'posologie' => $ligne['posologie'] === null ? null : (string) $ligne['posologie'],
                    'duree' => $ligne['duree'] === null ? null : (string) $ligne['duree'],
                ];
            }
        }

        return array_values($consultations);
    }

}