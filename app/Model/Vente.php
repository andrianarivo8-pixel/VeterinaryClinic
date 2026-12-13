<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use flight\database\SimplePdo;
use PDO;
use Throwable;

/**
 * @property int $id_vente
 * @property int|null $id_proprietaire
 * @property string $date_vente
 * @property string|null $nom_proprietaire
 * @property string|null $prenom_proprietaire
 * @property int $total
 * @property int $nombre_lignes
 * @property array<int,array{id_vente_ligne:int,id_produit:int,nom_produit:string,quantite:int,prix_unitaire:int,total:int}> $lignes
 */
class Vente
{
    private SimplePdo $db;

    /** @var array<string,mixed> */
    private array $donnees;

    /** @param array<string,mixed> $donnees */
    public function __construct(SimplePdo $db, array $donnees = [])
    {
        $this->db = $db;
        $this->donnees = $donnees;
    }

    /** @return mixed */
    public function __get(string $name)
    {
        return $this->donnees[$name] ?? null;
    }

    public function id(): int
    {
        return (int) ($this->donnees['id_vente'] ?? 0);
    }

    /** @return array<string,mixed> */
    public function donnees(): array
    {
        return $this->donnees;
    }

    /** @return array<int,self> */
    public function tous(int $page = 1, string $recherche = '', int $parPage = 10): array
    {
        $page = max(1, $page);
        $parPage = max(1, min(100, $parPage));
        $conditions = $this->conditionsRecherche($recherche);
        $requete = $this->db->prepare(
            'SELECT v.id_vente, v.id_proprietaire, v.date_vente,
                    p.nom AS nom_proprietaire, p.prenom AS prenom_proprietaire,
                    COALESCE(SUM(vl.quantite * vl.prix_unitaire), 0) AS total,
                    COUNT(vl.id_vente_ligne) AS nombre_lignes
             FROM ventes v
             LEFT JOIN proprietaires p ON p.id_proprietaire = v.id_proprietaire
             LEFT JOIN vente_lignes vl ON vl.id_vente = v.id_vente'
             . $conditions .
            ' GROUP BY v.id_vente
              ORDER BY v.date_vente DESC, v.id_vente DESC
              LIMIT :limite OFFSET :decalage'
        );
        $this->lierRecherche($requete, $recherche);
        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            fn (array $ligne): self => new self($this->db, $ligne),
            $requete->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function compter(string $recherche = ''): int
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*)
             FROM ventes v
             LEFT JOIN proprietaires p ON p.id_proprietaire = v.id_proprietaire'
             . $this->conditionsRecherche($recherche)
        );
        $this->lierRecherche($requete, $recherche);
        $requete->execute();
        return (int) $requete->fetchColumn();
    }

    public function trouver(int $id): ?self
    {
        if ($id <= 0) {
            return null;
        }
        $requete = $this->db->prepare(
            'SELECT v.id_vente, v.id_proprietaire, v.date_vente,
                    p.nom AS nom_proprietaire, p.prenom AS prenom_proprietaire
             FROM ventes v
             LEFT JOIN proprietaires p ON p.id_proprietaire = v.id_proprietaire
             WHERE v.id_vente = :id'
        );
        $requete->execute([':id' => $id]);
        $donnees = $requete->fetch(PDO::FETCH_ASSOC);
        if ($donnees === false) {
            return null;
        }

        $requeteLignes = $this->db->prepare(
            'SELECT vl.id_vente_ligne, vl.id_produit, pr.nom AS nom_produit,
                    vl.quantite, vl.prix_unitaire,
                    vl.quantite * vl.prix_unitaire AS total
             FROM vente_lignes vl
             INNER JOIN produits pr ON pr.id_produit = vl.id_produit
             WHERE vl.id_vente = :id
             ORDER BY vl.id_vente_ligne'
        );
        $requeteLignes->execute([':id' => $id]);
        $donnees['lignes'] = $requeteLignes->fetchAll(PDO::FETCH_ASSOC);
        $donnees['total'] = array_sum(array_map(
            static fn (array $ligne): int => (int) $ligne['total'],
            $donnees['lignes']
        ));
        return new self($this->db, $donnees);
    }

    /** @return array<int,array{id_proprietaire:int,nom:string,prenom:string}> */
    public function proprietaires(): array
    {
        return $this->db->runQuery(
            'SELECT id_proprietaire, nom, prenom
             FROM proprietaires WHERE archive = 0
             ORDER BY nom, prenom'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int,array{id_produit:int,nom:string,prix_unitaire:int,stock:int}> */
    public function produits(): array
    {
        return $this->db->runQuery(
            'SELECT id_produit, nom, prix_unitaire, stock
             FROM produits ORDER BY nom, id_produit'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function proprietaireExiste(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $requete = $this->db->prepare(
            'SELECT COUNT(*) FROM proprietaires
             WHERE id_proprietaire = :id AND archive = 0'
        );
        $requete->execute([':id' => $id]);
        return (int) $requete->fetchColumn() > 0;
    }

    /** @param array<string,mixed> $donnees */
    public function creer(array $donnees): int
    {
        $this->db->beginTransaction();
        try {
            $idProprietaire = $this->normaliserProprietaire($donnees['id_proprietaire'] ?? '');
            $requete = $this->db->prepare(
                'INSERT INTO ventes (id_proprietaire) VALUES (:id_proprietaire)'
            );
            $requete->execute([':id_proprietaire' => $idProprietaire]);
            $idVente = (int) $this->db->lastInsertId();
            $this->remplacerLignes($idVente, $donnees['lignes'] ?? [], []);
            $this->db->commit();
            return $idVente;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /** @param array<string,mixed> $donnees */
    public function modifier(int $id, array $donnees): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $ancienneVente = $this->trouver($id);
            if ($ancienneVente === null) {
                $this->db->rollBack();
                return false;
            }

            $idProprietaire = $this->normaliserProprietaire($donnees['id_proprietaire'] ?? '');
            $anciennesLignes = $ancienneVente->lignes;
            $prixHistoriques = [];
            $quantitesAnciennes = [];
            foreach ($anciennesLignes as $ligne) {
                $idProduit = (int) $ligne['id_produit'];
                $prixHistoriques[$idProduit] = (int) $ligne['prix_unitaire'];
                $quantitesAnciennes[$idProduit] = ($quantitesAnciennes[$idProduit] ?? 0) + (int) $ligne['quantite'];
            }

            $miseAJour = $this->db->prepare(
                'UPDATE ventes SET id_proprietaire = :id_proprietaire WHERE id_vente = :id'
            );
            $miseAJour->execute([':id_proprietaire' => $idProprietaire, ':id' => $id]);

            $suppression = $this->db->prepare('DELETE FROM vente_lignes WHERE id_vente = :id');
            $suppression->execute([':id' => $id]);

            foreach ($quantitesAnciennes as $idProduit => $quantite) {
                $this->ajusterStock((int) $idProduit, $quantite);
            }
            $this->remplacerLignes($id, $donnees['lignes'] ?? [], $prixHistoriques);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function normaliserProprietaire(mixed $id): ?int
    {
        if ($id !== null && !is_scalar($id)) {
            throw new DomainException('Le propriétaire sélectionné est invalide.');
        }
        if ($id === '' || $id === null || (int) $id === 0) {
            return null;
        }
        $idProprietaire = (int) $id;
        if (!$this->proprietaireExiste($idProprietaire)) {
            throw new DomainException('Le propriétaire sélectionné est introuvable.');
        }
        return $idProprietaire;
    }

    /**
     * @param array<int,array<string,mixed>> $lignes
     * @param array<int,int> $prixHistoriques
     */
    private function remplacerLignes(int $idVente, array $lignes, array $prixHistoriques): void
    {
        if ($lignes === []) {
            throw new DomainException('Ajoutez au moins un produit à la vente.');
        }
        $produitsSelectionnes = [];
        $insertion = $this->db->prepare(
            'INSERT INTO vente_lignes (id_vente, id_produit, quantite, prix_unitaire)
             VALUES (:id_vente, :id_produit, :quantite, :prix_unitaire)'
        );
        foreach ($lignes as $ligne) {
            if (!is_array($ligne)) {
                throw new DomainException('Une ligne de vente est invalide.');
            }
            $idProduit = (int) ($ligne['id_produit'] ?? 0);
            $quantite = (int) ($ligne['quantite'] ?? 0);
            if ($idProduit <= 0 || $quantite <= 0) {
                throw new DomainException('Chaque ligne doit avoir un produit et une quantité valides.');
            }
            if (isset($produitsSelectionnes[$idProduit])) {
                throw new DomainException('Un produit ne peut apparaître qu’une seule fois dans une vente.');
            }
            $produitsSelectionnes[$idProduit] = true;

            $produit = $this->produit($idProduit);
            if ($produit === null) {
                throw new DomainException('Un produit sélectionné est introuvable.');
            }
            $this->ajusterStock($idProduit, -$quantite);
            $prixUnitaire = $prixHistoriques[$idProduit] ?? (int) $produit['prix_unitaire'];
            $insertion->execute([
                ':id_vente' => $idVente,
                ':id_produit' => $idProduit,
                ':quantite' => $quantite,
                ':prix_unitaire' => $prixUnitaire,
            ]);
        }
    }

    /** @return array{id_produit:int,nom:string,prix_unitaire:int,stock:int}|null */
    private function produit(int $id): ?array
    {
        $requete = $this->db->prepare(
            'SELECT id_produit, nom, prix_unitaire, stock FROM produits WHERE id_produit = :id'
        );
        $requete->execute([':id' => $id]);
        $produit = $requete->fetch(PDO::FETCH_ASSOC);
        return $produit === false ? null : $produit;
    }

    private function ajusterStock(int $idProduit, int $quantite): void
    {
        if ($quantite > 0) {
            $requete = $this->db->prepare(
                'UPDATE produits SET stock = stock + :quantite WHERE id_produit = :id'
            );
            $requete->execute([':quantite' => $quantite, ':id' => $idProduit]);
            return;
        }
        if ($quantite === 0) {
            return;
        }

        $aRetirer = abs($quantite);
        $requete = $this->db->prepare(
            'UPDATE produits SET stock = stock - :quantite
             WHERE id_produit = :id AND stock >= :quantite'
        );
        $requete->execute([':quantite' => $aRetirer, ':id' => $idProduit]);
        if ($requete->rowCount() > 0) {
            return;
        }
        $produit = $this->produit($idProduit);
        if ($produit === null) {
            throw new DomainException('Un produit sélectionné est introuvable.');
        }
        throw new DomainException('Stock insuffisant pour le produit « ' . $produit['nom'] . ' ».');
    }

    private function conditionsRecherche(string $recherche): string
    {
        return trim($recherche) === ''
            ? ''
            : ' WHERE (COALESCE(p.nom, \'\') LIKE :recherche
                      OR COALESCE(p.prenom, \'\') LIKE :recherche
                      OR CAST(v.id_vente AS TEXT) LIKE :recherche)';
    }

    private function lierRecherche(\PDOStatement $requete, string $recherche): void
    {
        if (trim($recherche) !== '') {
            $requete->bindValue(':recherche', '%' . trim($recherche) . '%');
        }
    }
}
