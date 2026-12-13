<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;
use flight\database\SimplePdo;
use PDO;

class ActionJournal
{
    public function __construct(
        private SimplePdo $db,
        private Session $session
    ) {
    }

    public function enregistrer(
        string $action,
        string $tableConcernee,
        ?int $idElement,
        string $description,
        ?int $idUtilisateur = null
    ): void {
        if ($idUtilisateur === null) {
            $idSession = $this->session->get('auth_user_id');
            $idUtilisateur = is_int($idSession) || is_numeric($idSession)
                ? (int) $idSession
                : null;
        }

        $requete = $this->db->prepare(
            'INSERT INTO historique
                (id_utilisateur, action, table_concernee, id_element, description)
             VALUES
                (:id_utilisateur, :action, :table_concernee, :id_element, :description)'
        );
        $requete->execute([
            ':id_utilisateur' => $idUtilisateur,
            ':action' => $action,
            ':table_concernee' => $tableConcernee,
            ':id_element' => $idElement,
            ':description' => $description,
        ]);
    }

    /** @return array<int,array<string,mixed>> */
    public function tous(int $page = 1, int $parPage = 20): array
    {
        $requete = $this->db->prepare(
            'SELECT h.id_historique, h.id_utilisateur, h.action, h.table_concernee,
                    h.id_element, h.description, h.date_action,
                    CASE
                        WHEN u.id_utilisateur IS NULL THEN \'Système\'
                        ELSE u.prenom || \' \' || u.nom
                    END AS nom_utilisateur
             FROM historique h
             LEFT JOIN utilisateurs u ON u.id_utilisateur = h.id_utilisateur
             ORDER BY h.date_action DESC, h.id_historique DESC
             LIMIT :limite OFFSET :decalage'
        );
        $requete->bindValue(':limite', max(1, min(100, $parPage)), PDO::PARAM_INT);
        $requete->bindValue(':decalage', (max(1, $page) - 1) * max(1, min(100, $parPage)), PDO::PARAM_INT);
        $requete->execute();
        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compter(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM historique');
    }
}
