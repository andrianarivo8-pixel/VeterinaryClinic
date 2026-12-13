<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class consultation {
    public const COLONNES_TRI = [
        'id_consultation',
        'id_animal',
        'id_veterinaire',
        'date_consultation',
        'symptomes',
        'diagnostique',
        'observations',
        'prix_consultation'
    ];

    private SimplePdo $db;

    public $id_consultation;
    public $id_animal;
    public $id_veterinaire;
    public $date_consultation;
    public $symptomes;
    public $diagnostique;
    public $observations;

    public function __construct(SimplePdo $db, $donnees = []) {
        $this->db = $db;
        foreach ($donnees as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}