<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Proprietaire;
use flight\database\SimplePdo;
use flight\Engine;

class ProprietaireController
{
    private $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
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
        $proprietaire->creer($donnees);

        $this->app->redirect('/proprietaires');
    }

    //en attente de la méthode trouver($id)
    /* public function formulaireModification($id): void
    {
        $proprietaireModel = new Proprietaire($this->db);
        $proprietaire = $proprietaireModel->trouver($id);

        if (!$proprietaire) {
            $this->app->notFound();
            return;
        }

        $this->app->phpView()->render('proprietaires/formulaire', [
            'titre' => 'Modifier un propriétaire',
            'action' => '/proprietaires/' . $id . '/modifier',
            'proprietaire' => $proprietaire,
            'erreurs' => []
        ]);
    }*/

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

        $proprietaire = new Proprietaire($this->db);
        $proprietaire->modifier($id, $donnees);

        $this->app->redirect('/proprietaires');
    }
}