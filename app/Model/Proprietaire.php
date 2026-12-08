<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * Modèle ActiveRecord pour la table `proprietaires`.
 *
 * @property int         $id_proprietaire
 * @property string      $nom
 * @property string      $prenom
 * @property string|null $telephone
 * @property string|null $adresse
 * @property string|null $mail
 */
class Proprietaire extends ActiveRecord
{
    /** @var array<int, string> */
    public const COLONNES_TRI = ['id_proprietaire', 'nom', 'prenom', 'telephone', 'mail'];

    /** @var string */
    protected string $primaryKey = 'id_proprietaire';

    /** @var SimplePdo|null */
    private $simplePdo = null;

    /** @param mixed $databaseConnection */
    public function __construct($databaseConnection)
    {
        if ($databaseConnection instanceof SimplePdo) {
            $this->simplePdo = $databaseConnection;
        }
        parent::__construct($databaseConnection, 'proprietaires');
    }

    /** @return array<int, self> */
    public function tous(int $page = 1, string $recherche = '', string $tri = 'nom', string $ordre = 'ASC', int $parPage = 10): array
    {
        $page = max(1, $page);
        $parPage = max(1, min(100, $parPage));
        $offset = ($page - 1) * $parPage;
        $colonneTri = in_array($tri, self::COLONNES_TRI, true) ? $tri : 'nom';
        $direction = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';

        $this->reset();
        $this->appliquerRecherche(trim($recherche));
        $this->orderByColumn($colonneTri, $direction);
        $this->limit($parPage)->offset($offset);

        $resultats = [];
        foreach ($this->findAll() as $ligne) {
            if ($ligne instanceof self) {
                $resultats[] = $ligne;
            }
        }
        return $resultats;
    }

    public function compter(string $recherche = ''): int
    {
        $this->reset();
        $this->appliquerRecherche(trim($recherche));
        $total = $this->count();
        $this->reset();
        return $total;
    }

    public function trouver(int $id): ?self
    {
        if ($id <= 0) {
            return null;
        }
        $resultat = $this->reset()->find($id);
        if (!$resultat instanceof self || !$resultat->isHydrated()) {
            return null;
        }
        return $resultat;
    }

    /** @return array<int, array{id_animal:int, nom:string, naissance:string|null, sexe:string|null, race:string|null, espece:string|null}> */
    public function animaux(int $idProprietaire): array
    {
        if ($idProprietaire <= 0 || $this->simplePdo === null) {
            return [];
        }
        $sql = 'SELECT a.id_animal, a.nom, a.naissance, a.sexe, r.nom AS race, e.nom AS espece
                FROM animaux a
                INNER JOIN animal_proprio ap ON ap.id_animal = a.id_animal
                LEFT JOIN races r ON r.id_race = a.id_race
                LEFT JOIN especes e ON e.id_espece = r.id_espece
                WHERE ap.id_proprietaire = ?
                ORDER BY a.nom ASC, a.id_animal ASC';
        $lignes = $this->simplePdo->fetchAll($sql, [$idProprietaire]);
        $animaux = [];
        foreach ($lignes as $ligne) {
            $data = $ligne instanceof Collection ? $ligne->getData() : $ligne;
            $animaux[] = [
                'id_animal' => (int) ($data['id_animal'] ?? 0),
                'nom' => (string) ($data['nom'] ?? ''),
                'naissance' => isset($data['naissance']) ? (string) $data['naissance'] : null,
                'sexe' => isset($data['sexe']) ? (string) $data['sexe'] : null,
                'race' => isset($data['race']) ? (string) $data['race'] : null,
                'espece' => isset($data['espece']) ? (string) $data['espece'] : null,
            ];
        }
        return $animaux;
    }

    private function appliquerRecherche(string $recherche): void
    {
        if ($recherche === '') {
            return;
        }
        $motif = '%' . $recherche . '%';
        $this->like('nom', $motif)->like('prenom', $motif, 'OR')->like('telephone', $motif, 'OR');
    }
}
