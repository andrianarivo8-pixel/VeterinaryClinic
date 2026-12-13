<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use App\Utils\ActionJournal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use Throwable;

class AnimalController
{
    public const PAR_PAGE = 10;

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
        $filtres = $this->filtres($this->app->request()->query);
        $modele = new Animal($this->db);
        $total = $modele->compter($filtres['recherche'], $filtres['proprietaire']);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($filtres['page'], $totalPages);

        $this->app->render('animaux/liste', [
            'animaux' => $modele->tous($page, $filtres['recherche'], $filtres['tri'], $filtres['ordre'], self::PAR_PAGE, $filtres['proprietaire']),
            'proprietaires' => $modele->proprietairesPourFiltre(),
            'recherche' => $filtres['recherche'],
            'proprietaire_filtre' => $filtres['proprietaire'],
            'tri' => $filtres['tri'],
            'ordre' => $filtres['ordre'],
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'query_retour' => http_build_query(array_filter([
                'q' => $filtres['recherche'],
                'proprietaire' => $filtres['proprietaire'] > 0 ? $filtres['proprietaire'] : null,
                'tri' => $filtres['tri'] !== 'nom' ? $filtres['tri'] : null,
                'ordre' => $filtres['ordre'] !== 'ASC' ? $filtres['ordre'] : null,
                'page' => $page > 1 ? $page : null,
            ], static fn ($value): bool => $value !== null && $value !== '')),
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => 'proprietaires'],
                ['libelle' => 'Animaux'],
            ],
        ]);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $animal = (new Animal($this->db))->trouver((int) $id);
        if ($animal === null) {
            $this->app->notFound();
            return;
        }
        $modele = new Animal($this->db);
        $this->app->render('animaux/detail', [
            'animal' => $animal,
            'proprietaires' => $modele->proprietairesAssocies($animal->id()),
            'historique' => $modele->historiqueMedical($animal->id()),
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => 'proprietaires'],
                ['libelle' => 'Animaux', 'url' => 'animaux'],
                ['libelle' => (string) $animal->nom],
            ],
        ]);
    }

    public function formulaireCreation(): void
    {
        $this->rendreFormulaire('Nouvel animal', [], []);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        $modele = new Animal($this->db);
        $animal = $modele->trouver((int) $id);
        if ($animal === null) {
            $this->app->notFound();
            return;
        }
        $ids = array_map(
            static fn (array $proprietaire): int => (int) $proprietaire['id_proprietaire'],
            $modele->proprietairesAssocies($animal->id())
        );
        $this->rendreFormulaire('Modifier un animal', $animal->donnees(), $ids);
    }

    public function enregistrer(): void
    {
        $donnees = $this->donneesRequete();
        $ids = $this->idsProprietaires();
        $erreurs = $this->valider($donnees, $ids);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Nouvel animal', $donnees, $ids, $erreurs);
            return;
        }
        try {
            $idAnimal = (new Animal($this->db))->creer($donnees, $ids);
        } catch (Throwable $exception) {
            $this->rendreFormulaire('Nouvel animal', $donnees, $ids, ['general' => 'Impossible d’enregistrer cet animal.']);
            return;
        }
        $this->journal->enregistrer('CREATION', 'animaux', $idAnimal, 'Animal créé.');
        $this->app->redirect('/animaux');
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $idAnimal = (int) $id;
        $modele = new Animal($this->db);
        if ($modele->trouver($idAnimal) === null) {
            $this->app->notFound();
            return;
        }
        $donnees = $this->donneesRequete();
        $ids = $this->idsProprietaires();
        $erreurs = $this->valider($donnees, $ids);
        if ($erreurs !== []) {
            $donnees['id_animal'] = $idAnimal;
            $this->rendreFormulaire('Modifier un animal', $donnees, $ids, $erreurs);
            return;
        }
        try {
            if (!$modele->modifier($idAnimal, $donnees, $ids)) {
                $this->rendreFormulaire('Modifier un animal', $donnees, $ids, ['general' => 'Impossible de modifier cet animal.']);
                return;
            }
        } catch (Throwable $exception) {
            $this->rendreFormulaire('Modifier un animal', $donnees, $ids, ['general' => 'Impossible de modifier cet animal.']);
            return;
        }
        $this->journal->enregistrer('MODIFICATION', 'animaux', $idAnimal, 'Animal modifié.');
        $this->app->redirect('/animaux/' . $idAnimal);
    }

    /** @param string|int $id */
    public function archiver($id): void
    {
        $idAnimal = (int) $id;
        if (!(new Animal($this->db))->archiver($idAnimal)) {
            $this->app->notFound();
            return;
        }
        $this->journal->enregistrer('ARCHIVAGE', 'animaux', $idAnimal, 'Animal archivé.');
        $this->app->redirect('/animaux');
    }

    /** @return array{recherche:string,proprietaire:int,tri:string,ordre:string,page:int} */
    private function filtres(Collection $query): array
    {
        $tri = (string) ($query['tri'] ?? 'nom');
        return [
            'recherche' => trim((string) ($query['q'] ?? '')),
            'proprietaire' => max(0, (int) ($query['proprietaire'] ?? 0)),
            'tri' => in_array($tri, Animal::COLONNES_TRI, true) ? $tri : 'nom',
            'ordre' => strtoupper((string) ($query['ordre'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC',
            'page' => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    /** @return array<string,string> */
    private function donneesRequete(): array
    {
        $data = $this->app->request()->data;
        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'naissance' => trim((string) ($data['naissance'] ?? '')),
            'id_race' => trim((string) ($data['id_race'] ?? '')),
            'sexe' => trim((string) ($data['sexe'] ?? '')),
        ];
    }

    /** @return array<int,int> */
    private function idsProprietaires(): array
    {
        $data = $this->app->request()->data;
        $ids = $data['proprietaires'] ?? [];
        if (!is_array($ids)) {
            return [];
        }
        return array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
    }

    /**
     * @param array<string,string> $donnees
     * @param array<int,int> $ids
     * @return array<string,string>
     */
    private function valider(array $donnees, array $ids): array
    {
        $erreurs = [];
        if ($donnees['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }
        if ($donnees['id_race'] !== '' && (int) $donnees['id_race'] <= 0) {
            $erreurs['id_race'] = 'La race sélectionnée est invalide.';
        }
        if ($donnees['sexe'] !== '' && !in_array($donnees['sexe'], ['Male', 'Femelle'], true)) {
            $erreurs['sexe'] = 'Le sexe sélectionné est invalide.';
        }
        if ($ids === []) {
            $erreurs['proprietaires'] = 'Sélectionnez au moins un propriétaire.';
        }
        if ($donnees['naissance'] !== '' && \DateTime::createFromFormat('Y-m-d', $donnees['naissance']) === false) {
            $erreurs['naissance'] = 'La date de naissance est invalide.';
        }
        return $erreurs;
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<int,int> $ids
     * @param array<string,string> $erreurs
     */
    private function rendreFormulaire(string $titre, array $donnees, array $ids, array $erreurs = []): void
    {
        $modele = new Animal($this->db);
        $this->app->render('animaux/formulaire', [
            'titre' => $titre,
            'action' => isset($donnees['id_animal']) ? '/animaux/' . (int) $donnees['id_animal'] . '/modifier' : '/animaux/enregistrer',
            'animal' => $donnees,
            'ids_proprietaires' => $ids,
            'proprietaires' => $modele->proprietaires(),
            'especes' => $modele->especes(),
            'races' => $modele->races(),
            'erreurs' => $erreurs,
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => 'proprietaires'],
                ['libelle' => 'Animaux', 'url' => 'animaux'],
                ['libelle' => $titre],
            ],
        ]);
    }
}
