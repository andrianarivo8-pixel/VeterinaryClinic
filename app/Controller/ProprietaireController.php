<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Proprietaire;
use App\Utils\ActionJournal;
use App\Utils\FlashMessages;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class ProprietaireController
{
    public const PAR_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    private FlashMessages $flashMessages;
    private ActionJournal $journal;

    public function __construct(Engine $app, SimplePdo $db, FlashMessages $flashMessages, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->flashMessages = $flashMessages;
        $this->journal = new ActionJournal($db, $session);
    }

    public function testCreation(): void
    {
        $donnees = [
            'nom' => 'Rabe',
            'prenom' => 'Toky',
            'telephone' => '0349876543',
            'adresse' => 'Antananarivo',
            'mail' => 'toky@gmail.com'
        ];

        $proprietaire = new Proprietaire($this->db);

        $id = $proprietaire->creer($donnees);
        $this->journal->enregistrer('CREATION', 'proprietaires', $id, 'Propriétaire créé.');

        echo "Propriétaire créé avec succès ! ID : " . $id;
    }

    public function testModification(): void
    {
        $donnees = [
            'nom' => 'Rabe',
            'prenom' => 'Toky',
            'telephone' => '0340000000',
            'adresse' => 'Antananarivo',
            'mail' => 'toky@gmail.com'
        ];

        $proprietaire = new Proprietaire($this->db);

        $resultat = $proprietaire->modifier(4, $donnees);
        if ($resultat) {
            $this->journal->enregistrer('MODIFICATION', 'proprietaires', 4, 'Propriétaire modifié.');
        }

        echo $resultat
            ? "Modification réussie !"
            : "Échec de la modification.";
    }

    public function formulaireCreation(): void
    {
        $this->app->phpView()->render('proprietaires/formulaire', [
            'titre' => 'Nouveau propriétaire',
            'action' => '/proprietaires/enregistrer',
            'proprietaire' => [
                'nom' => '',
                'prenom' => '',
                'telephone' => '',
                'adresse' => '',
                'mail' => ''
            ],
            'erreurs' => []
        ]);
    }

    public function enregistrer(): void
    {
        $donnees = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'adresse' => trim($_POST['adresse'] ?? ''),
            'mail' => trim($_POST['mail'] ?? '')
        ];

        $erreurs = [];

        if (empty($donnees['nom'])) {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        if (empty($donnees['prenom'])) {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }

        if (empty($donnees['telephone'])) {
            $erreurs['telephone'] = 'Le téléphone est obligatoire.';
        }

        if (empty($donnees['mail'])) {
            $erreurs['mail'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($donnees['mail'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['mail'] = "L'adresse e-mail n'est pas valide.";
        }

        if (!empty($erreurs)) {
            $this->app->phpView()->render('proprietaires/formulaire', [
                'titre' => 'Nouveau propriétaire',
                'action' => '/proprietaires/enregistrer',
                'proprietaire' => $donnees,
                'erreurs' => $erreurs
            ]);

            return;
        }
        $proprietaire = new Proprietaire($this->db);
        $id = $proprietaire->creer($donnees);
        $this->journal->enregistrer('CREATION', 'proprietaires', $id, 'Propriétaire créé.');

        $this->flashMessages->success('Propriétaire ajouté avec succès !');
        $this->app->redirect('/proprietaires');
    }

    public function formulaireModification($id): void
    {
        $proprietaireModel = new Proprietaire($this->db);
        $proprietaire = $proprietaireModel->trouver((int)$id);

        if (!$proprietaire) {
            $this->app->notFound();
            return;
        }

        $this->app->phpView()->render('proprietaires/formulaire', [
            'titre' => 'Modifier un propriétaire',
            'action' => '/proprietaires/' . $id . '/modifier',
            'proprietaire' => [
                'nom' => $proprietaire->nom,
                'prenom' => $proprietaire->prenom,
                'telephone' => $proprietaire->telephone,
                'adresse' => $proprietaire->adresse,
                'mail' => $proprietaire->mail
            ],
            'erreurs' => []
        ]);
    }

    public function mettreAJour($id): void
    {
        $donnees = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'adresse' => trim($_POST['adresse'] ?? ''),
            'mail' => trim($_POST['mail'] ?? ''),
        ];
        $erreurs = [];

        if (empty($donnees['nom'])) {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        if (empty($donnees['prenom'])) {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }

        if (empty($donnees['telephone'])) {
            $erreurs['telephone'] = 'Le téléphone est obligatoire.';
        }

        if (empty($donnees['mail'])) {
            $erreurs['mail'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($donnees['mail'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['mail'] = "L'adresse e-mail n'est pas valide.";
        }

        if (!empty($erreurs)) {
            $this->app->phpView()->render('proprietaires/formulaire', [
                'titre' => 'Modifier un propriétaire',
                'action' => '/proprietaires/' . $id . '/modifier',
                'proprietaire' => $donnees,
                'erreurs' => $erreurs
            ]);
            return;
        }

        $idProprietaire = (int) $id;
        $proprietaire = new Proprietaire($this->db);
        if ($proprietaire->trouver($idProprietaire) === null) {
            $this->app->notFound();
            return;
        }
        if (!$proprietaire->modifier($idProprietaire, $donnees)) {
            $this->flashMessages->error('Impossible de modifier le propriétaire.');
            $this->app->redirect('/proprietaires');
            return;
        }
        $this->journal->enregistrer('MODIFICATION', 'proprietaires', $idProprietaire, 'Propriétaire modifié.');

        $this->flashMessages->success('Propriétaire modifié avec succès !');

        $this->app->redirect('/proprietaires');
    }

    public function lister(): void
    {
        $filtres = $this->extraireParametresListe($this->app->request()->query);
        $modele = new Proprietaire($this->db);
        $total = $modele->compter($filtres['recherche']);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($filtres['page'], $totalPages);
        $proprietaires = $modele->tous($page, $filtres['recherche'], $filtres['tri'], $filtres['ordre'], self::PAR_PAGE);
        $filtres['page'] = $page;

        $this->app->render('proprietaires/liste', [
            'proprietaires' => $proprietaires,
            'recherche' => $filtres['recherche'],
            'tri' => $filtres['tri'],
            'ordre' => $filtres['ordre'],
            'page' => $page,
            'par_page' => self::PAR_PAGE,
            'total' => $total,
            'total_pages' => $totalPages,
            'query_retour' => $this->construireQueryListe($filtres),
            'flash_messages' => $this->flashMessages->consume(),
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Propriétaires'],
            ],
        ]);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $idProprietaire = (int) $id;
        if ($idProprietaire <= 0) {
            $this->app->notFound();
            return;
        }
        $modele = new Proprietaire($this->db);
        $proprietaire = $modele->trouver($idProprietaire);
        if ($proprietaire === null) {
            $this->app->notFound();
            return;
        }
        $filtres = $this->extraireParametresListe($this->app->request()->query);
        $retourQuery = $this->construireQueryListe($filtres);
        $urlListe = 'proprietaires' . ($retourQuery !== '' ? '?' . $retourQuery : '');

        $this->app->render('proprietaires/detail', [
            'proprietaire' => $proprietaire,
            'animaux' => $modele->animaux($idProprietaire),
            'retour_query' => $retourQuery,
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Propriétaires', 'url' => $urlListe],
                ['libelle' => trim((string) $proprietaire->prenom . ' ' . (string) $proprietaire->nom)],
            ],
        ]);
    }

    /** @return array{recherche:string, tri:string, ordre:string, page:int} */
    private function extraireParametresListe(Collection $query): array
    {
        $recherche = trim((string) ($query['q'] ?? ''));
        $triBrut = (string) ($query['tri'] ?? 'nom');
        $tri = in_array($triBrut, Proprietaire::COLONNES_TRI, true) ? $triBrut : 'nom';
        $ordreBrut = strtoupper((string) ($query['ordre'] ?? 'ASC'));
        $ordre = $ordreBrut === 'DESC' ? 'DESC' : 'ASC';
        $page = max(1, (int) ($query['page'] ?? 1));
        return ['recherche' => $recherche, 'tri' => $tri, 'ordre' => $ordre, 'page' => $page];
    }

    /** @param array{recherche:string, tri:string, ordre:string, page:int} $filtres */
    private function construireQueryListe(array $filtres): string
    {
        $params = [];
        if ($filtres['recherche'] !== '') { $params['q'] = $filtres['recherche']; }
        if ($filtres['tri'] !== 'nom') { $params['tri'] = $filtres['tri']; }
        if ($filtres['ordre'] !== 'ASC') { $params['ordre'] = $filtres['ordre']; }
        if ($filtres['page'] > 1) { $params['page'] = $filtres['page']; }
        return http_build_query($params);
    }
    public function archiver($id): void
    {
        $id = (int) $id;

        if ($id <= 0) {
            $this->app->notFound();
            return;
        }

        $proprietaire = new Proprietaire($this->db);
        if (!$proprietaire->archiver($id)) {
            $this->app->notFound();
            return;
        }
        $this->journal->enregistrer('ARCHIVAGE', 'proprietaires', $id, 'Propriétaire archivé.');

        $this->app->redirect('/proprietaires');
    }
}