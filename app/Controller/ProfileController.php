<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\ActionJournal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use Throwable;

class ProfileController
{
    private ActionJournal $journal;
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private Config $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
        $this->journal = new ActionJournal($db, $session);
    }

    public function afficher(): void
    {
        $utilisateur = $this->utilisateurCourant();
        if ($utilisateur === null) {
            $this->app->redirect('/connexion');
            return;
        }
        $utilisateur['specialites'] = $utilisateur['est_veterinaire']
            ? $this->nomsSpecialites((int) $utilisateur['id_utilisateur'])
            : '';
        $this->app->render('profil/show', [
            'utilisateur' => $utilisateur,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Mon profil']],
        ]);
    }

    public function formulaireModification(): void
    {
        $utilisateur = $this->utilisateurCourant();
        if ($utilisateur === null) {
            $this->app->redirect('/connexion');
            return;
        }
        $donnees = $this->donneesDepuisUtilisateur($utilisateur);
        $this->rendreProfil('Modifier mon profil', $donnees);
    }

    public function mettreAJour(): void
    {
        $utilisateur = $this->utilisateurCourant();
        if ($utilisateur === null) {
            $this->app->redirect('/connexion');
            return;
        }
        $donnees = $this->donneesProfil();
        $donnees['est_veterinaire'] = (bool) $utilisateur['est_veterinaire'];
        $donnees['specialites_invalides'] = (bool) $donnees['specialites_invalides'];
        $erreurs = $this->validerCsrf((string) ($this->app->request()->data['csrf_token'] ?? ''));
        if ($donnees['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }
        if ($donnees['prenom'] === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }
        if (filter_var($donnees['mail'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['mail'] = 'L’adresse e-mail est invalide.';
        }
        if ($donnees['telephone'] !== '' && preg_match('/^[0-9+() .-]{6,30}$/', $donnees['telephone']) !== 1) {
            $erreurs['telephone'] = 'Le numéro de téléphone est invalide.';
        }
        if ($this->mailExistePourAutre($donnees['mail'], (int) $utilisateur['id_utilisateur'])) {
            $erreurs['mail'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if ($donnees['est_veterinaire']) {
            $idsSpecialitesDisponibles = array_column($this->specialitesDisponibles(), 'id_specialite');
            if ($donnees['specialites_invalides']) {
                $erreurs['specialites'] = 'La sélection des spécialités est invalide.';
            } elseif (array_diff($donnees['specialites'], $idsSpecialitesDisponibles) !== []) {
                $erreurs['specialites'] = 'Sélectionnez uniquement des spécialités disponibles.';
            }
        } else {
            $donnees['specialites'] = [];
        }
        if ($erreurs !== []) {
            $this->rendreProfil('Modifier mon profil', $donnees, $erreurs);
            return;
        }
        try {
            $this->db->beginTransaction();
            $statement = $this->db->prepare('UPDATE utilisateurs SET nom=:nom, prenom=:prenom, mail=:mail, telephone=:telephone WHERE id_utilisateur=:id');
            $statement->execute([
                ':nom' => $donnees['nom'], ':prenom' => $donnees['prenom'], ':mail' => strtolower($donnees['mail']),
                ':telephone' => $donnees['telephone'] !== '' ? $donnees['telephone'] : null, ':id' => (int) $utilisateur['id_utilisateur'],
            ]);
            if ($donnees['est_veterinaire']) {
                $this->enregistrerSpecialites((int) $utilisateur['id_utilisateur'], $donnees['specialites']);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->rendreProfil('Modifier mon profil', $donnees, [
                'general' => 'Impossible de modifier le profil. Réessayez.',
            ]);
            return;
        }
        $this->journal->enregistrer('MODIFICATION', 'utilisateurs', (int) $utilisateur['id_utilisateur'], 'Profil modifié.');
        $this->actualiserSession($donnees);
        $this->app->redirect('/profil');
    }

    public function formulaireMotDePasse(): void
    {
        if ($this->utilisateurCourant() === null) {
            $this->app->redirect('/connexion');
            return;
        }
        $this->rendreMotDePasse([]);
    }

    public function changerMotDePasse(): void
    {
        $utilisateur = $this->utilisateurCourant();
        if ($utilisateur === null) {
            $this->app->redirect('/connexion');
            return;
        }
        $data = $this->app->request()->data;
        $donnees = [
            'ancien_mdp' => (string) ($data['ancien_mdp'] ?? ''),
            'nouveau_mdp' => (string) ($data['nouveau_mdp'] ?? ''),
            'confirmation' => (string) ($data['confirmation'] ?? ''),
        ];
        $erreurs = $this->validerCsrf((string) ($data['csrf_token'] ?? ''));
        if (!password_verify($donnees['ancien_mdp'], (string) $utilisateur['mdp'])) {
            $erreurs['ancien_mdp'] = 'L’ancien mot de passe est incorrect.';
        }
        if (strlen($donnees['nouveau_mdp']) < 8) {
            $erreurs['nouveau_mdp'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($donnees['nouveau_mdp'] !== $donnees['confirmation']) {
            $erreurs['confirmation'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($erreurs !== []) {
            $this->rendreMotDePasse($erreurs, $donnees);
            return;
        }
        try {
            $statement = $this->db->prepare('UPDATE utilisateurs SET mdp=:mdp WHERE id_utilisateur=:id');
            $statement->execute([':mdp' => password_hash($donnees['nouveau_mdp'], PASSWORD_DEFAULT), ':id' => (int) $utilisateur['id_utilisateur']]);
            $this->journal->enregistrer('CHANGEMENT_MOT_DE_PASSE', 'utilisateurs', (int) $utilisateur['id_utilisateur'], 'Mot de passe modifié.');
            $this->session->regenerate(true);
            $this->session->set('auth_user_id', (int) $utilisateur['id_utilisateur']);
            $this->session->set('auth_user', ['nom' => $utilisateur['nom'], 'prenom' => $utilisateur['prenom'], 'mail' => $utilisateur['mail']]);
            $this->session->set('auth_expires_at', time() + max(300, (int) $this->config->get('session.lifetime', 1800)));
        } catch (Throwable $exception) {
            $this->rendreMotDePasse(['general' => 'Impossible de modifier le mot de passe.'], $donnees);
            return;
        }
        $this->app->redirect('/profil');
    }

    /** @return array<string,mixed>|null */
    private function utilisateurCourant(): ?array
    {
        $id = $this->session->get('auth_user_id');
        if (!is_int($id) && !is_numeric($id)) {
            return null;
        }
        $statement = $this->db->prepare(
            'SELECT u.id_utilisateur, u.nom, u.prenom, u.mail, u.telephone, u.mdp,
                    EXISTS (
                        SELECT 1
                        FROM utilisateur_role ur
                        INNER JOIN roles r ON r.id_role = ur.id_role
                        WHERE ur.id_utilisateur = u.id_utilisateur
                          AND UPPER(r.nom) = \'VETERINAIRE\'
                    ) AS est_veterinaire
             FROM utilisateurs u
             WHERE u.id_utilisateur = :id'
        );
        $statement->execute([':id' => (int) $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $row['est_veterinaire'] = (bool) $row['est_veterinaire'];
        $row['specialites_selectionnees'] = $row['est_veterinaire']
            ? $this->idsSpecialites((int) $row['id_utilisateur'])
            : [];
        return $row;
    }

    /** @return array<string,mixed> */
    private function donneesProfil(): array
    {
        $data = $this->app->request()->data;
        $specialitesBrutes = $data['specialites'] ?? [];
        $specialitesInvalides = !is_array($specialitesBrutes);
        $specialites = [];
        if (is_array($specialitesBrutes)) {
            foreach ($specialitesBrutes as $specialite) {
                if (!is_scalar($specialite) || !ctype_digit((string) $specialite) || (int) $specialite <= 0) {
                    $specialitesInvalides = true;
                    continue;
                }
                $specialites[] = (int) $specialite;
            }
        }
        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'mail' => trim((string) ($data['mail'] ?? '')),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'specialites' => array_values(array_unique($specialites)),
            'specialites_invalides' => $specialitesInvalides,
        ];
    }

    private function mailExistePourAutre(string $mail, int $id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM utilisateurs WHERE LOWER(mail)=LOWER(:mail) AND id_utilisateur<>:id');
        $statement->execute([':mail' => $mail, ':id' => $id]);
        return (int) $statement->fetchColumn() > 0;
    }

    /** @param array<string,string> $donnees */
    private function actualiserSession(array $donnees): void
    {
        $this->session->set('auth_user', ['nom' => $donnees['nom'], 'prenom' => $donnees['prenom'], 'mail' => strtolower($donnees['mail'])]);
    }

    /**
     * @param array<string,mixed> $erreurs
     * @param array<string,mixed> $donnees
     */
    private function rendreProfil(string $titre, array $donnees, array $erreurs = []): void
    {
        $this->app->render('profil/edit', [
            'titre' => $titre,
            'donnees' => $donnees,
            'erreurs' => $erreurs,
            'specialites_disponibles' => !empty($donnees['est_veterinaire']) ? $this->specialitesDisponibles() : [],
            'csrf_token' => $this->csrfToken(),
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Profil', 'url' => 'profil'], ['libelle' => $titre]],
        ]);
    }

    /**
     * @param array<string,mixed> $utilisateur
     * @return array<string,mixed>
     */
    private function donneesDepuisUtilisateur(array $utilisateur): array
    {
        return [
            'nom' => (string) $utilisateur['nom'],
            'prenom' => (string) $utilisateur['prenom'],
            'mail' => (string) $utilisateur['mail'],
            'telephone' => (string) ($utilisateur['telephone'] ?? ''),
            'est_veterinaire' => (bool) $utilisateur['est_veterinaire'],
            'specialites' => $utilisateur['specialites_selectionnees'],
        ];
    }

    /** @return array<int,array{id_specialite:int,nom:string}> */
    private function specialitesDisponibles(): array
    {
        $statement = $this->db->runQuery('SELECT id_specialite, nom FROM specialites ORDER BY nom');
        return array_map(static function (array $row): array {
            return ['id_specialite' => (int) $row['id_specialite'], 'nom' => (string) $row['nom']];
        }, $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    /** @return array<int,int> */
    private function idsSpecialites(int $idUtilisateur): array
    {
        $statement = $this->db->prepare(
            'SELECT vs.id_specialite
             FROM veto_specialite vs
             INNER JOIN veterinaires v ON v.id_veterinaire = vs.id_veterinaire
             WHERE v.id_utilisateur = :id
             ORDER BY vs.id_specialite'
        );
        $statement->execute([':id' => $idUtilisateur]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    private function nomsSpecialites(int $idUtilisateur): string
    {
        $statement = $this->db->prepare(
            'SELECT s.nom
             FROM specialites s
             INNER JOIN veto_specialite vs ON vs.id_specialite = s.id_specialite
             INNER JOIN veterinaires v ON v.id_veterinaire = vs.id_veterinaire
             WHERE v.id_utilisateur = :id
             ORDER BY s.nom'
        );
        $statement->execute([':id' => $idUtilisateur]);
        return implode(', ', array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** @param array<int,int> $specialiteIds */
    private function enregistrerSpecialites(int $idUtilisateur, array $specialiteIds): void
    {
        $statement = $this->db->prepare('SELECT id_veterinaire FROM veterinaires WHERE id_utilisateur = :id');
        $statement->execute([':id' => $idUtilisateur]);
        $idVeterinaire = $statement->fetchColumn();
        if ($idVeterinaire === false) {
            throw new \RuntimeException('Le compte vétérinaire ne possède pas de fiche vétérinaire.');
        }

        $suppression = $this->db->prepare('DELETE FROM veto_specialite WHERE id_veterinaire = :id');
        $suppression->execute([':id' => (int) $idVeterinaire]);
        $ajout = $this->db->prepare(
            'INSERT INTO veto_specialite (id_veterinaire, id_specialite) VALUES (:id_veterinaire, :id_specialite)'
        );
        foreach ($specialiteIds as $idSpecialite) {
            $ajout->execute([
                ':id_veterinaire' => (int) $idVeterinaire,
                ':id_specialite' => $idSpecialite,
            ]);
        }
    }

    /**
     * @param array<string,string> $erreurs
     * @param array<string,string> $donnees
     */
    private function rendreMotDePasse(array $erreurs, array $donnees = []): void
    {
        $this->app->render('profil/change_password', ['erreurs' => $erreurs, 'donnees' => $donnees, 'csrf_token' => $this->csrfToken(), 'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Profil', 'url' => 'profil'], ['libelle' => 'Mot de passe']]]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('auth_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('auth_csrf_token', $token);
        }
        return $token;
    }

    /** @return array<string,string> */
    private function validerCsrf(string $token): array
    {
        $sessionToken = $this->session->get('auth_csrf_token', '');
        return is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token) ? [] : ['general' => 'Le formulaire a expiré. Rechargez la page et réessayez.'];
    }
}
