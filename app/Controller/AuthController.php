<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Utils\Config;
use App\Utils\ActionJournal;
use App\Utils\FlashMessages;
use App\Utils\Authorization;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;

/**
 * Authentication pages and the small session contract used by the future
 * authentication middleware.
 */
class AuthController
{
    private ActionJournal $journal;

    private const SESSION_USER_ID = 'auth_user_id';
    private const SESSION_USER = 'auth_user';
    private const SESSION_EXPIRES_AT = 'auth_expires_at';
    private const SESSION_CSRF = 'auth_csrf_token';
    private const SESSION_LOGIN_ATTEMPTS = 'auth_login_attempts';

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    /** @var FlashMessages */
    private $flashMessages;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        Config $config,
        FlashMessages $flashMessages
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
        $this->flashMessages = $flashMessages;
        $this->journal = new ActionJournal($db, $session);
    }

    public function formulaireInscription(): void
    {
        $this->renderForm('auth/inscription', 'Inscription — Docteur Pet');
    }

    public function accueil(): void
    {
        $destination = $this->estConnecte()
            ? $this->destinationSelonRole()
            : $this->config->baseUrl() . 'connexion';
        $this->app->redirect($destination);
    }

    public function inscrire(): void
    {
        $donnees = $this->donneesRequete();
        $erreurs = $this->validerInscription($donnees);

        if ($erreurs !== []) {
            $this->renderForm('auth/inscription', 'Inscription — Docteur Pet', $erreurs, $donnees);
            return;
        }

        $mail = strtolower($donnees['mail']);
        if ($this->mailExiste($mail)) {
            $this->renderForm(
                'auth/inscription',
                'Inscription — Docteur Pet',
                ['mail' => 'Cette adresse e-mail est déjà utilisée.'],
                $donnees
            );
            return;
        }

        try {
            $this->db->beginTransaction();
            $this->db->runQuery(
                'INSERT INTO utilisateurs (nom, prenom, mail, mdp, statut) VALUES (?, ?, ?, ?, ?)',
                [$donnees['nom'], $donnees['prenom'], $mail, password_hash($donnees['mdp'], PASSWORD_DEFAULT), 'EN_ATTENTE']
            );
            $idUtilisateur = (int) $this->db->lastInsertId();
            $this->journal->enregistrer(
                'INSCRIPTION',
                'utilisateurs',
                $idUtilisateur,
                'Compte utilisateur créé.',
                $idUtilisateur
            );
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->renderForm(
                'auth/inscription',
                'Inscription — Docteur Pet',
                ['general' => 'Impossible de créer le compte pour le moment.'],
                $donnees
            );
            return;
        }

        $this->flashMessages->success(
            'Votre compte a été créé. Un administrateur doit lui attribuer un rôle et l’activer avant votre première connexion.'
        );
        $this->app->redirect($this->config->baseUrl() . 'connexion');
    }

    public function formulaireConnexion(): void
    {
        $this->renderForm('auth/connexion', 'Connexion — Docteur Pet');
    }

    public function connecter(): void
    {
        $donnees = $this->donneesRequete();
        $mail = strtolower($donnees['mail']);

        $csrfErrors = $this->validerCsrf($donnees['csrf_token']);
        if ($csrfErrors !== []) {
            $this->renderForm('auth/connexion', 'Connexion — Docteur Pet', $csrfErrors, ['mail' => $mail]);
            return;
        }

        if ($this->connexionBloquee()) {
            $this->renderForm('auth/connexion', 'Connexion — Docteur Pet', [
                'general' => 'Trop de tentatives. Réessayez dans quelques minutes.',
            ], ['mail' => $mail]);
            return;
        }

        $utilisateur = $this->db->fetchRow(
            'SELECT id_utilisateur, nom, prenom, mail, mdp, statut FROM utilisateurs WHERE mail = ?',
            [$mail]
        );
        $utilisateurData = $utilisateur instanceof Collection ? $utilisateur->getData() : null;

        if ($utilisateurData === null || !password_verify($donnees['mdp'], (string) ($utilisateurData['mdp'] ?? ''))) {
            $this->enregistrerEchecConnexion();
            $this->renderForm('auth/connexion', 'Connexion — Docteur Pet', [
                'general' => 'E-mail ou mot de passe incorrect.',
            ], ['mail' => $mail]);
            return;
        }

        if (!(new Utilisateur($this->db))->statutPeutSeConnecter((int) $utilisateurData['id_utilisateur'])) {
            $message = strtoupper((string) ($utilisateurData['statut'] ?? '')) === 'SUSPENDU'
                ? 'Ce compte est suspendu. Contactez un administrateur.'
                : 'Ce compte attend l’attribution d’un rôle et son activation par un administrateur.';
            $this->renderForm('auth/connexion', 'Connexion — Docteur Pet', [
                'general' => $message,
            ], ['mail' => $mail]);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set(self::SESSION_USER_ID, (int) $utilisateurData['id_utilisateur']);
        $this->session->set(self::SESSION_USER, [
            'nom' => (string) $utilisateurData['nom'],
            'prenom' => (string) $utilisateurData['prenom'],
            'mail' => (string) $utilisateurData['mail'],
        ]);
        $this->session->set(self::SESSION_EXPIRES_AT, time() + $this->dureeSession());
        $this->session->delete(self::SESSION_LOGIN_ATTEMPTS);
        $this->journal->enregistrer(
            'CONNEXION',
            'utilisateurs',
            (int) $utilisateurData['id_utilisateur'],
            'Connexion réussie.'
        );

        $this->app->redirect($this->destinationSelonRole());
    }

    public function deconnecter(): void
    {
        $idUtilisateur = $this->session->get(self::SESSION_USER_ID);
        if (is_int($idUtilisateur) || is_numeric($idUtilisateur)) {
            $this->journal->enregistrer(
                'DECONNEXION',
                'utilisateurs',
                (int) $idUtilisateur,
                'Déconnexion.'
            );
        }
        $this->session->clear()->regenerate(true);
        $this->app->redirect($this->config->baseUrl() . 'connexion');
    }

    /** Returns false and clears the session when the idle/authentication lifetime is over. */
    public function estConnecte(): bool
    {
        $userId = $this->session->get(self::SESSION_USER_ID);
        $expiresAt = (int) $this->session->get(self::SESSION_EXPIRES_AT, 0);
        if (!is_int($userId) && !is_numeric($userId)) {
            return false;
        }
        if ($expiresAt <= time()) {
            $this->session->clear()->regenerate(true);
            return false;
        }
        if ((int) $userId <= 0 || !(new Utilisateur($this->db))->statutPeutSeConnecter((int) $userId)) {
            $this->session->clear()->regenerate(true);
            return false;
        }
        return true;
    }

    public function csrfToken(): string
    {
        $token = $this->session->get(self::SESSION_CSRF);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_CSRF, $token);
        }
        return $token;
    }

    /** @return array<string,string> */
    private function donneesRequete(): array
    {
        $data = $this->app->request()->data;
        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'mail' => trim((string) ($data['mail'] ?? '')),
            'mdp' => (string) ($data['mdp'] ?? ''),
            'confirmation' => (string) ($data['confirmation'] ?? ''),
            'csrf_token' => (string) ($data['csrf_token'] ?? ''),
        ];
    }

    /**
     * @param array<string,string> $donnees
     * @return array<string,string>
     */
    private function validerInscription(array $donnees): array
    {
        $erreurs = $this->validerCsrf($donnees['csrf_token']);
        foreach (['nom' => 'Le nom est obligatoire.', 'prenom' => 'Le prénom est obligatoire.'] as $champ => $message) {
            if ($donnees[$champ] === '') {
                $erreurs[$champ] = $message;
            }
        }
        if (filter_var($donnees['mail'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['mail'] = 'L’adresse e-mail est invalide.';
        }
        if (strlen($donnees['mdp']) < 8) {
            $erreurs['mdp'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($donnees['mdp'] !== $donnees['confirmation']) {
            $erreurs['confirmation'] = 'Les mots de passe ne correspondent pas.';
        }
        return $erreurs;
    }

    /** @return array<string,string> */
    private function validerCsrf(string $token): array
    {
        $sessionToken = $this->session->get(self::SESSION_CSRF, '');
        return is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token)
            ? []
            : ['general' => 'Le formulaire a expiré. Rechargez la page et réessayez.'];
    }

    private function mailExiste(string $mail): bool
    {
        return $this->db->fetchRow(
            'SELECT id_utilisateur FROM utilisateurs WHERE LOWER(mail) = LOWER(?)',
            [$mail]
        ) !== null;
    }

    private function dureeSession(): int
    {
        return max(300, (int) $this->config->get('session.lifetime', 1800));
    }

    private function destinationSelonRole(): string
    {
        $routesParRole = [
            'ADMINISTRATEUR' => 'veterinaires',
            'VETERINAIRE' => 'consultations',
            'GESTIONNAIRE' => 'dashboard',
            'UTILISATEUR' => 'proprietaires',
        ];
        $role = (new Authorization($this->db, $this->session))->rolePrincipal();
        $route = $routesParRole[$role] ?? 'profil';

        return $this->config->baseUrl() . $route;
    }

    private function connexionBloquee(): bool
    {
        $tentatives = $this->session->get(self::SESSION_LOGIN_ATTEMPTS, []);
        if (!is_array($tentatives)) {
            return false;
        }
        $now = time();
        $tentatives = array_values(array_filter($tentatives, static function ($timestamp) use ($now): bool {
            return is_numeric($timestamp) && (int) $timestamp > $now - 900;
        }));
        $this->session->set(self::SESSION_LOGIN_ATTEMPTS, $tentatives);
        return count($tentatives) >= $this->maxTentatives();
    }

    private function enregistrerEchecConnexion(): void
    {
        $tentatives = $this->session->get(self::SESSION_LOGIN_ATTEMPTS, []);
        if (!is_array($tentatives)) {
            $tentatives = [];
        }
        $tentatives[] = time();
        $this->session->set(self::SESSION_LOGIN_ATTEMPTS, $tentatives);
    }

    private function maxTentatives(): int
    {
        return max(1, (int) $this->config->get('session.login_max_attempts', 5));
    }

    /**
     * @param array<string,string> $erreurs
     * @param array<string,string> $donnees
     */
    private function renderForm(string $vue, string $titre, array $erreurs = [], array $donnees = []): void
    {
        $this->app->render($vue, [
            'title' => $titre,
            'auth_page' => true,
            'erreurs' => $erreurs,
            'donnees' => $donnees,
            'flash_messages' => $this->flashMessages->consume(),
            'csrf_token' => $this->csrfToken(),
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => ''], ['libelle' => $titre]],
        ]);
    }
}
