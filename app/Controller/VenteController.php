<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Vente;
use App\Utils\ActionJournal;
use App\Utils\FlashMessages;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use Throwable;

class VenteController
{
    private const PAR_PAGE = 10;
    private ActionJournal $journal;

    public function __construct(
        private Engine $app,
        private SimplePdo $db,
        private FlashMessages $flashMessages,
        Session $session
    ) {
        $this->journal = new ActionJournal($db, $session);
    }

    public function lister(): void
    {
        $query = $this->app->request()->query;
        $recherche = trim((string) ($query['q'] ?? ''));
        $page = max(1, (int) ($query['page'] ?? 1));
        $modele = new Vente($this->db);
        $total = $modele->compter($recherche);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($page, $totalPages);

        $this->app->render('ventes/liste', [
            'ventes' => $modele->tous($page, $recherche, self::PAR_PAGE),
            'recherche' => $recherche,
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'flash_messages' => $this->flashMessages->consume(),
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Ventes'],
            ],
        ]);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $vente = (new Vente($this->db))->trouver((int) $id);
        if ($vente === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('ventes/detail', [
            'vente' => $vente,
            'flash_messages' => $this->flashMessages->consume(),
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Ventes', 'url' => 'ventes'],
                ['libelle' => 'Vente #' . $vente->id()],
            ],
        ]);
    }

    public function formulaireCreation(): void
    {
        $this->rendreFormulaire('Nouvelle vente', [
            'id_proprietaire' => '',
            'lignes' => [['id_produit' => '', 'quantite' => '1']],
        ]);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        $modele = new Vente($this->db);
        $vente = $modele->trouver((int) $id);
        if ($vente === null) {
            $this->app->notFound();
            return;
        }
        $donnees = $vente->donnees();
        $donnees['lignes'] = array_map(
            static fn (array $ligne): array => [
                'id_produit' => (string) $ligne['id_produit'],
                'quantite' => (string) $ligne['quantite'],
            ],
            $vente->lignes
        );
        $this->rendreFormulaire('Modifier la vente', $donnees);
    }

    public function enregistrer(): void
    {
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Nouvelle vente', $donnees, $erreurs);
            return;
        }

        try {
            $id = (new Vente($this->db))->creer($donnees);
        } catch (DomainException $exception) {
            $this->rendreFormulaire('Nouvelle vente', $donnees, ['general' => $exception->getMessage()]);
            return;
        } catch (Throwable $exception) {
            $this->rendreFormulaire('Nouvelle vente', $donnees, [
                'general' => 'Impossible d’enregistrer la vente. Vérifiez les données et réessayez.',
            ]);
            return;
        }

        $this->journal->enregistrer('CREATION', 'ventes', $id, 'Vente créée.');
        $this->flashMessages->success('Vente enregistrée avec succès.');
        $this->app->redirect('/ventes/' . $id);
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $idVente = (int) $id;
        $modele = new Vente($this->db);
        if ($modele->trouver($idVente) === null) {
            $this->app->notFound();
            return;
        }

        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $donnees['id_vente'] = $idVente;
            $this->rendreFormulaire('Modifier la vente', $donnees, $erreurs);
            return;
        }

        try {
            if (!$modele->modifier($idVente, $donnees)) {
                $this->app->notFound();
                return;
            }
        } catch (DomainException $exception) {
            $donnees['id_vente'] = $idVente;
            $this->rendreFormulaire('Modifier la vente', $donnees, ['general' => $exception->getMessage()]);
            return;
        } catch (Throwable $exception) {
            $donnees['id_vente'] = $idVente;
            $this->rendreFormulaire('Modifier la vente', $donnees, [
                'general' => 'Impossible de modifier la vente. Vérifiez les données et réessayez.',
            ]);
            return;
        }

        $this->journal->enregistrer('MODIFICATION', 'ventes', $idVente, 'Vente modifiée.');
        $this->flashMessages->success('Vente modifiée avec succès.');
        $this->app->redirect('/ventes/' . $idVente);
    }

    /** @return array<string,mixed> */
    private function donneesRequete(): array
    {
        $data = $this->app->request()->data;
        $lignesBrutes = $data['lignes'] ?? [];
        $lignes = [];
        if (is_array($lignesBrutes)) {
            foreach ($lignesBrutes as $ligne) {
                if (!is_array($ligne)) {
                    $lignes[] = ['id_produit' => '', 'quantite' => ''];
                    continue;
                }
                $lignes[] = [
                    'id_produit' => is_scalar($ligne['id_produit'] ?? null)
                        ? trim((string) $ligne['id_produit'])
                        : '',
                    'quantite' => is_scalar($ligne['quantite'] ?? null)
                        ? trim((string) $ligne['quantite'])
                        : '',
                ];
            }
        }
        return [
            'id_proprietaire' => is_scalar($data['id_proprietaire'] ?? null)
                ? trim((string) ($data['id_proprietaire'] ?? ''))
                : '',
            'lignes' => $lignes,
            'lignes_invalides' => !is_array($lignesBrutes),
        ];
    }

    /**
     * @param array<string,mixed> $donnees
     * @return array<string,string>
     */
    private function valider(array $donnees): array
    {
        $erreurs = [];
        $modele = new Vente($this->db);
        $idProprietaire = (string) ($donnees['id_proprietaire'] ?? '');
        if ($idProprietaire !== '' && (!ctype_digit($idProprietaire) || !$modele->proprietaireExiste((int) $idProprietaire))) {
            $erreurs['id_proprietaire'] = 'Sélectionnez un propriétaire valide.';
        }

        if (($donnees['lignes_invalides'] ?? false) === true) {
            $erreurs['lignes.general'] = 'Les lignes de vente reçues sont invalides.';
        }
        $lignes = $donnees['lignes'] ?? [];
        if (!is_array($lignes) || $lignes === []) {
            $erreurs['lignes.general'] = 'Ajoutez au moins un produit à la vente.';
            return $erreurs;
        }
        $produitsSelectionnes = [];
        foreach ($lignes as $index => $ligne) {
            if (!is_array($ligne)) {
                $erreurs['lignes.' . $index] = 'Cette ligne est invalide.';
                continue;
            }
            $idProduit = (string) ($ligne['id_produit'] ?? '');
            $quantite = (string) ($ligne['quantite'] ?? '');
            if ($idProduit === '' || !ctype_digit($idProduit) || (int) $idProduit <= 0) {
                $erreurs['lignes.' . $index] = 'Sélectionnez un produit pour chaque ligne.';
                continue;
            }
            if (isset($produitsSelectionnes[$idProduit])) {
                $erreurs['lignes.' . $index] = 'Chaque produit ne peut apparaître qu’une seule fois.';
            }
            $produitsSelectionnes[$idProduit] = true;
            if (!ctype_digit($quantite) || (int) $quantite <= 0) {
                $erreurs['lignes.' . $index] = 'La quantité doit être un entier supérieur à zéro.';
            }
        }
        return $erreurs;
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<string,string> $erreurs
     */
    private function rendreFormulaire(string $titre, array $donnees, array $erreurs = []): void
    {
        if (($donnees['lignes'] ?? []) === []) {
            $donnees['lignes'] = [['id_produit' => '', 'quantite' => '1']];
        }
        $modele = new Vente($this->db);
        $id = (int) ($donnees['id_vente'] ?? 0);
        $this->app->render('ventes/formulaire', [
            'titre' => $titre,
            'action' => $id > 0 ? '/ventes/' . $id . '/modifier' : '/ventes/enregistrer',
            'vente' => $donnees,
            'produits' => $modele->produits(),
            'proprietaires' => $modele->proprietaires(),
            'erreurs' => $erreurs,
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Ventes', 'url' => 'ventes'],
                ['libelle' => $titre],
            ],
        ]);
    }
}
