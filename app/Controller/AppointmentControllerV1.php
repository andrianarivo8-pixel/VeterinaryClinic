<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\Response;
use App\Model\Appointment;
use flight\database\SimplePdo;
use flight\Engine;
use Throwable;

/** REST API v1 for appointments. */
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

        Response::json($this->app, array_map([$this, 'representer'], $appointments));
    }

    /** @param string|int $id */
    public function show($id): void
    {
        $appointment = (new Appointment($this->db))->trouver((int) $id);
        if ($appointment === null) {
            Response::json($this->app, ['erreur' => 'Rendez-vous introuvable.'], 404);
            return;
        }

        Response::json($this->app, $this->representer($appointment));
    }

    public function create(): void
    {
        $donnees = $this->requestData();
        $modele = new Appointment($this->db);
        $erreurs = $modele->valider($donnees);
        if ($erreurs !== []) {
            Response::json($this->app, ['erreur' => 'Les données sont invalides.', 'champs' => $erreurs], 400);
            return;
        }

        try {
            $id = $modele->creer($donnees);
            $appointment = $modele->trouver($id);
        } catch (Throwable $exception) {
            Response::internalError($this->app);
            return;
        }
        if ($appointment === null) {
            Response::internalError($this->app);
            return;
        }

        $location = '/api/v1/rendezvous/' . $id;
        $this->app->response()->header('Location', $location);
        Response::json($this->app, $this->representer($appointment), 201);
    }

    /** @param string|int $id */
    public function update($id): void
    {
        $idRendezvous = (int) $id;
        $modele = new Appointment($this->db);
        if ($modele->trouver($idRendezvous) === null) {
            Response::json($this->app, ['erreur' => 'Rendez-vous introuvable.'], 404);
            return;
        }

        $donnees = $this->requestData();
        $erreurs = $modele->valider($donnees);
        if ($erreurs !== []) {
            Response::json($this->app, ['erreur' => 'Les données sont invalides.', 'champs' => $erreurs], 400);
            return;
        }

        try {
            $modele->modifier($idRendezvous, $donnees);
            $appointment = $modele->trouver($idRendezvous);
        } catch (Throwable $exception) {
            Response::internalError($this->app);
            return;
        }
        Response::json($this->app, $this->representer($appointment));
    }

    /** @param string|int $id */
    public function delete($id): void
    {
        $idRendezvous = (int) $id;
        $modele = new Appointment($this->db);
        if ($modele->trouver($idRendezvous) === null) {
            Response::json($this->app, ['erreur' => 'Rendez-vous introuvable.'], 404);
            return;
        }

        try {
            $modele->annuler($idRendezvous);
        } catch (Throwable $exception) {
            Response::internalError($this->app);
            return;
        }

        Response::noContent($this->app);
    }

    private function queryString(string $name): string
    {
        $value = $this->app->request()->query[$name] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** @return array<string,mixed> */
    private function requestData(): array
    {
        $data = $this->app->request()->data;
        return [
            'id_animal' => $data['id_animal'] ?? '',
            'id_veterinaire' => $data['id_veterinaire'] ?? '',
            'date_rendezvous' => trim((string) ($data['date_rendezvous'] ?? '')),
            'motif' => trim((string) ($data['motif'] ?? '')),
            'statut' => trim((string) ($data['statut'] ?? '')),
        ];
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
