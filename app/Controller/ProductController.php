<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use App\Utils\ActionJournal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use Throwable;

class ProductController
{
    private const PAR_PAGE = 10;
    private Engine $app;
    private SimplePdo $db;
    private ActionJournal $journal;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->journal = new ActionJournal($db, $session);
    }

    public function lister(): void
    {
        $query = $this->app->request()->query;
        $recherche = trim((string) ($query['q'] ?? ''));
        $stockFaible = (string) ($query['stock_faible'] ?? '') === '1';
        $page = max(1, (int) ($query['page'] ?? 1));
        $modele = new Product($this->db);
        $total = $modele->compter($recherche, $stockFaible);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($page, $totalPages);
        $this->app->render('produits/liste', [
            'produits' => $modele->tous($page, $recherche, $stockFaible),
            'recherche' => $recherche,
            'stock_faible' => $stockFaible,
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Produits']],
        ]);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $produit = (new Product($this->db))->trouver((int) $id);
        if ($produit === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('produits/detail', [
            'produit' => $produit,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Produits', 'url' => 'produits'], ['libelle' => 'Détail']],
        ]);
    }

    public function formulaireCreation(): void
    {
        $this->rendreFormulaire('Nouveau produit', ['stock' => '0', 'prix_unitaire' => '0']);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        $produit = (new Product($this->db))->trouver((int) $id);
        if ($produit === null) {
            $this->app->notFound();
            return;
        }
        $this->rendreFormulaire('Modifier le produit', $produit->donnees());
    }

    public function enregistrer(): void
    {
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Nouveau produit', $donnees, $erreurs);
            return;
        }
        try {
            $id = (new Product($this->db))->creer($donnees);
        } catch (Throwable $exception) {
            $this->rendreFormulaire('Nouveau produit', $donnees, ['general' => 'Impossible d’enregistrer le produit.']);
            return;
        }
        $this->journal->enregistrer('CREATION', 'produits', $id, 'Produit créé.');
        $this->app->redirect('/produits/' . $id);
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $idProduit = (int) $id;
        $modele = new Product($this->db);
        if ($modele->trouver($idProduit) === null) {
            $this->app->notFound();
            return;
        }
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $donnees['id_produit'] = $idProduit;
            $this->rendreFormulaire('Modifier le produit', $donnees, $erreurs);
            return;
        }
        if (!$modele->modifier($idProduit, $donnees)) {
            $this->rendreFormulaire('Modifier le produit', $donnees, ['general' => 'Impossible de modifier ce produit.']);
            return;
        }
        $this->journal->enregistrer('MODIFICATION', 'produits', $idProduit, 'Produit modifié.');
        $this->app->redirect('/produits/' . $idProduit);
    }

    /** @return array<string,string> */
    private function donneesRequete(): array
    {
        $data = $this->app->request()->data;
        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'prix_unitaire' => trim((string) ($data['prix_unitaire'] ?? '')),
            'stock' => trim((string) ($data['stock'] ?? '')),
        ];
    }

    /**
     * @param array<string,string> $donnees
     * @return array<string,string>
     */
    private function valider(array $donnees): array
    {
        $erreurs = [];
        if ($donnees['nom'] === '') {
            $erreurs['nom'] = 'Le nom du produit est obligatoire.';
        }
        if (!ctype_digit($donnees['prix_unitaire']) || (int) $donnees['prix_unitaire'] < 0) {
            $erreurs['prix_unitaire'] = 'Le prix doit être un entier positif ou nul.';
        }
        if (!ctype_digit($donnees['stock']) || (int) $donnees['stock'] < 0) {
            $erreurs['stock'] = 'Le stock doit être un entier positif ou nul.';
        }
        return $erreurs;
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<string,string> $erreurs
     */
    private function rendreFormulaire(string $titre, array $donnees, array $erreurs = []): void
    {
        $this->app->render('produits/formulaire', [
            'titre' => $titre,
            'action' => isset($donnees['id_produit']) ? '/produits/' . (int) $donnees['id_produit'] . '/modifier' : '/produits/enregistrer',
            'produit' => $donnees,
            'erreurs' => $erreurs,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Produits', 'url' => 'produits'], ['libelle' => $titre]],
        ]);
    }
}
