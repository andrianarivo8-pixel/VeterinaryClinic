<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Appointment;
use App\Utils\ActionJournal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use Throwable;

class AppointmentController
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
        $filtres = $this->filtres($this->app->request()->query);
        $modele = new Appointment($this->db);
        $total = $modele->compter($filtres['recherche'], $filtres['statut'], $filtres['date']);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($filtres['page'], $totalPages);
        $this->app->render('rendezvous/liste', [
            'rendezvous' => $modele->tous($page, $filtres['recherche'], $filtres['statut'], $filtres['date']),
            'recherche' => $filtres['recherche'],
            'statut_filtre' => $filtres['statut'],
            'date_filtre' => $filtres['date'],
            'statuts' => Appointment::STATUTS,
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Rendez-vous']],
        ]);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $rendezvous = (new Appointment($this->db))->trouver((int) $id);
        if ($rendezvous === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('rendezvous/detail', [
            'rendezvous' => $rendezvous,
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => 'proprietaires'],
                ['libelle' => 'Rendez-vous', 'url' => 'rendezvous'],
                ['libelle' => 'Détail'],
            ],
        ]);
    }

    public function formulaireCreation(): void
    {
        $this->rendreFormulaire('Nouveau rendez-vous', [
            'date_rendezvous' => date('Y-m-d\TH:i'),
            'statut' => 'En attente',
        ]);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        $modele = new Appointment($this->db);
        $rendezvous = $modele->trouver((int) $id);
        if ($rendezvous === null) {
            $this->app->notFound();
            return;
        }
        $donnees = $rendezvous->donnees();
        $donnees['date_rendezvous'] = str_replace(' ', 'T', (string) ($donnees['date_rendezvous'] ?? ''));
        $this->rendreFormulaire('Modifier le rendez-vous', $donnees);
    }

    public function enregistrer(): void
    {
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Nouveau rendez-vous', $donnees, $erreurs);
            return;
        }
        try {
            $id = (new Appointment($this->db))->creer($donnees);
        } catch (Throwable $exception) {
            $this->rendreFormulaire('Nouveau rendez-vous', $donnees, ['general' => 'Impossible d’enregistrer ce rendez-vous.']);
            return;
        }
        $this->journal->enregistrer('CREATION', 'rendezvous', $id, 'Rendez-vous créé.');
        $this->app->redirect('/rendezvous/' . $id);
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $idRendezvous = (int) $id;
        $modele = new Appointment($this->db);
        if ($modele->trouver($idRendezvous) === null) {
            $this->app->notFound();
            return;
        }
        $donnees = $this->donneesRequete();
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $donnees['id_rendezvous'] = $idRendezvous;
            $this->rendreFormulaire('Modifier le rendez-vous', $donnees, $erreurs);
            return;
        }
        if (!$modele->modifier($idRendezvous, $donnees)) {
            $this->rendreFormulaire('Modifier le rendez-vous', $donnees, ['general' => 'Impossible de modifier ce rendez-vous.']);
            return;
        }
        $this->journal->enregistrer('MODIFICATION', 'rendezvous', $idRendezvous, 'Rendez-vous modifié.');
        $this->app->redirect('/rendezvous/' . $idRendezvous);
    }

    /** @param string|int $id */
    public function annuler($id): void
    {
        $idRendezvous = (int) $id;
        if (!(new Appointment($this->db))->annuler($idRendezvous)) {
            $this->app->notFound();
            return;
        }
        $this->journal->enregistrer('ANNULATION', 'rendezvous', $idRendezvous, 'Rendez-vous annulé.');
        $this->app->redirect('/rendezvous');
    }

    /** @return array{recherche:string,statut:string,date:string,page:int} */
    private function filtres(Collection $query): array
    {
        $statut = (string) ($query['statut'] ?? '');
        return [
            'recherche' => trim((string) ($query['q'] ?? '')),
            'statut' => in_array($statut, Appointment::STATUTS, true) ? $statut : '',
            'date' => trim((string) ($query['date'] ?? '')),
            'page' => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    /** @return array<string,string> */
    private function donneesRequete(): array
    {
        $data = $this->app->request()->data;
        return [
            'id_animal' => trim((string) ($data['id_animal'] ?? '')),
            'id_veterinaire' => trim((string) ($data['id_veterinaire'] ?? '')),
            'date_rendezvous' => trim((string) ($data['date_rendezvous'] ?? '')),
            'motif' => trim((string) ($data['motif'] ?? '')),
            'statut' => trim((string) ($data['statut'] ?? '')),
        ];
    }

    /**
     * @param array<string,string> $donnees
     * @return array<string,string>
     */
    private function valider(array $donnees): array
    {
        $erreurs = [];
        if ((int) $donnees['id_animal'] <= 0) {
            $erreurs['id_animal'] = 'Sélectionnez un animal.';
        }
        if ((int) $donnees['id_veterinaire'] <= 0) {
            $erreurs['id_veterinaire'] = 'Sélectionnez un vétérinaire.';
        }
        $date = \DateTime::createFromFormat('Y-m-d\TH:i', $donnees['date_rendezvous']);
        if ($donnees['date_rendezvous'] === '' || $date === false) {
            $erreurs['date_rendezvous'] = 'La date et l’heure sont obligatoires.';
        }
        if (!in_array($donnees['statut'], Appointment::STATUTS, true)) {
            $erreurs['statut'] = 'Le statut sélectionné est invalide.';
        }
        return $erreurs;
    }

    /**
     * @param array<string,mixed> $donnees
     * @param array<string,string> $erreurs
     */
    private function rendreFormulaire(string $titre, array $donnees, array $erreurs = []): void
    {
        $modele = new Appointment($this->db);
        $this->app->render('rendezvous/formulaire', [
            'titre' => $titre,
            'action' => isset($donnees['id_rendezvous']) ? '/rendezvous/' . (int) $donnees['id_rendezvous'] . '/modifier' : '/rendezvous/enregistrer',
            'rendezvous' => $donnees,
            'animaux' => $modele->animaux(),
            'veterinaires' => $modele->veterinaires(),
            'statuts' => Appointment::STATUTS,
            'erreurs' => $erreurs,
            'fil_ariane' => [['libelle' => 'Accueil', 'url' => 'proprietaires'], ['libelle' => 'Rendez-vous', 'url' => 'rendezvous'], ['libelle' => $titre]],
        ]);
    }
}
