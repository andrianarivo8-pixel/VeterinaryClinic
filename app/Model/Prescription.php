<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class Prescription
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** @return array<int,array{id_prescription:int,medicament:string,posologie:string|null,duree:string|null}> */
    public function tousPourConsultation(int $idConsultation): array
    {
        $requete = $this->db->prepare(
            'SELECT id_prescription, medicament, posologie, duree
             FROM prescriptions WHERE id_consultation = :id_consultation
             ORDER BY id_prescription'
        );
        $requete->execute([':id_consultation' => $idConsultation]);
        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int,array{medicament?:mixed,posologie?:mixed,duree?:mixed}> $prescriptions
     */
    public function remplacerPourConsultation(int $idConsultation, array $prescriptions): void
    {
        $suppression = $this->db->prepare(
            'DELETE FROM prescriptions WHERE id_consultation = :id_consultation'
        );
        $suppression->execute([':id_consultation' => $idConsultation]);

        $insertion = $this->db->prepare(
            'INSERT INTO prescriptions (id_consultation, medicament, posologie, duree)
             VALUES (:id_consultation, :medicament, :posologie, :duree)'
        );
        foreach ($prescriptions as $prescription) {
            $medicament = trim((string) ($prescription['medicament'] ?? ''));
            if ($medicament === '') {
                continue;
            }
            $posologie = trim((string) ($prescription['posologie'] ?? ''));
            $duree = trim((string) ($prescription['duree'] ?? ''));
            $insertion->execute([
                ':id_consultation' => $idConsultation,
                ':medicament' => $medicament,
                ':posologie' => $posologie === '' ? null : $posologie,
                ':duree' => $duree === '' ? null : $duree,
            ]);
        }
    }
}
