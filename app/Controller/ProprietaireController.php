<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Proprietaire;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;

class ProprietaireController
{
    public const PAR_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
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
}
