<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Utils\ActionJournal;
use App\Utils\FlashMessages;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;

class UtilisateurController
{
    private const PAR_PAGE = 10;

    private Engine $app;
    private SimplePdo $db;
    private FlashMessages $flashMessages;
    private Session $session;
    private ActionJournal $journal;

    public function __construct(Engine $app, SimplePdo $db, FlashMessages $flashMessages, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->flashMessages = $flashMessages;
        $this->session = $session;
        $this->journal = new ActionJournal($db, $session);
    }

    public function lister(): void
    {
        $query = $this->app->request()->query;
        $recherche = trim((string) ($query['q'] ?? ''));
        $statut = (string) ($query['statut'] ?? '');
        if (!in_array($statut, Utilisateur::STATUTS, true)) {
            $statut = '';
        }
        $page = max(1, (int) ($query['page'] ?? 1));
        $modele = new Utilisateur($this->db);
        $total = $modele->compterAdmin($recherche, $statut);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($page, $totalPages);
        $queryRetour = http_build_query(array_filter([
            'q' => $recherche !== '' ? $recherche : null,
            'statut' => $statut !== '' ? $statut : null,
            'page' => $page > 1 ? $page : null,
        ], static fn ($value): bool => $value !== null));

        $this->app->render('utilisateurs/liste', [
            'utilisateurs' => $modele->utilisateursAdmin($page, $recherche, $statut, self::PAR_PAGE),
            'recherche' => $recherche,
            'statut_filtre' => $statut,
            'statuts' => Utilisateur::STATUTS,
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'query_retour' => $queryRetour,
            'flash_messages' => $this->flashMessages->consume(),
            'active_menu' => 'utilisateurs',
            'fil_ariane' => [
                ['libelle' => 'Administration'],
                ['libelle' => 'Utilisateurs'],
            ],
        ]);
    }

    public function formulaireCreation(): void
    {
        $this->rendreFormulaire('Créer un utilisateur', [
            'nom' => '',
            'prenom' => '',
            'mail' => '',
            'telephone' => '',
            'mdp' => '',
            'confirmation' => '',
            'statut' => 'ACTIF',
            'roles' => [],
        ]);
    }

    public function enregistrer(): void
    {
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees, null);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Créer un utilisateur', $donnees, $erreurs);
            return;
        }

        $modele = new Utilisateur($this->db);
        if ($modele->mailExiste($donnees['mail'])) {
            $this->rendreFormulaire('Créer un utilisateur', $donnees, [
                'mail' => 'Cette adresse e-mail est déjà utilisée.',
            ]);
            return;
        }

        try {
            $id = $modele->creerPourAdmin($this->donneesPourModele($donnees), $donnees['roles']);
        } catch (DomainException $exception) {
            $this->rendreFormulaire('Créer un utilisateur', $donnees, ['general' => $exception->getMessage()]);
            return;
        } catch (PDOException $exception) {
            $this->rendreFormulaire('Créer un utilisateur', $donnees, [
                'general' => 'Impossible de créer le compte. Vérifiez les informations et réessayez.',
            ]);
            return;
        }

        $this->journal->enregistrer('CREATION', 'utilisateurs', $id, 'Compte créé par un administrateur.');
        $this->flashMessages->success('Le compte utilisateur a été créé.');
        $this->app->redirect('/utilisateurs/' . $id);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $utilisateur = (new Utilisateur($this->db))->trouverAdmin((int) $id);
        if ($utilisateur === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('utilisateurs/detail', [
            'utilisateur' => $utilisateur,
            'flash_messages' => $this->flashMessages->consume(),
            'active_menu' => 'utilisateurs',
            'fil_ariane' => [
                ['libelle' => 'Administration', 'url' => 'utilisateurs'],
                ['libelle' => 'Utilisateurs', 'url' => 'utilisateurs'],
                ['libelle' => trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])],
            ],
        ]);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        $utilisateur = (new Utilisateur($this->db))->trouverAdmin((int) $id);
        if ($utilisateur === null) {
            $this->app->notFound();
            return;
        }
        $donnees = [
            'id_utilisateur' => (int) $utilisateur['id_utilisateur'],
            'nom' => $utilisateur['nom'],
            'prenom' => $utilisateur['prenom'],
            'mail' => $utilisateur['mail'],
            'telephone' => $utilisateur['telephone'] ?? '',
            'mdp' => '',
            'confirmation' => '',
            'statut' => $utilisateur['statut'],
            'roles' => array_column($utilisateur['roles'], 'id_role'),
        ];
        $this->rendreFormulaire('Modifier un utilisateur', $donnees);
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $idUtilisateur = (int) $id;
        $modele = new Utilisateur($this->db);
        $utilisateur = $modele->trouverAdmin($idUtilisateur);
        if ($utilisateur === null) {
            $this->app->notFound();
            return;
        }

        $donnees = $this->donneesRequete();
        $donnees['id_utilisateur'] = $idUtilisateur;
        $erreurs = $this->valider($donnees, $idUtilisateur);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Modifier un utilisateur', $donnees, $erreurs);
            return;
        }
        if ($modele->mailExiste($donnees['mail'], $idUtilisateur)) {
            $this->rendreFormulaire('Modifier un utilisateur', $donnees, [
                'mail' => 'Cette adresse e-mail est déjà utilisée.',
            ]);
            return;
        }

        try {
            if (!$modele->modifierPourAdmin(
                $idUtilisateur,
                $this->donneesPourModele($donnees),
                $donnees['roles']
            )) {
                $this->app->notFound();
                return;
            }
        } catch (DomainException $exception) {
            $this->rendreFormulaire('Modifier un utilisateur', $donnees, ['general' => $exception->getMessage()]);
            return;
        } catch (PDOException $exception) {
            $this->rendreFormulaire('Modifier un utilisateur', $donnees, [
                'general' => 'Impossible de modifier le compte. Vérifiez les informations et réessayez.',
            ]);
            return;
        }

        $this->journal->enregistrer(
            'MODIFICATION',
            'utilisateurs',
            $idUtilisateur,
            'Informations, rôles ou statut modifiés par un administrateur.'
        );
        $this->flashMessages->success('Le compte utilisateur a été modifié.');
        $this->app->redirect('/utilisateurs/' . $idUtilisateur);
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<string,string> $erreurs
     */
    private function rendreFormulaire(string $titre, array $donnees, array $erreurs = []): void
    {
        $id = (int) ($donnees['id_utilisateur'] ?? 0);
        $this->app->render('utilisateurs/formulaire', [
            'title' => $titre . ' — Docteur Pet',
            'titre' => $titre,
            'action' => $id > 0 ? '/utilisateurs/' . $id . '/modifier' : '/utilisateurs/enregistrer',
            'utilisateur' => $donnees,
            'roles_disponibles' => (new Utilisateur($this->db))->rolesDisponibles(),
            'statuts' => Utilisateur::STATUTS,
            'erreurs' => $erreurs,
            'csrf_token' => $this->csrfToken(),
            'active_menu' => 'utilisateurs',
            'fil_ariane' => [
                ['libelle' => 'Administration', 'url' => 'utilisateurs'],
                ['libelle' => 'Utilisateurs', 'url' => 'utilisateurs'],
                ['libelle' => $titre],
            ],
        ]);
    }

    /**
     * @return array{nom:string,prenom:string,mail:string,telephone:string,mdp:string,confirmation:string,statut:string,roles:array<int,int>,roles_invalides:bool,csrf_token:string,id_utilisateur?:int}
     */
    private function donneesRequete(): array
    {
        $data = $this->app->request()->data;
        $rolesBruts = $data['roles'] ?? [];
        $roles = [];
        $rolesInvalides = !is_array($rolesBruts);
        if (is_array($rolesBruts)) {
            foreach ($rolesBruts as $role) {
                if (!is_scalar($role) || !ctype_digit((string) $role) || (int) $role <= 0) {
                    $rolesInvalides = true;
                    continue;
                }
                $roles[] = (int) $role;
            }
        }
        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'mail' => trim((string) ($data['mail'] ?? '')),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'mdp' => (string) ($data['mdp'] ?? ''),
            'confirmation' => (string) ($data['confirmation'] ?? ''),
            'statut' => strtoupper(trim((string) ($data['statut'] ?? ''))),
            'roles' => array_values(array_unique($roles)),
            'roles_invalides' => $rolesInvalides,
            'csrf_token' => (string) ($data['csrf_token'] ?? ''),
        ];
    }

    /**
     * @param array<string,mixed> $donnees
     * @return array<string,string>
     */
    private function valider(array $donnees, ?int $id): array
    {
        $erreurs = $this->validerCsrf((string) $donnees['csrf_token']);
        foreach (['nom' => 'Le nom est obligatoire.', 'prenom' => 'Le prénom est obligatoire.'] as $champ => $message) {
            if ($donnees[$champ] === '') {
                $erreurs[$champ] = $message;
            }
        }
        if (filter_var($donnees['mail'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['mail'] = 'L’adresse e-mail est invalide.';
        }
        if (
            $donnees['telephone'] !== ''
            && preg_match('/^[0-9+() .-]{6,30}$/', $donnees['telephone']) !== 1
        ) {
            $erreurs['telephone'] = 'Le numéro de téléphone est invalide.';
        }
        if (!in_array($donnees['statut'], Utilisateur::STATUTS, true)) {
            $erreurs['statut'] = 'Sélectionnez un statut valide.';
        }
        if ($donnees['roles_invalides']) {
            $erreurs['roles'] = 'La sélection des rôles est invalide.';
        }
        if ($donnees['statut'] === 'ACTIF' && $donnees['roles'] === []) {
            $erreurs['roles'] = 'Un compte actif doit avoir au moins un rôle.';
        }

        if ($id === null && strlen($donnees['mdp']) < 8) {
            $erreurs['mdp'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($donnees['mdp'] !== '' && strlen($donnees['mdp']) < 8) {
            $erreurs['mdp'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($id === null && $donnees['mdp'] !== $donnees['confirmation']) {
            $erreurs['confirmation'] = 'Les mots de passe ne correspondent pas.';
        } elseif ($donnees['mdp'] !== '' && $donnees['mdp'] !== $donnees['confirmation']) {
            $erreurs['confirmation'] = 'Les mots de passe ne correspondent pas.';
        }
        return $erreurs;
    }

    /** @return array<string,string> */
    private function validerCsrf(string $token): array
    {
        $sessionToken = $this->session->get('auth_csrf_token', '');
        return is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token)
            ? []
            : ['general' => 'Le formulaire a expiré. Rechargez la page et réessayez.'];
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

    /**
     * @param array<string,mixed> $donnees
     * @return array{nom:string,prenom:string,mail:string,telephone:string,mdp:string,statut:string}
     */
    private function donneesPourModele(array $donnees): array
    {
        return [
            'nom' => (string) $donnees['nom'],
            'prenom' => (string) $donnees['prenom'],
            'mail' => (string) $donnees['mail'],
            'telephone' => (string) $donnees['telephone'],
            'mdp' => (string) $donnees['mdp'],
            'statut' => (string) $donnees['statut'],
        ];
    }
}
