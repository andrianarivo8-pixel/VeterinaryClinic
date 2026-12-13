<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Vaccination;
use App\Utils\ActionJournal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use Throwable;

class VaccinationController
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
        $rappels = (string) ($query['rappels'] ?? '') === '1';
        $page = max(1, (int) ($query['page'] ?? 1));
        $modele = new Vaccination($this->db);
        $total = $modele->compter($recherche, $rappels);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($page, $totalPages);
        $this->app->render('vaccinations/liste', [
            'vaccinations' => $modele->tous($page, $recherche, $rappels),
            'recherche' => $recherche,
            'rappels' => $rappels,
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Vaccinations']],
        ]);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $vaccination = (new Vaccination($this->db))->trouver((int) $id);
        if ($vaccination === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('vaccinations/detail', [
            'vaccination' => $vaccination,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Vaccinations', 'url' => 'vaccinations'], ['libelle' => 'Détail']],
        ]);
    }

    public function formulaireCreation(): void
    {
        $this->rendreFormulaire('Nouvelle vaccination', ['date_vaccination' => date('Y-m-d')]);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        $vaccination = (new Vaccination($this->db))->trouver((int) $id);
        if ($vaccination === null) {
            $this->app->notFound();
            return;
        }
        $this->rendreFormulaire('Modifier la vaccination', $vaccination->donnees());
    }

    public function enregistrer(): void
    {
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Nouvelle vaccination', $donnees, $erreurs);
            return;
        }
        try {
            $id = (new Vaccination($this->db))->creer($donnees);
        } catch (Throwable $exception) {
            $this->rendreFormulaire('Nouvelle vaccination', $donnees, ['general' => 'Impossible d’enregistrer la vaccination.']);
            return;
        }
        $this->journal->enregistrer('CREATION', 'vaccinations', $id, 'Vaccination créée.');
        $this->app->redirect('/vaccinations/' . $id);
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $idVaccination = (int) $id;
        $modele = new Vaccination($this->db);
        if ($modele->trouver($idVaccination) === null) {
            $this->app->notFound();
            return;
        }
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $donnees['id_vaccination'] = $idVaccination;
            $this->rendreFormulaire('Modifier la vaccination', $donnees, $erreurs);
            return;
        }
        if (!$modele->modifier($idVaccination, $donnees)) {
            $this->rendreFormulaire('Modifier la vaccination', $donnees, ['general' => 'Impossible de modifier cette vaccination.']);
            return;
        }
        $this->journal->enregistrer('MODIFICATION', 'vaccinations', $idVaccination, 'Vaccination modifiée.');
        $this->app->redirect('/vaccinations/' . $idVaccination);
    }

    /** @return array<string,string> */
    private function donneesRequete(): array
    {
        $data = $this->app->request()->data;
        return [
            'id_animal' => trim((string) ($data['id_animal'] ?? '')),
            'id_vaccin' => trim((string) ($data['id_vaccin'] ?? '')),
            'id_veterinaire' => trim((string) ($data['id_veterinaire'] ?? '')),
            'date_vaccination' => trim((string) ($data['date_vaccination'] ?? '')),
            'date_rappel' => trim((string) ($data['date_rappel'] ?? '')),
            'observations' => trim((string) ($data['observations'] ?? '')),
        ];
    }

    /**
     * @param array<string,string> $donnees
     * @return array<string,string>
     */
    private function valider(array $donnees): array
    {
        $erreurs = [];
        foreach (['id_animal' => 'Sélectionnez un animal.', 'id_vaccin' => 'Sélectionnez un vaccin.', 'id_veterinaire' => 'Sélectionnez un vétérinaire.'] as $champ => $message) {
            if ((int) $donnees[$champ] <= 0) {
                $erreurs[$champ] = $message;
            }
        }
        foreach (['date_vaccination' => 'La date de vaccination est obligatoire.', 'date_rappel' => 'La date du rappel est invalide.'] as $champ => $message) {
            if ($donnees[$champ] !== '' && \DateTime::createFromFormat('Y-m-d', $donnees[$champ]) === false) {
                $erreurs[$champ] = $message;
            }
        }
        if ($donnees['date_vaccination'] === '') {
            $erreurs['date_vaccination'] = 'La date de vaccination est obligatoire.';
        }
        if ($donnees['date_rappel'] !== '' && $donnees['date_vaccination'] !== '' && $donnees['date_rappel'] < $donnees['date_vaccination']) {
            $erreurs['date_rappel'] = 'Le rappel doit être postérieur à la vaccination.';
        }
        return $erreurs;
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<string,string> $erreurs
     */
    private function rendreFormulaire(string $titre, array $donnees, array $erreurs = []): void
    {
        $modele = new Vaccination($this->db);
        $this->app->render('vaccinations/formulaire', [
            'titre' => $titre,
            'action' => isset($donnees['id_vaccination']) ? '/vaccinations/' . (int) $donnees['id_vaccination'] . '/modifier' : '/vaccinations/enregistrer',
            'vaccination' => $donnees,
            'animaux' => $modele->animaux(),
            'vaccins' => $modele->vaccins(),
            'veterinaires' => $modele->veterinaires(),
            'erreurs' => $erreurs,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Vaccinations', 'url' => 'vaccinations'], ['libelle' => $titre]],
        ]);
    }
}
