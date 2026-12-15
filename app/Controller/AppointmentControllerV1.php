<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Appointment;
use flight\database\SimplePdo;
use flight\Engine;

/** Read-only REST API v1 for appointments. */
class AppointmentControllerV1
{
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $appointments = (new Appointment($this->db))->tous(
            1,
            $this->queryString('q'),
            $this->queryString('statut'),
            $this->queryString('date')
        );

        $this->app->json(array_map([$this, 'representer'], $appointments), 200, true, 'utf-8', JSON_PRETTY_PRINT);
    }

    /** @param string|int $id */
    public function show($id): void
    {
        $appointment = (new Appointment($this->db))->trouver((int) $id);
        if ($appointment === null) {
            $this->app->json(['erreur' => 'Rendez-vous introuvable.'], 404);
            return;
        }

        $this->app->json($this->representer($appointment), 200, true, 'utf-8', JSON_PRETTY_PRINT);
    }

    private function queryString(string $name): string
    {
        $value = $this->app->request()->query[$name] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** @return array<string,mixed> */
    private function representer(Appointment $appointment): array
    {
        $data = $appointment->donnees();
        $veterinaire = trim((string) ($data['veterinaire_prenom'] ?? '') . ' ' . (string) ($data['veterinaire_nom'] ?? ''));
        $proprietaire = trim((string) ($data['proprietaire_prenom'] ?? '') . ' ' . (string) ($data['proprietaire_nom'] ?? ''));

        return [
            'id' => $appointment->id(),
            'id_animal' => (int) ($data['id_animal'] ?? 0),
            'animal' => (string) ($data['animal'] ?? ''),
            'id_veterinaire' => (int) ($data['id_veterinaire'] ?? 0),
            'veterinaire' => $veterinaire,
            'proprietaire' => $proprietaire !== '' ? $proprietaire : null,
            'date_rendezvous' => (string) ($data['date_rendezvous'] ?? ''),
            'motif' => $data['motif'] ?? null,
            'statut' => (string) ($data['statut'] ?? ''),
        ];
    }
}
