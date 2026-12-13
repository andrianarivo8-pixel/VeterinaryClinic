<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use App\Model\Proprietaire;
use App\Utils\ActionJournal;
use App\Utils\FlashMessages;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;

class TrashController
{
    private ActionJournal $journal;

    public function __construct(
        private Engine $app,
        private SimplePdo $db,
        private FlashMessages $flashMessages,
        Session $session
    ) {
        $this->journal = new ActionJournal($db, $session);
    }

    public function corbeille(): void
    {
        $proprietaires = $this->db->runQuery(
            'SELECT id_proprietaire, nom, prenom, telephone, mail
             FROM proprietaires WHERE archive = 1
             ORDER BY nom, prenom'
        )->fetchAll(PDO::FETCH_ASSOC);
        $animaux = $this->db->runQuery(
            'SELECT a.id_animal, a.nom, a.naissance, a.sexe,
                    r.nom AS race, e.nom AS espece
             FROM animaux a
             LEFT JOIN races r ON r.id_race = a.id_race
             LEFT JOIN especes e ON e.id_espece = r.id_espece
             WHERE a.archive = 1
             ORDER BY a.nom, a.id_animal'
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('corbeille', [
            'proprietaires_archives' => $proprietaires,
            'animaux_archives' => $animaux,
            'flash_messages' => $this->flashMessages->consume(),
            'fil_ariane' => [
                ['libelle' => 'Administration'],
                ['libelle' => 'Corbeille'],
            ],
        ]);
    }

    public function journal(): void
    {
        $query = $this->app->request()->query;
        $page = max(1, (int) ($query['page'] ?? 1));
        $total = $this->journal->compter();
        $totalPages = max(1, (int) ceil($total / 20));
        $page = min($page, $totalPages);
        $this->app->render('journal', [
            'actions' => $this->journal->tous($page),
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'fil_ariane' => [
                ['libelle' => 'Administration'],
                ['libelle' => 'Journal des actions'],
            ],
        ]);
    }

    /** @param string|int $id */
    public function restaurerProprietaire($id): void
    {
        $idElement = (int) $id;
        if (!(new Proprietaire($this->db))->restaurer($idElement)) {
            $this->app->notFound();
            return;
        }
        $this->journal->enregistrer('RESTAURATION', 'proprietaires', $idElement, 'Propriétaire restauré depuis la corbeille.');
        $this->flashMessages->success('Le propriétaire a été restauré.');
        $this->app->redirect('/corbeille');
    }

    /** @param string|int $id */
    public function restaurerAnimal($id): void
    {
        $idElement = (int) $id;
        if (!(new Animal($this->db))->restaurer($idElement)) {
            $this->app->notFound();
            return;
        }
        $this->journal->enregistrer('RESTAURATION', 'animaux', $idElement, 'Animal restauré depuis la corbeille.');
        $this->flashMessages->success('L’animal a été restauré.');
        $this->app->redirect('/corbeille');
    }
}
