<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Dashboard;
use flight\database\SimplePdo;
use flight\Engine;
use DateTimeImmutable;

class DashboardController
{
    private const PERIODES = [
        'jour' => 'Aujourd’hui',
        'semaine' => 'Cette semaine',
        'mois' => 'Ce mois-ci',
        'annee' => 'Cette année',
        'tout' => 'Depuis le début',
    ];

    public function __construct(
        private Engine $app,
        private SimplePdo $db
    ) {
    }

    public function afficher(): void
    {
        $query = $this->app->request()->query;
        $periode = (string) ($query['periode'] ?? 'mois');
        if (!isset(self::PERIODES[$periode])) {
            $periode = 'mois';
        }

        [$debut, $fin] = $this->bornesPeriode($periode);
        $modele = new Dashboard($this->db);
        $this->app->render('dashboard', [
            'statistiques' => $modele->statistiques($debut, $fin),
            'produits_stock_faible' => $modele->produitsStockFaible(),
            'rendezvous_periode' => $modele->rendezvousPeriode($debut, $fin),
            'periode' => $periode,
            'periodes' => self::PERIODES,
            'libelle_periode' => self::PERIODES[$periode],
            'fil_ariane' => [['libelle' => 'Tableau de bord']],
            'active_menu' => 'dashboard',
        ]);
    }

    /** @return array{?string,?string} */
    private function bornesPeriode(string $periode): array
    {
        if ($periode === 'tout') {
            return [null, null];
        }

        $aujourdhui = new DateTimeImmutable('today');
        switch ($periode) {
            case 'jour':
                $debut = $aujourdhui;
                $fin = $aujourdhui;
                break;
            case 'semaine':
                $debut = $aujourdhui->modify('monday this week');
                $fin = $debut->modify('+6 days');
                break;
            case 'annee':
                $debut = $aujourdhui->setDate((int) $aujourdhui->format('Y'), 1, 1);
                $fin = $aujourdhui->setDate((int) $aujourdhui->format('Y'), 12, 31);
                break;
            case 'mois':
            default:
                $debut = $aujourdhui->modify('first day of this month');
                $fin = $aujourdhui->modify('last day of this month');
                break;
        }

        return [$debut->format('Y-m-d'), $fin->format('Y-m-d')];
    }
}
