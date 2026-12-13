<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use flight\database\SimplePdo;
use PDO;
use Throwable;

class Utilisateur {
    public const STATUTS = ['EN_ATTENTE', 'ACTIF', 'SUSPENDU'];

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

    /** @var string|null */
    public $telephone;

    /** @var string|null */
    public $statut;

    public function __construct(SimplePdo $db, $donnees = []) {
        $this->db = $db;
        foreach ($donnees as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    /**
     * @return array<int,array{id_utilisateur:int,nom:string,prenom:string,mail:string,telephone:?string,statut:string,roles:string}>
     */
    public function utilisateursAdmin(
        int $page = 1,
        string $recherche = '',
        string $statut = '',
        int $parPage = 10
    ): array {
        $page = max(1, $page);
        $parPage = max(1, min(100, $parPage));
        $offset = ($page - 1) * $parPage;
        $conditions = [];
        $parametres = [];
        if (trim($recherche) !== '') {
            $conditions[] = '(u.nom LIKE :nom OR u.prenom LIKE :prenom OR u.mail LIKE :mail)';
            $motif = '%' . trim($recherche) . '%';
            $parametres += [':nom' => $motif, ':prenom' => $motif, ':mail' => $motif];
        }
        if (in_array($statut, self::STATUTS, true)) {
            $conditions[] = 'u.statut = :statut';
            $parametres[':statut'] = $statut;
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $requete = $this->db->prepare(
            'SELECT u.id_utilisateur, u.nom, u.prenom, u.mail, u.telephone, u.statut
             FROM utilisateurs u
             ' . $where . '
             ORDER BY u.nom, u.prenom, u.id_utilisateur
             LIMIT :limite OFFSET :decalage'
        );
        foreach ($parametres as $cle => $valeur) {
            $requete->bindValue($cle, $valeur);
        }
        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':decalage', $offset, PDO::PARAM_INT);
        $requete->execute();

        $utilisateurs = $requete->fetchAll(PDO::FETCH_ASSOC);
        if ($utilisateurs === []) {
            return [];
        }

        $ids = array_map(static fn (array $ligne): int => (int) $ligne['id_utilisateur'], $utilisateurs);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $rolesParUtilisateur = [];
        $requeteRoles = $this->db->prepare(
            'SELECT ur.id_utilisateur, r.nom
             FROM utilisateur_role ur
             INNER JOIN roles r ON r.id_role = ur.id_role
             WHERE ur.id_utilisateur IN (' . $placeholders . ')
             ORDER BY r.nom'
        );
        $requeteRoles->execute($ids);
        foreach ($requeteRoles->fetchAll(PDO::FETCH_ASSOC) as $role) {
            $idUtilisateur = (int) $role['id_utilisateur'];
            $rolesParUtilisateur[$idUtilisateur][] = (string) $role['nom'];
        }

        return array_map(static function (array $ligne) use ($rolesParUtilisateur): array {
            $idUtilisateur = (int) $ligne['id_utilisateur'];
            return [
                'id_utilisateur' => $idUtilisateur,
                'nom' => (string) $ligne['nom'],
                'prenom' => (string) $ligne['prenom'],
                'mail' => (string) $ligne['mail'],
                'telephone' => $ligne['telephone'] === null ? null : (string) $ligne['telephone'],
                'statut' => (string) $ligne['statut'],
                'roles' => implode(', ', $rolesParUtilisateur[$idUtilisateur] ?? []),
            ];
        }, $utilisateurs);
    }

    public function compterAdmin(string $recherche = '', string $statut = ''): int
    {
        $conditions = [];
        $parametres = [];
        if (trim($recherche) !== '') {
            $conditions[] = '(nom LIKE :nom OR prenom LIKE :prenom OR mail LIKE :mail)';
            $motif = '%' . trim($recherche) . '%';
            $parametres += [':nom' => $motif, ':prenom' => $motif, ':mail' => $motif];
        }
        if (in_array($statut, self::STATUTS, true)) {
            $conditions[] = 'statut = :statut';
            $parametres[':statut'] = $statut;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $requete = $this->db->prepare('SELECT COUNT(*) FROM utilisateurs' . $where);
        $requete->execute($parametres);
        return (int) $requete->fetchColumn();
    }

    /** @return array<int,array{id_role:int,nom:string}> */
    public function rolesDisponibles(): array
    {
        $requete = $this->db->runQuery('SELECT id_role, nom FROM roles ORDER BY nom');
        return array_map(static function (array $ligne): array {
            return ['id_role' => (int) $ligne['id_role'], 'nom' => (string) $ligne['nom']];
        }, $requete->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @return array{id_utilisateur:int,nom:string,prenom:string,mail:string,telephone:?string,statut:string,roles:array<int,array{id_role:int,nom:string}>}|null
     */
    public function trouverAdmin(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $requete = $this->db->prepare(
            'SELECT id_utilisateur, nom, prenom, mail, telephone, statut
             FROM utilisateurs WHERE id_utilisateur = :id'
        );
        $requete->execute([':id' => $id]);
        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
        if ($utilisateur === false) {
            return null;
        }
        return [
            'id_utilisateur' => (int) $utilisateur['id_utilisateur'],
            'nom' => (string) $utilisateur['nom'],
            'prenom' => (string) $utilisateur['prenom'],
            'mail' => (string) $utilisateur['mail'],
            'telephone' => $utilisateur['telephone'] === null ? null : (string) $utilisateur['telephone'],
            'statut' => (string) $utilisateur['statut'],
            'roles' => $this->rolesPourUtilisateur($id),
        ];
    }

    /** @return array<int,array{id_role:int,nom:string}> */
    public function rolesPourUtilisateur(int $id): array
    {
        $requete = $this->db->prepare(
            'SELECT r.id_role, r.nom
             FROM utilisateur_role ur
             INNER JOIN roles r ON r.id_role = ur.id_role
             WHERE ur.id_utilisateur = :id
             ORDER BY r.nom'
        );
        $requete->execute([':id' => $id]);
        return array_map(static function (array $ligne): array {
            return ['id_role' => (int) $ligne['id_role'], 'nom' => (string) $ligne['nom']];
        }, $requete->fetchAll(PDO::FETCH_ASSOC));
    }

    public function mailExiste(string $mail, ?int $exclureId = null): bool
    {
        $sql = 'SELECT id_utilisateur FROM utilisateurs WHERE LOWER(mail) = LOWER(:mail)';
        $parametres = [':mail' => $mail];
        if ($exclureId !== null) {
            $sql .= ' AND id_utilisateur <> :id';
            $parametres[':id'] = $exclureId;
        }
        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);
        return $requete->fetchColumn() !== false;
    }

    /**
     * @param array<string,string> $donnees
     * @param array<int,int> $roleIds
     */
    public function creerPourAdmin(array $donnees, array $roleIds): int
    {
        $roles = $this->validerRoleIds($roleIds);
        $statut = $this->validerStatut((string) $donnees['statut'], $roles);
        $hash = password_hash((string) $donnees['mdp'], PASSWORD_DEFAULT);
        if (!is_string($hash)) {
            throw new DomainException('Impossible de sécuriser le mot de passe.');
        }

        $this->db->beginTransaction();
        try {
            $requete = $this->db->prepare(
                'INSERT INTO utilisateurs (nom, prenom, mail, mdp, telephone, statut)
                 VALUES (:nom, :prenom, :mail, :mdp, :telephone, :statut)'
            );
            $requete->execute([
                ':nom' => $donnees['nom'],
                ':prenom' => $donnees['prenom'],
                ':mail' => strtolower($donnees['mail']),
                ':mdp' => $hash,
                ':telephone' => $donnees['telephone'] !== '' ? $donnees['telephone'] : null,
                ':statut' => $statut,
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->ecrireRoles($id, $roles);
            $this->db->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string,string> $donnees
     * @param array<int,int> $roleIds
     */
    public function modifierPourAdmin(int $id, array $donnees, array $roleIds): bool
    {
        $utilisateurActuel = $this->trouverAdmin($id);
        if ($id <= 0 || $utilisateurActuel === null) {
            return false;
        }
        $roles = $this->validerRoleIds($roleIds);
        $statut = $this->validerStatut((string) $donnees['statut'], $roles);
        $this->db->beginTransaction();
        try {
            $rolesActuels = $utilisateurActuel['roles'];
            $estAdminActif = strtoupper($utilisateurActuel['statut']) === 'ACTIF'
                && $this->contientRole($rolesActuels, 'ADMINISTRATEUR');
            $resteAdminActif = $statut === 'ACTIF' && $this->contientRole($roles, 'ADMINISTRATEUR');
            if ($estAdminActif && !$resteAdminActif && $this->compterAdministrateursActifs() <= 1) {
                throw new DomainException('Le dernier compte administrateur actif ne peut pas être désactivé ou rétrogradé.');
            }

            $requete = $this->db->prepare(
                'UPDATE utilisateurs
                 SET nom = :nom, prenom = :prenom, mail = :mail, telephone = :telephone, statut = :statut
                 WHERE id_utilisateur = :id'
            );
            $requete->execute([
                ':nom' => $donnees['nom'],
                ':prenom' => $donnees['prenom'],
                ':mail' => strtolower($donnees['mail']),
                ':telephone' => $donnees['telephone'] !== '' ? $donnees['telephone'] : null,
                ':statut' => $statut,
                ':id' => $id,
            ]);
            if ($donnees['mdp'] !== '') {
                $hash = password_hash($donnees['mdp'], PASSWORD_DEFAULT);
                if (!is_string($hash)) {
                    throw new DomainException('Impossible de sécuriser le mot de passe.');
                }
                $motDePasse = $this->db->prepare('UPDATE utilisateurs SET mdp = :mdp WHERE id_utilisateur = :id');
                $motDePasse->execute([':mdp' => $hash, ':id' => $id]);
            }
            $suppressionRoles = $this->db->prepare('DELETE FROM utilisateur_role WHERE id_utilisateur = :id');
            $suppressionRoles->execute([':id' => $id]);
            $this->ecrireRoles($id, $roles);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function statutPeutSeConnecter(int $id): bool
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*)
             FROM utilisateurs u
             WHERE u.id_utilisateur = :id
               AND u.statut = :statut
               AND EXISTS (SELECT 1 FROM utilisateur_role ur WHERE ur.id_utilisateur = u.id_utilisateur)'
        );
        $requete->execute([':id' => $id, ':statut' => 'ACTIF']);
        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * @param array<int,int> $roleIds
     * @return array<int,array{id_role:int,nom:string}>
     */
    private function validerRoleIds(array $roleIds): array
    {
        $rolesDisponibles = [];
        foreach ($this->rolesDisponibles() as $role) {
            $rolesDisponibles[$role['id_role']] = $role;
        }
        $roles = [];
        foreach (array_unique(array_map('intval', $roleIds)) as $roleId) {
            if (!isset($rolesDisponibles[$roleId])) {
                throw new DomainException('Un rôle sélectionné est invalide.');
            }
            $roles[] = $rolesDisponibles[$roleId];
        }
        return $roles;
    }

    /**
     * @param array<int,array{id_role:int,nom:string}> $roles
     */
    private function validerStatut(string $statut, array $roles): string
    {
        $statut = strtoupper(trim($statut));
        if (!in_array($statut, self::STATUTS, true)) {
            throw new DomainException('Le statut sélectionné est invalide.');
        }
        if ($statut === 'ACTIF' && $roles === []) {
            throw new DomainException('Un utilisateur actif doit avoir au moins un rôle.');
        }
        return $statut;
    }

    /**
     * @param array<int,array{id_role:int,nom:string}> $roles
     */
    private function ecrireRoles(int $id, array $roles): void
    {
        $ajoutRole = $this->db->prepare(
            'INSERT INTO utilisateur_role (id_utilisateur, id_role) VALUES (:id_utilisateur, :id_role)'
        );
        foreach ($roles as $role) {
            $ajoutRole->execute([':id_utilisateur' => $id, ':id_role' => $role['id_role']]);
            if (strtoupper($role['nom']) === self::ROLE_VETERINAIRE) {
                $verification = $this->db->prepare(
                    'SELECT id_veterinaire FROM veterinaires WHERE id_utilisateur = :id'
                );
                $verification->execute([':id' => $id]);
                if ($verification->fetchColumn() === false) {
                    $creation = $this->db->prepare('INSERT INTO veterinaires (id_utilisateur) VALUES (:id)');
                    $creation->execute([':id' => $id]);
                }
            }
        }
    }

    /**
     * @param array<int,array{id_role:int,nom:string}> $roles
     */
    private function contientRole(array $roles, string $nom): bool
    {
        foreach ($roles as $role) {
            if (strtoupper($role['nom']) === $nom) {
                return true;
            }
        }
        return false;
    }

    private function compterAdministrateursActifs(): int
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(DISTINCT u.id_utilisateur)
             FROM utilisateurs u
             INNER JOIN utilisateur_role ur ON ur.id_utilisateur = u.id_utilisateur
             INNER JOIN roles r ON r.id_role = ur.id_role
             WHERE u.statut = :statut AND UPPER(r.nom) = :role'
        );
        $requete->execute([':statut' => 'ACTIF', ':role' => 'ADMINISTRATEUR']);
        return (int) $requete->fetchColumn();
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

        $sql = "SELECT DISTINCT
                    u.id_utilisateur,
                    u.nom,
                    u.prenom,
                    u.mail
                FROM utilisateurs u
                WHERE u.statut = 'ACTIF'
                    AND EXISTS (
                        SELECT 1
                        FROM utilisateur_role ur
                        INNER JOIN roles r ON r.id_role = ur.id_role
                        WHERE ur.id_utilisateur = u.id_utilisateur
                          AND UPPER(r.nom) = UPPER(:role)
                    )";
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
        $sql = "SELECT COUNT(DISTINCT u.id_utilisateur)
                FROM utilisateurs u
                WHERE u.statut = 'ACTIF'
                    AND EXISTS (
                        SELECT 1
                        FROM utilisateur_role ur
                        INNER JOIN roles r ON r.id_role = ur.id_role
                        WHERE ur.id_utilisateur = u.id_utilisateur
                          AND UPPER(r.nom) = UPPER(:role)
                    )";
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
                INNER JOIN veterinaires v
                    ON v.id_utilisateur = u.id_utilisateur
                LEFT JOIN veto_specialite vs
                    ON vs.id_veterinaire = v.id_veterinaire
                LEFT JOIN specialites s
                    ON s.id_specialite = vs.id_specialite
                WHERE u.statut = 'ACTIF'
                    AND u.id_utilisateur = :id
                    AND EXISTS (
                        SELECT 1
                        FROM utilisateur_role ur
                        INNER JOIN roles r ON r.id_role = ur.id_role
                        WHERE ur.id_utilisateur = u.id_utilisateur
                          AND UPPER(r.nom) = UPPER(:role)
                    )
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
                INNER JOIN animaux a
                    ON a.id_animal = c.id_animal
                LEFT JOIN prescriptions p
                    ON p.id_consultation = c.id_consultation
                WHERE v.id_utilisateur = :id
                    AND u.statut = 'ACTIF'
                    AND EXISTS (
                        SELECT 1
                        FROM utilisateur_role ur
                        INNER JOIN roles r ON r.id_role = ur.id_role
                        WHERE ur.id_utilisateur = u.id_utilisateur
                          AND UPPER(r.nom) = UPPER(:role)
                    )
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