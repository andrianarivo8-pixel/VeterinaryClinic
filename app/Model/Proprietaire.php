<?php

declare(strict_types=1);

namespace App\Model;
use flight\database\SimplePdo;

class Proprietaire
{
    private SimplePdo $db;
    public $id_proprietaire;
    public $nom;
    public $prenom;
    public $telephone;
    public $adresse;
    public $mail;

    public function __construct(SimplePdo $db, $donnees = [])
    {
        $this->db = $db;
        foreach ($donnees as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function creer($donnees): int
    {
        $sql = "INSERT INTO proprietaires
                (nom, prenom, telephone, adresse, mail)
                VALUES (:nom, :prenom, :telephone, :adresse, :mail)";

        $requete = $this->db->prepare($sql);

        $requete->execute([
            ':nom' => $donnees['nom'],
            ':prenom' => $donnees['prenom'],
            ':telephone' => $donnees['telephone'] ?? null,
            ':adresse' => $donnees['adresse'] ?? null,
            ':mail' => $donnees['mail'] ?? null
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function modifier($id, $donnees): bool
    {
        $sql = "UPDATE proprietaires 
                SET nom = :nom, prenom = :prenom, telephone = :telephone, adresse = :adresse, mail = :mail
                WHERE id_proprietaire = :id";

        $requete = $this->db->prepare($sql);

        return $requete->execute([
            ':nom' => $donnees['nom'],
            ':prenom' => $donnees['prenom'],
            ':telephone' => $donnees['telephone'] ?? null,
            ':adresse' => $donnees['adresse'] ?? null,
            ':mail' => $donnees['mail'] ?? null,
            ':id' => $id
        ]);
    }
}