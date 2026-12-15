<?php

declare(strict_types=1);

namespace App\Api;

use flight\Engine;
use flight\net\Route;

/** Common JSON responses used by the REST API. */
final class Response
{
    /** @param mixed $payload */
    public static function json(Engine $app, $payload, int $status = 200): void
    {
        $app->json($payload, $status, true, 'utf-8', JSON_PRETTY_PRINT);
    }

    public static function isApiRequest(Engine $app): bool
    {
        return strpos((string) $app->request()->url, '/api') === 0;
    }

    public static function notFound(Engine $app): void
    {
        self::json($app, ['erreur' => 'Ressource API introuvable.'], 404);
    }

    public static function methodNotAllowed(Engine $app, Route $route): void
    {
        $methodes = array_values($route->methods);
        $app->response()->header('Allow', implode(', ', $methodes));
        self::json($app, [
            'erreur' => 'Méthode HTTP non autorisée.',
            'methodes_autorisees' => $methodes,
        ], 405);
    }

    public static function internalError(Engine $app): void
    {
        self::json($app, ['erreur' => 'Une erreur interne est survenue.'], 500);
    }

    public static function noContent(Engine $app): void
    {
        $app->response()->clearBody()->status(204);
    }

    /** @param array<string,string> $errors */
    public static function validationError(Engine $app, array $errors): void
    {
        $message = (string) reset($errors);
        self::json($app, ['erreur' => $message !== '' ? $message : 'Les données sont invalides.'], 400);
    }
}
