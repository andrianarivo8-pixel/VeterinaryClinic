<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class Dashboard
{
    public function __construct(private SimplePdo $db)
    {
    }

    /**
     * @return array{proprietaires:int,animaux:int,rendezvous:int,ventes:int,revenus:int,stocks_faibles:int}
     */
    public function statistiques(?string $debut, ?string $fin): array
    {
        $ventes = $this->db->prepare(
            'SELECT COUNT(DISTINCT v.id_vente) AS nombre,
                    COALESCE(SUM(vl.quantite * vl.prix_unitaire), 0) AS revenus
             FROM ventes v
             LEFT JOIN vente_lignes vl ON vl.id_vente = v.id_vente'
             . $this->conditionPeriode('v.date_vente', $debut, $fin)
        );
        $ventes->execute($this->parametresPeriode($debut, $fin));
        $totauxVentes = $ventes->fetch(PDO::FETCH_ASSOC);

        return [
            'proprietaires' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM proprietaires WHERE archive = 0'
            ),
            'animaux' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM animaux WHERE archive = 0'
            ),
            'rendezvous' => $this->compterRendezvous($debut, $fin),
            'ventes' => (int) ($totauxVentes['nombre'] ?? 0),
            'revenus' => (int) ($totauxVentes['revenus'] ?? 0),
            'stocks_faibles' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM produits WHERE stock <= 5'
            ),
        ];
    }

    /** @return array<int,array{id_produit:int,nom:string,prix_unitaire:int,stock:int}> */
    public function produitsStockFaible(int $limite = 8): array
    {
        $requete = $this->db->prepare(
            'SELECT id_produit, nom, prix_unitaire, stock
             FROM produits
             WHERE stock <= 5
             ORDER BY stock ASC, nom ASC
             LIMIT :limite'
        );
        $requete->bindValue(':limite', max(1, min(50, $limite)), PDO::PARAM_INT);
        $requete->execute();
        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array{id_rendezvous:int,date_rendezvous:string,statut:string,motif:string|null,animal:string}>
     */
    public function rendezvousPeriode(?string $debut, ?string $fin, int $limite = 6): array
    {
        $requete = $this->db->prepare(
            'SELECT r.id_rendezvous, r.date_rendezvous, r.statut, r.motif, a.nom AS animal
             FROM rendezvous r
             INNER JOIN animaux a ON a.id_animal = r.id_animal'
             . $this->conditionPeriode('r.date_rendezvous', $debut, $fin) .
            ' ORDER BY r.date_rendezvous ASC
              LIMIT :limite'
        );
        $parametres = $this->parametresPeriode($debut, $fin);
        foreach ($parametres as $cle => $valeur) {
            $requete->bindValue($cle, $valeur);
        }
        $requete->bindValue(':limite', max(1, min(50, $limite)), PDO::PARAM_INT);
        $requete->execute();
        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    private function compterRendezvous(?string $debut, ?string $fin): int
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*)
             FROM rendezvous r'
             . $this->conditionPeriode('r.date_rendezvous', $debut, $fin)
        );
        $requete->execute($this->parametresPeriode($debut, $fin));
        return (int) $requete->fetchColumn();
    }

    private function conditionPeriode(string $colonneDate, ?string $debut, ?string $fin): string
    {
        return $debut === null || $fin === null
            ? ''
            : ' WHERE date(' . $colonneDate . ') BETWEEN :date_debut AND :date_fin';
    }

    /** @return array<string,string> */
    private function parametresPeriode(?string $debut, ?string $fin): array
    {
        if ($debut === null || $fin === null) {
            return [];
        }
        return [':date_debut' => $debut, ':date_fin' => $fin];
    }
}
