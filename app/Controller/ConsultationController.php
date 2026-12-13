<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use App\Utils\ActionJournal;
use App\Utils\FlashMessages;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class ConsultationController
{
    private const PAR_PAGE = 10;
    private ActionJournal $journal;

    public function __construct(
        private Engine $app,
        private SimplePdo $db,
        private FlashMessages $flashMessages,
        private Session $session
    ) {
        $this->journal = new ActionJournal($db, $session);
    }

    public function lister(): void
    {
        $filtres = $this->extraireParametresListe($this->app->request()->query);
        $modele = new Consultation($this->db);
        $idUtilisateur = $this->idUtilisateurConnecte();
        $total = $modele->compter($idUtilisateur, $filtres['recherche']);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($filtres['page'], $totalPages);
        $filtres['page'] = $page;

        $this->app->render('consultations/liste', [
            'consultations' => $modele->tous(
                $idUtilisateur,
                $page,
                $filtres['recherche'],
                $filtres['tri'],
                $filtres['ordre'],
                self::PAR_PAGE
            ),
            'recherche' => $filtres['recherche'],
            'tri' => $filtres['tri'],
            'ordre' => $filtres['ordre'],
            'page' => $page,
            'total' => $total,
            'total_pages' => $totalPages,
            'query_retour' => $this->construireQueryListe($filtres),
            'flash_messages' => $this->flashMessages->consume(),
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Consultations'],
            ],
        ]);
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $idConsultation = (int) $id;
        $idUtilisateur = $this->idUtilisateurConnecte();
        $modele = new Consultation($this->db);
        $consultation = $modele->trouver($idConsultation, $idUtilisateur);
        if ($consultation === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('consultations/detail', [
            'consultation' => $consultation,
            'flash_messages' => $this->flashMessages->consume(),
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Consultations', 'url' => 'consultations'],
                ['libelle' => 'Consultation #' . $consultation->id()],
            ],
        ]);
    }

    public function formulaireCreation(): void
    {
        $this->rendreFormulaire('Nouvelle consultation', [
            'date_consultation' => date('Y-m-d'),
            'prix_consultation' => '0',
            'id_veterinaire' => (new Consultation($this->db))->idVeterinairePourUtilisateur($this->idUtilisateurConnecte()) ?? '',
            'prescriptions' => [
                ['medicament' => '', 'posologie' => '', 'duree' => ''],
            ],
        ]);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        $consultation = (new Consultation($this->db))->trouver((int) $id, $this->idUtilisateurConnecte());
        if ($consultation === null) {
            $this->app->notFound();
            return;
        }

        $this->rendreFormulaire('Modifier la consultation', $consultation->donnees());
    }

    public function enregistrer(): void
    {
        $idUtilisateur = $this->idUtilisateurConnecte();
        $donnees = $this->donneesRequete($idUtilisateur);
        $erreurs = $this->valider($donnees, $idUtilisateur);
        if ($erreurs !== []) {
            $this->rendreFormulaire('Nouvelle consultation', $donnees, $erreurs);
            return;
        }

        $id = (new Consultation($this->db))->creer($donnees, $idUtilisateur);
        $this->journal->enregistrer('CREATION', 'consultations', $id, 'Consultation créée avec ses prescriptions.');
        $this->flashMessages->success('Consultation enregistrée avec succès.');
        $this->app->redirect('/consultations/' . $id);
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $idConsultation = (int) $id;
        $idUtilisateur = $this->idUtilisateurConnecte();
        $modele = new Consultation($this->db);
        if ($modele->trouver($idConsultation, $idUtilisateur) === null) {
            $this->app->notFound();
            return;
        }

        $donnees = $this->donneesRequete($idUtilisateur);
        $erreurs = $this->valider($donnees, $idUtilisateur);
        if ($erreurs !== []) {
            $donnees['id_consultation'] = $idConsultation;
            $this->rendreFormulaire('Modifier la consultation', $donnees, $erreurs);
            return;
        }

        if (!$modele->modifier($idConsultation, $donnees, $idUtilisateur)) {
            $this->app->notFound();
            return;
        }
        $this->journal->enregistrer('MODIFICATION', 'consultations', $idConsultation, 'Consultation et prescriptions modifiées.');
        $this->flashMessages->success('Consultation modifiée avec succès.');
        $this->app->redirect('/consultations/' . $idConsultation);
    }

    /** @return array{recherche:string,tri:string,ordre:string,page:int} */
    private function extraireParametresListe(Collection $query): array
    {
        $recherche = trim((string) ($query['q'] ?? ''));
        $triBrut = (string) ($query['tri'] ?? 'date_consultation');
        $tri = in_array($triBrut, Consultation::COLONNES_TRI, true)
            ? $triBrut
            : 'date_consultation';
        $ordre = strtoupper((string) ($query['ordre'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        return [
            'recherche' => $recherche,
            'tri' => $tri,
            'ordre' => $ordre,
            'page' => max(1, (int) ($query['page'] ?? 1)),
        ];
    }

    /** @param array{recherche:string,tri:string,ordre:string,page:int} $filtres */
    private function construireQueryListe(array $filtres): string
    {
        $parametres = [];
        if ($filtres['recherche'] !== '') {
            $parametres['q'] = $filtres['recherche'];
        }
        if ($filtres['tri'] !== 'date_consultation') {
            $parametres['tri'] = $filtres['tri'];
        }
        if ($filtres['ordre'] !== 'DESC') {
            $parametres['ordre'] = $filtres['ordre'];
        }
        if ($filtres['page'] > 1) {
            $parametres['page'] = $filtres['page'];
        }
        return http_build_query($parametres);
    }

    /** @return array<string,mixed> */
    private function donneesRequete(int $idUtilisateur): array
    {
        $data = $this->app->request()->data;
        $idVeterinaire = (new Consultation($this->db))->idVeterinairePourUtilisateur($idUtilisateur);
        $prescriptions = [];
        $lignesPrescription = $data['prescriptions'] ?? [];
        $prescriptionsInvalides = !is_array($lignesPrescription);
        if (is_array($lignesPrescription)) {
            foreach ($lignesPrescription as $ligne) {
                if (!is_array($ligne)) {
                    $prescriptionsInvalides = true;
                    continue;
                }
                $prescriptions[] = [
                    'medicament' => is_scalar($ligne['medicament'] ?? null)
                        ? trim((string) $ligne['medicament'])
                        : '',
                    'posologie' => is_scalar($ligne['posologie'] ?? null)
                        ? trim((string) $ligne['posologie'])
                        : '',
                    'duree' => is_scalar($ligne['duree'] ?? null)
                        ? trim((string) $ligne['duree'])
                        : '',
                ];
            }
        }
        return [
            'id_animal' => trim((string) ($data['id_animal'] ?? '')),
            'id_veterinaire' => $idVeterinaire === null ? '' : (string) $idVeterinaire,
            'date_consultation' => trim((string) ($data['date_consultation'] ?? '')),
            'symptomes' => trim((string) ($data['symptomes'] ?? '')),
            'diagnostique' => trim((string) ($data['diagnostique'] ?? '')),
            'observations' => trim((string) ($data['observations'] ?? '')),
            'prix_consultation' => trim((string) ($data['prix_consultation'] ?? '')),
            'prescriptions' => $prescriptions,
            'prescriptions_invalides' => $prescriptionsInvalides,
        ];
    }

    /**
     * @param array<string,mixed> $donnees
     * @return array<string,string>
     */
    private function valider(array $donnees, int $idUtilisateur): array
    {
        $erreurs = [];
        $modele = new Consultation($this->db);

        if (!$modele->animalExiste((int) $donnees['id_animal'])) {
            $erreurs['id_animal'] = 'Sélectionnez un animal valide.';
        }
        if (!$modele->veterinaireExistePourUtilisateur((int) $donnees['id_veterinaire'], $idUtilisateur)) {
            $erreurs['id_veterinaire'] = 'Aucun profil vétérinaire valide n’est associé à votre compte.';
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $donnees['date_consultation']);
        $erreursDate = \DateTime::getLastErrors();
        if (
            $date === false
            || $date->format('Y-m-d') !== $donnees['date_consultation']
            || ($erreursDate !== false && ($erreursDate['warning_count'] > 0 || $erreursDate['error_count'] > 0))
        ) {
            $erreurs['date_consultation'] = 'Saisissez une date de consultation valide.';
        }

        $prix = filter_var($donnees['prix_consultation'], FILTER_VALIDATE_INT);
        if ($prix === false || $prix < 0) {
            $erreurs['prix_consultation'] = 'Le tarif doit être un nombre entier positif ou nul.';
        }

        if (($donnees['prescriptions_invalides'] ?? false) === true) {
            $erreurs['prescriptions.general'] = 'Les données des prescriptions sont invalides. Vérifiez les médicaments et réessayez.';
        }
        foreach (($donnees['prescriptions'] ?? []) as $index => $prescription) {
            if (
                $prescription['medicament'] === ''
                && ($prescription['posologie'] !== '' || $prescription['duree'] !== '')
            ) {
                $erreurs['prescriptions.' . $index . '.medicament'] =
                    'Indiquez le nom du médicament pour compléter cette prescription.';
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
        $modele = new Consultation($this->db);
        $this->app->render('consultations/formulaire', [
            'titre' => $titre,
            'action' => isset($donnees['id_consultation'])
                ? '/consultations/' . (int) $donnees['id_consultation'] . '/modifier'
                : '/consultations/enregistrer',
            'consultation' => $donnees,
            'animaux' => $modele->animaux(),
            'erreurs' => $erreurs,
            'fil_ariane' => [
                ['libelle' => 'Accueil', 'url' => ''],
                ['libelle' => 'Consultations', 'url' => 'consultations'],
                ['libelle' => $titre],
            ],
        ]);
    }

    private function idUtilisateurConnecte(): int
    {
        $id = $this->session->get('auth_user_id');
        return is_int($id) || is_numeric($id) ? (int) $id : 0;
    }
}
